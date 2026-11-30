<?php

declare(strict_types=1);

$baseDir = dirname(__DIR__) . DIRECTORY_SEPARATOR;

require_once $baseDir . 'app/Core/Autoloader.php';
\App\Core\Autoloader::register($baseDir);

\App\Core\Env::load($baseDir . '.env');
\App\Core\Config::init($baseDir . 'config');
\App\Core\Logger::init($baseDir . 'storage');

use App\Models\User;

echo "=== WebhookLab Super Admin Setup ===\n";

$options = getopt('', ['name:', 'email:', 'password:']);

$name = $options['name'] ?? null;
$email = $options['email'] ?? null;
$password = $options['password'] ?? null;

if (!$name || !$email || !$password) {
    if (PHP_SAPI !== 'cli') {
        echo "Error: This command can only be run via CLI.\n";
        exit(1);
    }

    if (!$name) {
        echo "Enter Admin Full Name: ";
        $name = trim((string) fgets(STDIN));
    }

    if (!$email) {
        echo "Enter Admin Email: ";
        $email = trim((string) fgets(STDIN));
    }

    if (!$password) {
        echo "Enter Admin Password (min 8 chars): ";
        $password = trim((string) fgets(STDIN));
    }
}

if (strlen($name) < 2) {
    echo " [ERROR] Name must be at least 2 characters.\n";
    exit(1);
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo " [ERROR] Invalid email address format.\n";
    exit(1);
}

if (strlen($password) < 8) {
    echo " [ERROR] Password must be at least 8 characters.\n";
    exit(1);
}

$normalizedEmail = strtolower(trim($email));
$existing = User::findByEmail($normalizedEmail);

if ($existing) {
    // Elevate existing user to super_admin and update password
    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
    User::update($existing->id, [
        'name' => $name,
        'password_hash' => $passwordHash,
        'role' => 'super_admin',
        'status' => 'active',
    ]);
    echo " [OK] Existing account updated to 'super_admin': {$normalizedEmail}\n";
} else {
    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
    $user = User::create([
        'name' => $name,
        'email' => $normalizedEmail,
        'password_hash' => $passwordHash,
        'role' => 'super_admin',
        'status' => 'active',
    ]);
    echo " [OK] Created new Super Admin account ID #{$user->id}: {$normalizedEmail}\n";
}

\App\Core\Logger::security('Super Admin account created/updated via CLI', ['email' => $normalizedEmail]);
echo "Super Admin setup completed securely.\n";
