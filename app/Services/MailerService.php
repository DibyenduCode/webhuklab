<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Config;
use App\Core\Logger;
use App\Models\SystemSetting;
use App\Models\User;
use RuntimeException;
use Throwable;

final class MailerService
{
    /** @var callable|null */
    private $transport;

    public function __construct(?callable $transport = null)
    {
        $this->transport = $transport;
    }

    public function isConfigured(?array $config = null): bool
    {
        $cfg = $config ?? SystemSetting::getSmtpConfig();

        return !empty($cfg['enabled'])
            && !empty($cfg['host'])
            && (int) ($cfg['port'] ?? 0) > 0
            && filter_var((string) ($cfg['from_email'] ?? ''), FILTER_VALIDATE_EMAIL) !== false;
    }

    public function sendWelcomeEmail(User $user, ?string $verificationOtp = null): bool
    {
        $cfg = SystemSetting::getSmtpConfig();
        if (!$this->isConfigured($cfg) || empty($cfg['send_welcome'])) {
            return false;
        }

        $appName = (string) Config::get('app.name', 'WebhookLab');
        $appUrl = (string) Config::get('app.url', 'http://localhost/WebhookLab');
        $verifyUrl = $appUrl . '/verify-email?email=' . urlencode($user->email);

        $subject = "Welcome to {$appName}";

        $otpSectionHtml = '';
        $otpSectionText = '';
        if ($verificationOtp !== null && $verificationOtp !== '') {
            $safeOtp = htmlspecialchars($verificationOtp, ENT_QUOTES, 'UTF-8');
            $safeVerifyUrl = htmlspecialchars($verifyUrl, ENT_QUOTES, 'UTF-8');
            $otpSectionHtml = <<<HTML
                <div style="margin: 24px 0; padding: 20px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; text-align: center;">
                    <div style="font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.08em; color: #64748b; margin-bottom: 8px;">Email Verification OTP Code</div>
                    <div style="font-family: 'Courier New', monospace; font-size: 30px; font-weight: 800; letter-spacing: 0.25em; color: #0f172a; margin: 8px 0;">{$safeOtp}</div>
                    <div style="font-size: 12px; color: #64748b; margin-top: 8px;">This 6-digit code expires in 10 minutes.</div>
                    <div style="margin-top: 16px;">
                        <a href="{$safeVerifyUrl}" style="display: inline-block; padding: 10px 20px; background: #2563eb; color: #ffffff; text-decoration: none; font-weight: 600; font-size: 13px; border-radius: 8px;">Verify Email Address</a>
                    </div>
                </div>
HTML;
            $otpSectionText = "\nYour Email Verification OTP Code: {$verificationOtp}\n"
                . "This code expires in 10 minutes.\n"
                . "Verify your email at: {$verifyUrl}\n";
        }

        $safeName = htmlspecialchars($user->name, ENT_QUOTES, 'UTF-8');
        $safeDashUrl = htmlspecialchars($appUrl . '/dashboard', ENT_QUOTES, 'UTF-8');
        $html = $this->wrapHtmlLayout(
            $appName,
            "Welcome to {$appName}, {$safeName}",
            "<p style=\"margin:0 0 14px;color:#334155;font-size:14px;line-height:1.6;\">Your WebhookLab developer workspace is ready. You can now test outbound webhooks with SSRF protection, capture inbound payloads, and inspect headers &amp; responses.</p>"
            . $otpSectionHtml
            . "<p style=\"margin:20px 0 0;\"><a href=\"{$safeDashUrl}\" style=\"display:inline-block;padding:11px 22px;background:#0f172a;color:#ffffff;text-decoration:none;font-weight:600;font-size:13px;border-radius:8px;\">Open Workspace</a></p>"
        );

        $text = "Welcome to {$appName}, {$user->name}!\n\n"
            . "Your WebhookLab developer workspace is ready.\n"
            . $otpSectionText
            . "\nOpen Workspace: {$appUrl}/dashboard\n";

        return $this->dispatchSafely($cfg, $user->email, $user->name, $subject, $html, $text);
    }

