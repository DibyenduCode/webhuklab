<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Config;
use App\Core\Logger;

final class UrlSafetyService
{
    /**
     * List of disallowed hostnames and suffixes.
     */
    private const BLOCKED_HOSTNAMES = [
        'localhost',
        'localhost.localdomain',
        'broadcasthost',
        'ip6-localhost',
        'ip6-loopback',
        'metadata.google.internal',
        'metadata',
        'instance-data',
    ];

    /**
     * Validate target URL against SSRF rules.
     *
     * @return array{
     *   safe: bool,
     *   resolved_ip: ?string,
     *   port: int,
     *   scheme: string,
     *   host: string,
     *   url: string,
     *   error_code: ?string,
     *   error_message: ?string
     * }
     */
    public function validateUrl(string $url): array
    {
        $url = trim($url);

        if ($url === '') {
            return $this->failure('INVALID_URL', 'URL cannot be empty.');
        }

        // Basic syntax check
        $parts = parse_url($url);
        if (!$parts || !isset($parts['scheme'], $parts['host'])) {
            return $this->failure('INVALID_URL', 'Malformed URL format.');
        }

        $scheme = strtolower($parts['scheme']);
        if (!in_array($scheme, ['http', 'https'], true)) {
            return $this->failure('INVALID_URL', 'Only HTTP and HTTPS protocols are allowed.');
        }

        // Disallow embedded user:password credentials
        if (isset($parts['user']) || isset($parts['pass'])) {
            return $this->failure('INVALID_URL', 'URLs containing embedded user credentials are not permitted.');
        }

        $host = strtolower(trim($parts['host']));

        // Strip enclosing IPv6 brackets if present for hostname/IP analysis
        $cleanHost = trim($host, '[]');

        // Check if host is empty or has null bytes / control characters
        if ($cleanHost === '' || preg_match('/[\x00-\x1F\x7F\s]/', $cleanHost)) {
            return $this->failure('INVALID_URL', 'Hostname contains invalid characters.');
        }

        // Determine target port
        $port = isset($parts['port']) ? (int) $parts['port'] : ($scheme === 'https' ? 443 : 80);
        $allowedPorts = Config::get('security.limits.allowed_outbound_ports', [80, 443]);

        if (!in_array($port, $allowedPorts, true)) {
            return $this->failure('UNSUPPORTED_PORT', "Port {$port} is not allowed for outbound testing. Allowed ports: " . implode(', ', $allowedPorts));
        }

        // Check blocked hostname aliases and TLDs
        if ($this->isBlockedHostname($cleanHost)) {
            Logger::security('Blocked SSRF attempt to internal hostname', ['host' => $cleanHost]);
            return $this->failure('BLOCKED_DESTINATION', 'Requests to internal, local, or metadata hostnames are blocked.');
        }

        // Check if host is numeric or integer encoded (e.g. 2130706433 or 0177.0.0.1 or 0x7f000001)
        if (is_numeric($cleanHost) || preg_match('/^0[0-9]+/', $cleanHost) || preg_match('/^0x[0-9a-f]+/i', $cleanHost)) {
            Logger::security('Blocked SSRF attempt with numeric/octal/hex host', ['host' => $cleanHost]);
            return $this->failure('BLOCKED_DESTINATION', 'Numeric, octal, or hex formatted IP addresses are blocked.');
        }

        // Resolve DNS and validate resolved IP addresses
        $resolvedIps = $this->resolveHost($cleanHost);
        if (empty($resolvedIps)) {
            return $this->failure('DNS_ERROR', 'Could not resolve hostname to an IP address.');
        }

        $safeIp = null;
        foreach ($resolvedIps as $ip) {
            if (!$this->isIpSafe($ip)) {
                Logger::security('Blocked SSRF attempt to private/reserved IP', [
                    'host' => $cleanHost,
                    'ip_masked' => preg_replace('/\.\d+$/', '.xxx', $ip),
                ]);
                return $this->failure('BLOCKED_DESTINATION', 'The resolved destination IP belongs to a private, loopback, or cloud metadata network.');
            }
            if ($safeIp === null) {
                $safeIp = $ip;
            }
        }

        return [
            'safe' => true,
            'resolved_ip' => $safeIp,
            'port' => $port,
            'scheme' => $scheme,
            'host' => $host,
            'url' => $url,
            'error_code' => null,
            'error_message' => null,
        ];
    }

    private function isBlockedHostname(string $host): bool
    {
        if (in_array($host, self::BLOCKED_HOSTNAMES, true)) {
            return true;
        }

        $blockedSuffixes = ['.localhost', '.local', '.internal', '.localdomain', '.lan', '.home', '.corp'];
        foreach ($blockedSuffixes as $suffix) {
            if (str_ends_with($host, $suffix)) {
                return true;
            }
        }

        return false;
    }

    private function resolveHost(string $host): array
    {
        // If host is already an IP address
        if (filter_var($host, FILTER_VALIDATE_IP)) {
            return [$host];
        }

        $ips = [];

        // Resolve IPv4
        $ipv4List = @gethostbynamel($host);
        if (is_array($ipv4List)) {
            $ips = array_merge($ips, $ipv4List);
        }

        // Resolve AAAA (IPv6)
        if (function_exists('dns_get_record')) {
            $records = @dns_get_record($host, DNS_AAAA);
            if (is_array($records)) {
                foreach ($records as $r) {
                    if (isset($r['ipv6'])) {
                        $ips[] = $r['ipv6'];
                    }
                }
            }
        }

        return array_values(array_unique($ips));
    }

