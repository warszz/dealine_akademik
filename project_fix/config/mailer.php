<?php
/**
 * ========================================
 * KONFIGURASI EMAIL/SMTP
 * ========================================
 * 
 * Untuk Gmail:
 * 1. Aktifkan 2-Step Verification di https://myaccount.google.com/security
 * 2. Generate App Password di https://myaccount.google.com/apppasswords
 * 3. Gunakan App Password (bukan password biasa)
 * 
 * Format App Password: 16 karakter, contoh: abcd efgh ijkl mnop
 */

/**
 * Helper function untuk environment variables
 */
if (!function_exists('env')) {
    function env($key, $default = null) {
        // Try .env file first
        $envFile = __DIR__ . '/../.env';
        if (file_exists($envFile)) {
            $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            foreach ($lines as $line) {
                if (strpos($line, '=') !== false && strpos($line, '#') !== 0) {
                    [$envKey, $envValue] = explode('=', $line, 2);
                    if (trim($envKey) === $key) {
                        return trim($envValue);
                    }
                }
            }
        }
        
        // Try system env variables
        $value = getenv($key);
        return $value !== false ? $value : $default;
    }
}

return [
    'smtp' => [
        'host'       => env('MAIL_HOST', 'smtp.gmail.com'),
        'port'       => env('MAIL_PORT', 587),
        'username'   => env('MAIL_USERNAME', 'your-email@gmail.com'),
        'password'   => env('MAIL_PASSWORD', 'your-app-password'),
        'encryption' => env('MAIL_ENCRYPTION', 'tls'),
        'from'       => [
            'address' => env('MAIL_FROM_ADDRESS', 'your-email@gmail.com'),
            'name'    => env('MAIL_FROM_NAME', 'Deadline Manager')
        ]
    ]
];
