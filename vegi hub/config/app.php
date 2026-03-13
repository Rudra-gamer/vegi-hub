<?php
/**
 * Shared runtime configuration helpers.
 */

if (file_exists(__DIR__ . '/secrets.local.php')) {
    require_once __DIR__ . '/secrets.local.php';
}

function configValue(string $name, ?string $default = null): string
{
    $candidates = [
        getenv($name) ?: null,
        $_ENV[$name] ?? null,
        $_SERVER[$name] ?? null,
        defined($name) ? constant($name) : null,
    ];

    foreach ($candidates as $candidate) {
        $candidate = is_string($candidate) ? trim($candidate) : '';
        if ($candidate !== '') {
            return $candidate;
        }
    }

    return $default ?? '';
}

function boolConfigValue(string $name, bool $default = false): bool
{
    $value = strtolower(configValue($name, $default ? 'true' : 'false'));
    return in_array($value, ['1', 'true', 'yes', 'on'], true);
}

function requestIsHttps(): bool
{
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
        return true;
    }

    $forwardedProto = strtolower(trim($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''));
    return $forwardedProto === 'https';
}

function urlOrigin(string $url): string
{
    $parts = parse_url($url);
    if (!is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
        return '';
    }

    $origin = $parts['scheme'] . '://' . $parts['host'];
    if (!empty($parts['port'])) {
        $origin .= ':' . $parts['port'];
    }

    return $origin;
}

function getAllowedOrigins(): array
{
    $configuredOrigins = configValue('APP_ALLOWED_ORIGINS', '');
    $origins = [];

    if ($configuredOrigins !== '') {
        $items = preg_split('/\s*,\s*/', $configuredOrigins);
        foreach ($items as $item) {
            $origin = urlOrigin($item) ?: trim($item);
            if ($origin !== '') {
                $origins[$origin] = true;
            }
        }
    }

    $appUrlOrigin = urlOrigin(configValue('APP_URL', ''));
    if ($appUrlOrigin !== '') {
        $origins[$appUrlOrigin] = true;
    }

    return array_keys($origins);
}

function applyCommonHeaders(array $allowedMethods = ['GET', 'POST', 'PUT', 'DELETE', 'OPTIONS']): void
{
    header('Content-Type: application/json; charset=utf-8');

    $origin = trim($_SERVER['HTTP_ORIGIN'] ?? '');
    $allowedOrigins = getAllowedOrigins();
    if ($origin !== '' && in_array($origin, $allowedOrigins, true)) {
        header('Access-Control-Allow-Origin: ' . $origin);
        header('Vary: Origin');
    }

    header('Access-Control-Allow-Methods: ' . implode(', ', $allowedMethods));
    header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
    header('Cache-Control: no-store, no-cache, must-revalidate');
    header('Pragma: no-cache');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
}
