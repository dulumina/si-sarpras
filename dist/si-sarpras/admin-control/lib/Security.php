<?php

declare(strict_types=1);

namespace AdminControl;

/** Lapisan keamanan mandiri: HTTPS, Origin, session, CSRF, rate limit. */
final class Security
{
    public static function guard(array $config): void
    {
        if (PHP_SAPI === 'cli') {
            return;
        }

        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || strtolower($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';

        if (!$https && empty($config['allow_http'])) {
            Http::json(['error' => 'HTTPS wajib.'], 403);
        }

        $origin = rtrim((string) ($_SERVER['HTTP_ORIGIN'] ?? ''), '/');
        if ($origin !== '' && !hash_equals((string) $config['origin'], $origin)) {
            Http::json(['error' => 'Origin tidak diizinkan.'], 403);
        }

        if (Http::isPost() && $origin === '') {
            Http::json(['error' => 'Header Origin wajib untuk POST.'], 403);
        }

        self::session($config);
    }

    public static function session(array $config): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        $savePath = $config['state_path'].'/sessions';
        if (!is_dir($savePath)) {
            mkdir($savePath, 0700, true);
        }

        session_save_path($savePath);
        session_name((string) $config['session_name']);
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => (string) ($config['cookie_path'] ?? '/admin-console'),
            'secure' => empty($config['allow_http']),
            'httponly' => true,
            'samesite' => 'Strict',
        ]);
        ini_set('session.use_strict_mode', '1');
        session_start();

        $now = time();
        $idle = (int) ($config['session_ttl'] ?? 1800);
        $absolute = (int) ($config['absolute_ttl'] ?? 28800);
        $seen = (int) ($_SESSION['seen_at'] ?? $now);

        if (isset($_SESSION['authenticated']) && ($now - $seen > $idle || $now - (int) ($_SESSION['auth_at'] ?? $now) > $absolute)) {
            self::destroy();
            session_start();
        }

        $_SESSION['seen_at'] = $now;
    }

    public static function destroy(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires' => time() - 42000,
                'path' => $params['path'],
                'secure' => $params['secure'],
                'httponly' => $params['httponly'],
                'samesite' => 'Strict',
            ]);
        }
        session_destroy();
    }

    public static function csrf(): string
    {
        if (empty($_SESSION['csrf'])) {
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
        }

        return (string) $_SESSION['csrf'];
    }

    public static function checkCsrf(): void
    {
        $token = Http::string('csrf');
        if ($token === '' && isset($_SERVER['HTTP_X_CSRF_TOKEN'])) {
            $token = (string) $_SERVER['HTTP_X_CSRF_TOKEN'];
        }

        if (empty($_SESSION['csrf']) || !hash_equals((string) $_SESSION['csrf'], $token)) {
            Http::json(['error' => 'CSRF tidak valid.'], 403);
        }
    }

    public static function authenticated(): bool
    {
        return ($_SESSION['authenticated'] ?? false) === true;
    }

    public static function stepUpValid(array $config): bool
    {
        $at = (int) ($_SESSION['stepup_at'] ?? 0);
        return $at > 0 && time() - $at <= (int) ($config['stepup_ttl'] ?? 180);
    }

    public static function login(string $deviceId): void
    {
        session_regenerate_id(true);
        $_SESSION['authenticated'] = true;
        $_SESSION['device_id'] = $deviceId;
        $_SESSION['auth_at'] = time();
        $_SESSION['stepup_at'] = time();
        $_SESSION['seen_at'] = time();
        unset($_SESSION['creation'], $_SESSION['request']);
    }
}
