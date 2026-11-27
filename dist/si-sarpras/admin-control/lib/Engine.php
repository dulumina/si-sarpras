<?php

declare(strict_types=1);

namespace AdminControl;

use Illuminate\Contracts\Console\Kernel as ConsoleKernel;
use Illuminate\Foundation\Application;
use Symfony\Component\Console\Output\ConsoleOutput;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Output\StreamOutput;

/**
 * Adapter konsol. Bootstrap tahap-demi-tahap agar diagnostic mode tahu
 * tepat di mana kegagalan terjadi. TIDAK menjalankan shell dan TIDAK
 *memakai HTTP kernel atau route aplikasi secara langsung.
 */
final class Engine
{
    private ?Application $app = null;
    private ?ConsoleKernel $kernel = null;
    private array $stages = [];
    private ?array $failure = null;

    public function __construct(private array $config)
    {
    }

    public function boot(): bool
    {
        if ($this->kernel !== null) {
            return true;
        }

        $appPath = rtrim((string) $this->config['app_path'], '/');

        if (!$this->step('autoload', function () use ($appPath): void {
            if (!is_file($appPath.'/vendor/autoload.php')) {
                throw new \RuntimeException('vendor/autoload.php tidak ditemukan.');
            }
            require_once $appPath.'/vendor/autoload.php';
            if (!class_exists(Application::class)) {
                throw new \RuntimeException('Kelas Laravel Application tidak tersedia setelah autoload.');
            }
        })) {
            return false;
        }

        if (!$this->step('application', function () use ($appPath): void {
            $app = require $appPath.'/bootstrap/app.php';
            if (!$app instanceof Application) {
                throw new \RuntimeException('bootstrap/app.php tidak menghasilkan Illuminate\\Foundation\\Application.');
            }
            $this->app = $app;
        })) {
            return false;
        }

        if (!$this->step('kernel', function (): void {
            $kernel = $this->app?->make(ConsoleKernel::class);
            if (!$kernel instanceof ConsoleKernel) {
                throw new \RuntimeException('Console Kernel tidak dapat di-resolve.');
            }
            $this->kernel = $kernel;
        })) {
            return false;
        }

        return $this->step('bootstrap', function (): void {
            $this->kernel?->bootstrap();
        });
    }

    public function stages(): array
    {
        return $this->stages;
    }

    public function failure(): ?array
    {
        return $this->failure;
    }

    /** @return array<int,string> */
    public function commandNames(): array
    {
        if (!$this->boot()) {
            return [];
        }

        return array_keys($this->kernel?->all() ?? []);
    }

    /** @param array<string,mixed> $parameters */
    public function run(string $command, array $parameters): array
    {
        $started = microtime(true);
        if (!$this->boot()) {
            return [
                'exit_code' => 1,
                'stdout' => '',
                'stderr' => 'Console Kernel belum siap. Mode recovery aktif; perintah tidak dijalankan.',
                'duration' => round(microtime(true) - $started, 3),
            ];
        }

        if (!array_key_exists($command, $this->kernel?->all() ?? [])) {
            return [
                'exit_code' => 1,
                'stdout' => '',
                'stderr' => 'Perintah tidak terdaftar di console kernel.',
                'duration' => round(microtime(true) - $started, 3),
            ];
        }

        $stdoutStream = fopen('php://temp', 'w+');
        $stderrStream = fopen('php://temp', 'w+');
        if ($stdoutStream === false || $stderrStream === false) {
            throw new \RuntimeException('Tidak dapat membuka buffer output.');
        }

        $verbosity = defined(OutputInterface::class.'::VERBOSITY_NORMAL')
            ? OutputInterface::VERBOSITY_NORMAL
            : 32;
        $output = new ConsoleOutput($verbosity, false, new StreamOutput($stderrStream));

        try {
            $exitCode = $this->kernel?->call($command, $parameters, $output) ?? 1;
        } catch (\Throwable $exception) {
            $exitCode = 1;
            fwrite($stderrStream, Audit::safe($exception->getMessage(), 1000));
        }

        rewind($stdoutStream);
        rewind($stderrStream);

        return [
            'exit_code' => (int) $exitCode,
            'stdout' => (string) stream_get_contents($stdoutStream),
            'stderr' => (string) stream_get_contents($stderrStream),
            'duration' => round(microtime(true) - $started, 3),
        ];
    }

    private function step(string $name, callable $callback): bool
    {
        try {
            $callback();
            $this->stages[] = ['stage' => $name, 'ok' => true];
            return true;
        } catch (\Throwable $exception) {
            $this->stages[] = ['stage' => $name, 'ok' => false];
            $this->failure = [
                'stage' => $name,
                'type' => get_class($exception),
                'message' => Audit::safe($exception->getMessage(), 600),
            ];
            return false;
        }
    }
}
