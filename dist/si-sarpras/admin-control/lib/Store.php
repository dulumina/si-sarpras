<?php

declare(strict_types=1);

namespace AdminControl;

/** Penyimpanan state berbasis file dengan kunci eksplisit. */
final class Store
{
    public function __construct(private string $statePath)
    {
        if (!is_dir($this->statePath)) {
            mkdir($this->statePath, 0700, true);
        }
    }

    public function path(string $name): string
    {
        if (!preg_match('/^[a-z0-9_.-]+$/', $name)) {
            throw new \InvalidArgumentException('Nama state tidak valid.');
        }

        return $this->statePath.'/'.$name;
    }

    public function exists(string $name): bool
    {
        return is_file($this->path($name));
    }

    /** @return array<string,mixed> */
    public function read(string $name, array $default = []): array
    {
        $path = $this->path($name);
        if (!is_file($path)) {
            return $default;
        }

        $handle = fopen($path, 'rb');
        if ($handle === false) {
            return $default;
        }

        flock($handle, LOCK_SH);
        $raw = stream_get_contents($handle);
        flock($handle, LOCK_UN);
        fclose($handle);

        $decoded = json_decode(is_string($raw) ? $raw : '', true);
        return is_array($decoded) ? $decoded : $default;
    }

    /** @param array<string,mixed> $data */
    public function write(string $name, array $data): void
    {
        $path = $this->path($name);
        $handle = fopen($path, 'c+b');
        if ($handle === false) {
            throw new \RuntimeException('Tidak dapat menulis state.');
        }

        flock($handle, LOCK_EX);
        ftruncate($handle, 0);
        rewind($handle);
        fwrite($handle, json_encode($data, JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE));
        fflush($handle);
        flock($handle, LOCK_UN);
        fclose($handle);
        @chmod($path, 0600);
    }

    /** @param callable(array<string,mixed>):array<string,mixed> $mutator */
    public function update(string $name, callable $mutator, array $default = []): array
    {
        $path = $this->path($name);
        $handle = fopen($path, 'c+b');
        if ($handle === false) {
            throw new \RuntimeException('Tidak dapat mengunci state.');
        }

        flock($handle, LOCK_EX);
        $raw = stream_get_contents($handle);
        $current = json_decode(is_string($raw) ? $raw : '', true);
        $current = is_array($current) ? $current : $default;
        $next = $mutator($current);

        rewind($handle);
        ftruncate($handle, 0);
        fwrite($handle, json_encode($next, JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE));
        fflush($handle);
        flock($handle, LOCK_UN);
        fclose($handle);
        @chmod($path, 0600);

        return $next;
    }

    public function appendLine(string $name, string $line): void
    {
        $handle = fopen($this->path($name), 'ab');
        if ($handle === false) {
            return;
        }

        flock($handle, LOCK_EX);
        fwrite($handle, rtrim($line, "\r\n")."\n");
        fflush($handle);
        flock($handle, LOCK_UN);
        fclose($handle);
        @chmod($this->path($name), 0600);
    }

    /** Pembatas laju tetap, berbasis file, tanpa dependency Laravel. */
    public function allowed(string $bucket, int $limit, int $windowSeconds): bool
    {
        $key = 'rate_'.preg_replace('/[^a-zA-Z0-9]/', '_', $bucket);
        $now = time();

        $result = $this->update($key, static function (array $state) use ($now, $limit, $windowSeconds): array {
            $hits = [];
            foreach ($state['hits'] ?? [] as $hit) {
                if (is_numeric($hit) && (int) $hit > $now - $windowSeconds) {
                    $hits[] = (int) $hit;
                }
            }

            if (count($hits) >= $limit) {
                $state['hits'] = $hits;
                $state['allowed'] = false;
                return $state;
            }

            $hits[] = $now;
            $state['hits'] = $hits;
            $state['allowed'] = true;
            return $state;
        }, ['hits' => []]);

        return ($result['allowed'] ?? false) === true;
    }
}
