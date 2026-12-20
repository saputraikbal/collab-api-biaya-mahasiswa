
<?php
// backend/config.php

function parseEnvFile(string $path): array
{
    $vars = [];

    if (!is_file($path)) {
        return $vars;
    }

    $content = file_get_contents($path);

    if ($content === false) {
        return $vars;
    }

    $content = preg_replace('/^\xEF\xBB\xBF/', '', $content);
    $lines = preg_split('/\r\n|\r|\n/', $content);

    foreach ($lines as $line) {
        $trimmed = trim($line);

        if (
            $trimmed === '' ||
            str_starts_with($trimmed, '#') ||
            !str_contains($trimmed, '=')
        ) {
            continue;
        }

        [$key, $value] = explode('=', $trimmed, 2);
        $key = trim($key);
        $value = trim($value);

        if (
            (str_starts_with($value, '"') && str_ends_with($value, '"')) ||
            (str_starts_with($value, "'") && str_ends_with($value, "'"))
        ) {
            $value = substr($value, 1, -1);
        }

        if ($key !== '') {
            $vars[$key] = $value;
            putenv("$key=$value");
            $_ENV[$key] = $value;
        }
    }

    return $vars;
}

$env = parseEnvFile(dirname(__DIR__) . '/.env');

$getEnvValue = static function (
    string $key,
    string $default = ''
) use ($env): string {
    if (array_key_exists($key, $env) && $env[$key] !== '') {
        return $env[$key];
    }

    $sysVal = getenv($key);

    if ($sysVal !== false && $sysVal !== '') {
        return (string) $sysVal;
    }

    return $default;
};

return [
    'db' => [
        'host'    => $getEnvValue('DB_HOST', '127.0.0.1'),
        'port'    => $getEnvValue('DB_PORT', '3306'),
        'name'    => $getEnvValue('DB_DATABASE', 'db_biaya_mahasiswa'),
        'user'    => $getEnvValue('DB_USERNAME', 'root'),
        'pass'    => $getEnvValue('DB_PASSWORD', ''),
        'charset' => 'utf8mb4',
    ],

    'recaptcha' => [
        'site_key'   => $getEnvValue('RECAPTCHA_SITE_KEY', ''),
        'secret_key' => $getEnvValue('RECAPTCHA_SECRET_KEY', ''),
    ],

    'app' => [
        'environment' => strtolower($getEnvValue('APP_ENV', 'local')),
        'payment_mode' => strtolower($getEnvValue('PAYMENT_MODE', 'disabled')),
        'url' => rtrim(
            $getEnvValue('APP_URL', 'http://127.0.0.1:8000'),
            '/'
        ),
    ],

    'midtrans' => [
        'server_key' => $getEnvValue('MIDTRANS_SERVER_KEY', ''),
        'client_key' => $getEnvValue('MIDTRANS_CLIENT_KEY', ''),
        'is_production' => $getEnvValue(
            'MIDTRANS_IS_PRODUCTION',
            'false'
        ) === 'true',
    ],

    'admin' => [
        'username' => $getEnvValue('ADMIN_USERNAME'),
        'password' => $getEnvValue('ADMIN_PASSWORD'),
    ],
];