    public function sendOtpEmail(string $email, string $name, string $otp, string $purpose): bool
    {
        $cfg = SystemSetting::getSmtpConfig();
        if (!$this->isConfigured($cfg)) {
            return false;
        }

        $appName = (string) Config::get('app.name', 'WebhookLab');
        $appUrl = (string) Config::get('app.url', 'http://localhost/WebhookLab');

        $titleMap = [
            'email_verification' => ["Verify your {$appName} email", 'Email Verification Code', '/verify-email?email=' . urlencode($email)],
            'password_reset' => ["{$appName} Password Reset OTP", 'Password Reset Verification Code', '/reset-password?email=' . urlencode($email)],
            'login_otp' => ["Your {$appName} Sign-In OTP", 'One-Time Sign-In Code', '/login/otp?email=' . urlencode($email)],
        ];

        [$subject, $heading, $path] = $titleMap[$purpose] ?? ["{$appName} Verification OTP", 'One-Time Verification Code', ''];
        $safeName = htmlspecialchars($name ?: 'Developer', ENT_QUOTES, 'UTF-8');
        $safeOtp = htmlspecialchars($otp, ENT_QUOTES, 'UTF-8');
        $actionUrl = htmlspecialchars($appUrl . $path, ENT_QUOTES, 'UTF-8');

        $html = $this->wrapHtmlLayout(
            $appName,
            $heading,
            "<p style=\"margin:0 0 14px;color:#334155;font-size:14px;line-height:1.6;\">Hello {$safeName}, use the 6-digit one-time verification code below to complete your request:</p>"
            . "<div style=\"margin:22px 0;padding:20px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;text-align:center;\">"
            . "<div style=\"font-family:'Courier New',monospace;font-size:32px;font-weight:800;letter-spacing:0.25em;color:#0f172a;\">{$safeOtp}</div>"
            . "<div style=\"font-size:12px;color:#64748b;margin-top:8px;\">Valid for 10 minutes. Do not share this code with anyone.</div>"
            . "</div>"
            . ($path !== '' ? "<p style=\"margin:16px 0 0;\"><a href=\"{$actionUrl}\" style=\"display:inline-block;padding:10px 20px;background:#2563eb;color:#ffffff;text-decoration:none;font-weight:600;font-size:13px;border-radius:8px;\">Continue</a></p>" : '')
        );

        $text = "Hello " . ($name ?: 'Developer') . ",\n\n"
            . "{$heading}: {$otp}\n"
            . "Valid for 10 minutes. If you did not request this code, you can ignore this email.\n"
            . ($path !== '' ? "\nContinue here: {$appUrl}{$path}\n" : '');

        return $this->dispatchSafely($cfg, $email, $name ?: $email, $subject, $html, $text);
    }

    public function sendPasswordResetEmail(User $user, string $rawToken, string $otp): bool
    {
        $cfg = SystemSetting::getSmtpConfig();
        if (!$this->isConfigured($cfg)) {
            return false;
        }

        $appName = (string) Config::get('app.name', 'WebhookLab');
        $appUrl = (string) Config::get('app.url', 'http://localhost/WebhookLab');
        $resetUrl = $appUrl . '/reset-password?token=' . urlencode($rawToken);

        $subject = "{$appName} Password Reset Request";
        $safeName = htmlspecialchars($user->name, ENT_QUOTES, 'UTF-8');
        $safeOtp = htmlspecialchars($otp, ENT_QUOTES, 'UTF-8');
        $safeResetUrl = htmlspecialchars($resetUrl, ENT_QUOTES, 'UTF-8');

        $html = $this->wrapHtmlLayout(
            $appName,
            'Reset Your Password',
            "<p style=\"margin:0 0 14px;color:#334155;font-size:14px;line-height:1.6;\">Hello {$safeName}, we received a request to reset the password for your {$appName} account.</p>"
            . "<div style=\"margin:20px 0;padding:18px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;text-align:center;\">"
            . "<div style=\"font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:0.08em;color:#64748b;margin-bottom:6px;\">6-Digit Reset OTP (Expires in 10 min)</div>"
            . "<div style=\"font-family:'Courier New',monospace;font-size:30px;font-weight:800;letter-spacing:0.25em;color:#0f172a;\">{$safeOtp}</div>"
            . "</div>"
            . "<p style=\"margin:16px 0;color:#475569;font-size:13px;line-height:1.6;\">Or click the secure button below to reset your password directly (link valid for 1 hour):</p>"
            . "<p style=\"margin:0 0 18px;\"><a href=\"{$safeResetUrl}\" style=\"display:inline-block;padding:11px 22px;background:#2563eb;color:#ffffff;text-decoration:none;font-weight:600;font-size:13px;border-radius:8px;\">Reset Password</a></p>"
            . "<p style=\"margin:0;color:#94a3b8;font-size:11px;word-break:break-all;\">Direct link: {$safeResetUrl}</p>"
        );

        $text = "Hello {$user->name},\n\n"
            . "We received a request to reset your {$appName} password.\n\n"
            . "Your 6-Digit Reset OTP Code (expires in 10 minutes): {$otp}\n\n"
            . "Or reset directly using this link (expires in 1 hour):\n{$resetUrl}\n\n"
            . "If you did not request a password reset, please ignore this message.\n";

        return $this->dispatchSafely($cfg, $user->email, $user->name, $subject, $html, $text);
    }

