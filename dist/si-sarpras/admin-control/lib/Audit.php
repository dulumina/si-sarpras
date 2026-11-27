<?php

declare(strict_types=1);

namespace AdminControl;

/** Audit log JSONL. Tidak pernah menyimpan secret atau mentah .env. */
final class Audit
{
    public static function safe(string $value, int $limit = 2000): string
    {
        $value = preg_replace(
            '/(password|secret|token|api[_-]?key|private[_-]?key|app_key)\s*[=:]\s*\S+/i',
            '$1=[REDACTED]',
            $value
        ) ?? $value;
        $value = preg_replace('/\b[A-Za-z0-9+\/]{40,}={0,2}\b/', '[REDACTED]', $value) ?? $value;
        $value = str_replace(["\r", "\n", "\0"], ' ', $value);
        $value = preg_replace('/\s+/', ' ', $value) ?? $value;

        return mb_substr($value, 0, $limit);
    }

    /** @param array<string,mixed> $event */
    public static function record(Store $store, array $event): void
    {
        $safe = [];
        foreach ($event as $key => $value) {
            $safe[(string) $key] = is_scalar($value) ? self::safe((string) $value, 1000) : null;
        }

        $safe['timestamp'] = gmdate('c');
        $safe['ip'] = self::clientIp();

        $store->appendLine('audit.jsonl', json_encode($safe, JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE) ?: '{}');
    }

    public static function clientIp(): string
    {
        // IP dicatat sebagai informasi, bukan faktor autentikasi.
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        return is_string($ip) && filter_var($ip, FILTER_VALIDATE_IP) ? $ip : 'unknown';
    }
}
