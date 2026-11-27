<?php

declare(strict_types=1);

namespace AdminControl;

/** Permukaan HTTP minimal untuk panel standalone. */
final class Http
{
    public static function method(): string
    {
        return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    }

    public static function isPost(): bool
    {
        return self::method() === 'POST';
    }

    public static function action(): string
    {
        $action = $_GET['a'] ?? '';
        return is_string($action) ? preg_replace('/[^a-z0-9_-]/', '', $action) ?? '' : '';
    }

    public static function input(string $key, mixed $default = null): mixed
    {
        if (array_key_exists($key, $_POST)) {
            return $_POST[$key];
        }

        static $body = null;
        if ($body === null) {
            $raw = file_get_contents('php://input');
            $decoded = json_decode(is_string($raw) ? $raw : '', true);
            $body = is_array($decoded) ? $decoded : [];
        }

        return $body[$key] ?? $default;
    }

    public static function string(string $key, string $default = ''): string
    {
        $value = self::input($key, $default);
        return is_string($value) ? $value : $default;
    }

    public static function e(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /** @param array<string,mixed> $data */
    public static function json(array $data, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate');
        echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
        exit;
    }

    public static function html(string $html, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: text/html; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate');
        echo $html;
        exit;
    }

    public static function redirect(string $path): never
    {
        header('Location: '.$path, true, 303);
        exit;
    }
}