    public function isIpSafe(string $ip): bool
    {
        // Validate IP syntax
        if (!filter_var($ip, FILTER_VALIDATE_IP)) {
            return false;
        }

        // Standard filter_var check for private and reserved ranges
        $flags = FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE;
        if (!filter_var($ip, FILTER_VALIDATE_IP, $flags)) {
            return false;
        }

        // Check if IPv6 is an IPv4-mapped address (::ffff:127.0.0.1 or ::ffff:7f00:1)
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
            if (str_starts_with(strtolower($ip), '::ffff:')) {
                $mappedPart = substr($ip, 7);
                if (filter_var($mappedPart, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
                    return $this->isIpSafe($mappedPart);
                }
                return false;
            }

            // Explicit IPv6 CIDR checks
            return $this->isIpv6Safe($ip);
        }

        // Explicit IPv4 CIDR checks (Loopback, RFC1918, Link-local, Carrier-grade NAT, Cloud metadata)
        return $this->isIpv4Safe($ip);
    }

    private function isIpv4Safe(string $ip): bool
    {
        $long = ip2long($ip);
        if ($long === false) {
            return false;
        }

        // Block 0.0.0.0/8 (Current network)
        if ($this->matchCidr($long, '0.0.0.0/8')) {
            return false;
        }

        // Block 127.0.0.0/8 (Loopback)
        if ($this->matchCidr($long, '127.0.0.0/8')) {
            return false;
        }

        // Block 10.0.0.0/8 (Private)
        if ($this->matchCidr($long, '10.0.0.0/8')) {
            return false;
        }

        // Block 100.64.0.0/10 (Carrier-grade NAT)
        if ($this->matchCidr($long, '100.64.0.0/10')) {
            return false;
        }

        // Block 169.254.0.0/16 (Link-local & AWS/GCP/Azure Metadata: 169.254.169.254)
        if ($this->matchCidr($long, '169.254.0.0/16')) {
            return false;
        }

        // Block 172.16.0.0/12 (Private)
        if ($this->matchCidr($long, '172.16.0.0/12')) {
            return false;
        }

        // Block 192.0.0.0/24, 192.0.2.0/24 (IETF Protocol / TEST-NET-1)
        if ($this->matchCidr($long, '192.0.0.0/24') || $this->matchCidr($long, '192.0.2.0/24')) {
            return false;
        }

        // Block 192.168.0.0/16 (Private)
        if ($this->matchCidr($long, '192.168.0.0/16')) {
            return false;
        }

        // Block 198.18.0.0/15 (Benchmarking)
        if ($this->matchCidr($long, '198.18.0.0/15')) {
            return false;
        }

        // Block 198.51.100.0/24 (TEST-NET-2)
        if ($this->matchCidr($long, '198.51.100.0/24')) {
            return false;
        }

        // Block 203.0.113.0/24 (TEST-NET-3)
        if ($this->matchCidr($long, '203.0.113.0/24')) {
            return false;
        }

        // Block 224.0.0.0/4 (Multicast)
        if ($this->matchCidr($long, '224.0.0.0/4')) {
            return false;
        }

        // Block 240.0.0.0/4 (Reserved)
        if ($this->matchCidr($long, '240.0.0.0/4')) {
            return false;
        }

        // Block 255.255.255.255/32 (Broadcast)
        if ($ip === '255.255.255.255') {
            return false;
        }

        return true;
    }

    private function isIpv6Safe(string $ip): bool
    {
        $packed = @inet_pton($ip);
        if ($packed === false || strlen($packed) !== 16) {
            return false;
        }

        // Loopback (::1) and Unspecified (::)
        if ($ip === '::1' || $ip === '::') {
            return false;
        }

        // ULA (fc00::/7)
        if ((ord($packed[0]) & 0xfe) === 0xfc) {
            return false;
        }

        // Link-local (fe80::/10)
        if (ord($packed[0]) === 0xfe && (ord($packed[1]) & 0xc0) === 0x80) {
            return false;
        }

        // Multicast (ff00::/8)
        if (ord($packed[0]) === 0xff) {
            return false;
        }

        // Cloud metadata IPv6 (e.g. fd00:ec2::254)
        if (str_starts_with(strtolower($ip), 'fd00:')) {
            return false;
        }

        return true;
    }

    private function matchCidr(int $ipLong, string $cidr): bool
    {
        [$subnet, $mask] = explode('/', $cidr);
        $subnetLong = ip2long($subnet);
        $maskLong = -1 << (32 - (int) $mask);

        return ($ipLong & $maskLong) === ($subnetLong & $maskLong);
    }

    private function failure(string $code, string $message): array
    {
        return [
            'safe' => false,
            'resolved_ip' => null,
            'port' => 0,
            'scheme' => '',
            'host' => '',
            'url' => '',
            'error_code' => $code,
            'error_message' => $message,
        ];
    }
}
