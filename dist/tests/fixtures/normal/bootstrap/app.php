<?php

use Illuminate\Foundation\Application;
use Illuminate\Contracts\Console\Kernel as ConsoleKernelContract;

$app = Application::configure(basePath: dirname(__DIR__))->create();
$app->singleton(ConsoleKernelContract::class, function () {
    return new class implements ConsoleKernelContract {
        public function bootstrap() {}
        public function all() { return ['migrate' => true, 'migrate:status' => true]; }
        public function call($command, array $parameters = [], $outputBuffer = null) {
            if ($outputBuffer) { $outputBuffer->writeln('ok '.$command); }
            return 0;
        }
        public function output() { return ''; }
        public function queue($command, array $parameters = []) {}
        public function terminate($input, $status) {}
    };
});
return $app;