    public function sendTestEmail(string $toEmail, ?array $overrideConfig = null): array
    {
        $cfg = $overrideConfig ?? SystemSetting::getSmtpConfig();
        $cfg['enabled'] = true;

        if (empty($cfg['host']) || (int) ($cfg['port'] ?? 0) <= 0) {
            return ['success' => false, 'message' => 'SMTP Host and Port are required before testing.'];
        }
        if (!filter_var((string) ($cfg['from_email'] ?? ''), FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'message' => 'A valid Sender (From) Email address is required.'];
        }
        if (!filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'message' => 'Recipient test email address is invalid.'];
        }

        $appName = (string) Config::get('app.name', 'WebhookLab');
        $subject = "{$appName} SMTP Configuration Test";
        $timestamp = gmdate('Y-m-d H:i:s') . ' UTC';
        $safeHost = htmlspecialchars((string) $cfg['host'], ENT_QUOTES, 'UTF-8');
        $safeFrom = htmlspecialchars((string) $cfg['from_email'], ENT_QUOTES, 'UTF-8');
        $safeEnc = htmlspecialchars(strtoupper((string) ($cfg['encryption'] ?? 'tls')), ENT_QUOTES, 'UTF-8');

        $html = $this->wrapHtmlLayout(
            $appName,
            'SMTP Configuration Verified',
            "<p style=\"margin:0 0 14px;color:#334155;font-size:14px;line-height:1.6;\">Your {$appName} SMTP mail transport is configured correctly and ready to deliver Welcome emails, 6-digit OTPs, and Password Reset notifications.</p>"
            . "<div style=\"padding:14px 16px;background:#f0fdf4;border:1px solid #bbf7d0;border-radius:10px;font-family:'Courier New',monospace;font-size:12px;color:#166534;\">"
            . "From: {$safeFrom}<br>"
            . "Host: {$safeHost}:" . (int) $cfg['port'] . " ({$safeEnc})<br>"
            . "Sent: {$timestamp}"
            . "</div>"
        );

        $text = "{$appName} SMTP Configuration Verified!\n\n"
            . "From: {$cfg['from_email']}\n"
            . "Host: {$cfg['host']}:{$cfg['port']} (" . strtoupper((string) ($cfg['encryption'] ?? 'tls')) . ")\n"
            . "Sent: {$timestamp}\n";

        try {
            $this->sendViaSmtp($cfg, $toEmail, 'Super Admin', $subject, $html, $text);
            Logger::info('SMTP test email sent successfully', [
                'to' => $toEmail,
                'from' => $cfg['from_email'],
                'host' => $cfg['host'],
                'port' => $cfg['port'],
            ]);

            return [
                'success' => true,
                'message' => "Test email delivered successfully to {$toEmail} via {$cfg['host']}:{$cfg['port']}.",
            ];
        } catch (Throwable $e) {
            Logger::error('SMTP test email failed', [
                'to' => $toEmail,
                'host' => $cfg['host'] ?? '',
                'port' => $cfg['port'] ?? '',
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    public function sendViaSmtp(
        array $config,
        string $toEmail,
        string $toName,
        string $subject,
        string $htmlBody,
        string $textBody
    ): void {
        if ($this->transport !== null) {
            ($this->transport)($config, $toEmail, $toName, $subject, $htmlBody, $textBody);
            return;
        }

        $host = trim((string) ($config['host'] ?? ''));
        $port = (int) ($config['port'] ?? 587);
        $encryption = (string) ($config['encryption'] ?? 'tls');
        $username = trim((string) ($config['username'] ?? ''));
        $password = (string) ($config['password'] ?? '');
        $fromEmail = trim((string) ($config['from_email'] ?? ''));
        $fromName = trim((string) ($config['from_name'] ?? 'WebhookLab')) ?: 'WebhookLab';
        $allowSelfSigned = !empty($config['allow_self_signed']);

        if ($host === '' || $port <= 0) {
            throw new RuntimeException('SMTP host or port is missing.');
        }
        if (!filter_var($fromEmail, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Configured SMTP From Email is invalid.');
        }
        if (!filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Recipient email address is invalid.');
        }

        $contextOptions = [
            'ssl' => [
                'verify_peer' => !$allowSelfSigned,
                'verify_peer_name' => !$allowSelfSigned,
                'allow_self_signed' => $allowSelfSigned,
            ],
        ];
        $context = stream_context_create($contextOptions);

        $remote = ($encryption === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port;
        $errno = 0;
        $errstr = '';

        $socket = @stream_socket_client($remote, $errno, $errstr, 12, STREAM_CLIENT_CONNECT, $context);
        if (!is_resource($socket)) {
            throw new RuntimeException("SMTP connection failed to {$remote}: {$errstr} ({$errno})");
        }

        stream_set_timeout($socket, 15);

        try {
            $this->expectCode($socket, [220], 'Server greeting');

            $ehloHost = parse_url((string) Config::get('app.url', 'http://localhost'), PHP_URL_HOST) ?: 'localhost';
            $ehloHost = preg_replace('/[^a-zA-Z0-9.\-]/', '', $ehloHost) ?: 'localhost';

            $ehloLines = $this->sendCommand($socket, "EHLO {$ehloHost}", [250]);

            if ($encryption === 'tls') {
                $this->sendCommand($socket, 'STARTTLS', [220]);
                $cryptoEnabled = @stream_socket_enable_crypto(
                    $socket,
                    true,
                    STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT
                );
                if ($cryptoEnabled !== true) {
                    throw new RuntimeException('Failed to negotiate STARTTLS encryption with SMTP server.');
                }
                $ehloLines = $this->sendCommand($socket, "EHLO {$ehloHost}", [250]);
            }

            if ($username !== '') {
                $this->authenticate($socket, $username, $password, $ehloLines);
            }

            $this->sendCommand($socket, "MAIL FROM:<{$fromEmail}>", [250]);
            $this->sendCommand($socket, "RCPT TO:<{$toEmail}>", [250, 251]);
            $this->sendCommand($socket, 'DATA', [354]);

            $rawMessage = $this->buildMimeMessage($fromEmail, $fromName, $toEmail, $toName, $subject, $htmlBody, $textBody);
            // Dot-stuffing per RFC 5321 Section 4.5.2
            $stuffed = preg_replace('/^\./m', '..', $rawMessage) ?? $rawMessage;

            if (fwrite($socket, $stuffed . "\r\n.\r\n") === false) {
                throw new RuntimeException('Failed writing email payload to SMTP socket.');
            }
            $this->expectCode($socket, [250], 'DATA completion');

            @$this->sendCommand($socket, 'QUIT', [221, 250]);
        } finally {
            if (is_resource($socket)) {
                @fclose($socket);
            }
        }
    }

    private function dispatchSafely(
        array $cfg,
        string $toEmail,
        string $toName,
        string $subject,
        string $html,
        string $text
    ): bool {
        try {
            $this->sendViaSmtp($cfg, $toEmail, $toName, $subject, $html, $text);
            Logger::info('Email dispatched via SMTP', ['to' => $toEmail, 'subject' => $subject]);
            return true;
        } catch (Throwable $e) {
            Logger::error('Failed to send email via SMTP', [
                'to' => $toEmail,
                'subject' => $subject,
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    /**
     * @param resource $socket
     */
    private function authenticate($socket, string $username, string $password, array $ehloLines): void
    {
        $authLine = '';
        foreach ($ehloLines as $line) {
            if (stripos($line, 'AUTH') !== false) {
                $authLine = strtoupper($line);
                break;
            }
        }

        if ($authLine !== '' && !str_contains($authLine, 'LOGIN') && str_contains($authLine, 'PLAIN')) {
            $token = base64_encode("\0{$username}\0{$password}");
            $this->sendCommand($socket, "AUTH PLAIN {$token}", [235]);
            return;
        }

        $this->sendCommand($socket, 'AUTH LOGIN', [334]);
        $this->sendCommand($socket, base64_encode($username), [334]);
        $this->sendCommand($socket, base64_encode($password), [235]);
    }

    /**
     * @param resource $socket
     */
    private function sendCommand($socket, string $command, array $expectedCodes): array
    {
        if (fwrite($socket, $command . "\r\n") === false) {
            throw new RuntimeException('SMTP write error while sending command.');
        }

        return $this->expectCode($socket, $expectedCodes, strtok($command, ' ') ?: 'COMMAND');
    }

    /**
     * @param resource $socket
     */
    private function expectCode($socket, array $expectedCodes, string $context): array
    {
        $lines = [];
        $code = 0;

        while (($line = fgets($socket, 2048)) !== false) {
            $trimmed = rtrim($line, "\r\n");
            $lines[] = $trimmed;

            if (preg_match('/^(\d{3})([\s-])/', $trimmed, $m)) {
                $code = (int) $m[1];
                if ($m[2] === ' ') {
                    break;
                }
            } else {
                break;
            }
        }

        if ($code === 0) {
            $meta = stream_get_meta_data($socket);
            if (!empty($meta['timed_out'])) {
                throw new RuntimeException("SMTP timeout waiting for {$context} response.");
            }
            throw new RuntimeException("SMTP empty or malformed response during {$context}.");
        }

        if (!in_array($code, $expectedCodes, true)) {
            $detail = implode(' | ', $lines);
            throw new RuntimeException("SMTP error ({$code}) during {$context}: {$detail}");
        }

        return $lines;
    }

    private function buildMimeMessage(
        string $fromEmail,
        string $fromName,
        string $toEmail,
        string $toName,
        string $subject,
        string $htmlBody,
        string $textBody
    ): string {
        $boundary = 'wl_alt_' . bin2hex(random_bytes(12));
        $domain = substr(strrchr($fromEmail, '@') ?: '@localhost', 1);
        $messageId = '<' . bin2hex(random_bytes(12)) . '@' . $domain . '>';
        $encodedFromName = '=?UTF-8?B?' . base64_encode($fromName) . '?=';
        $encodedToName = $toName !== '' ? '=?UTF-8?B?' . base64_encode($toName) . '?= ' : '';
        $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';

        $headers = [
            'Date: ' . gmdate('r'),
            "Message-ID: {$messageId}",
            "From: {$encodedFromName} <{$fromEmail}>",
            "To: {$encodedToName}<{$toEmail}>",
            "Subject: {$encodedSubject}",
            'MIME-Version: 1.0',
            "Content-Type: multipart/alternative; boundary=\"{$boundary}\"",
            'X-Mailer: WebhookLab Mailer',
        ];

        $normalizedText = str_replace(["\r\n", "\r"], "\n", $textBody);
        $normalizedText = str_replace("\n", "\r\n", $normalizedText);

        $normalizedHtml = str_replace(["\r\n", "\r"], "\n", $htmlBody);
        $normalizedHtml = str_replace("\n", "\r\n", $normalizedHtml);

        $body = "--{$boundary}\r\n"
            . "Content-Type: text/plain; charset=UTF-8\r\n"
            . "Content-Transfer-Encoding: base64\r\n\r\n"
            . chunk_split(base64_encode($normalizedText)) . "\r\n"
            . "--{$boundary}\r\n"
            . "Content-Type: text/html; charset=UTF-8\r\n"
            . "Content-Transfer-Encoding: base64\r\n\r\n"
            . chunk_split(base64_encode($normalizedHtml)) . "\r\n"
            . "--{$boundary}--";

        return implode("\r\n", $headers) . "\r\n\r\n" . $body;
    }

    private function wrapHtmlLayout(string $appName, string $heading, string $innerHtml): string
    {
        $safeAppName = htmlspecialchars($appName, ENT_QUOTES, 'UTF-8');
        $safeHeading = htmlspecialchars($heading, ENT_QUOTES, 'UTF-8');

        return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>{$safeHeading}</title>
</head>
<body style="margin:0;padding:0;background:#f8fafc;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif;">
  <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="padding:32px 16px;">
    <tr>
      <td align="center">
        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:560px;background:#ffffff;border:1px solid #e2e8f0;border-radius:16px;overflow:hidden;">
          <tr>
            <td style="padding:20px 28px;background:#0f172a;color:#ffffff;">
              <div style="font-size:15px;font-weight:800;letter-spacing:-0.01em;">{$safeAppName}</div>
            </td>
          </tr>
          <tr>
            <td style="padding:28px;">
              <h1 style="margin:0 0 14px;font-size:20px;font-weight:800;color:#0f172a;letter-spacing:-0.01em;">{$safeHeading}</h1>
              {$innerHtml}
            </td>
          </tr>
          <tr>
            <td style="padding:16px 28px;background:#f8fafc;border-top:1px solid #e2e8f0;font-size:11px;color:#64748b;">
              Sent automatically by {$safeAppName}. Please do not reply to this automated message.
            </td>
          </tr>
        </table>
      </td>
    </tr>
  </table>
</body>
</html>
HTML;
    }
}
