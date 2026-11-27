<?php

namespace Symfony\Component\Console\Output {
    interface OutputInterface { public function write($messages, bool $newline = false, int $options = 0): void; public function writeln($messages, int $options = 0): void; }
    class StreamOutput implements OutputInterface { private $stream; public function __construct($stream) { $this->stream = $stream; } public function write($messages, bool $newline = false, int $options = 0): void { fwrite($this->stream, (string)$messages.($newline?"\n":'')); } public function writeln($messages, int $options = 0): void { $this->write($messages, true, $options); } }
    class ConsoleOutput extends StreamOutput { private OutputInterface $err; public function __construct(int $verbosity = 0, ?bool $decorated = null, ?OutputInterface $errorOutput = null) { parent::__construct(fopen('php://temp', 'w+')); $this->err = $errorOutput ?: new StreamOutput(fopen('php://temp', 'w+')); } public function getErrorOutput(): OutputInterface { return $this->err; } }
}
namespace Illuminate\Contracts\Console {
    interface Kernel { public function bootstrap(); public function all(); public function call($command, array $parameters = [], $outputBuffer = null); }
}
namespace AdminControlTests {
    class FakeKernel implements \Illuminate\Contracts\Console\Kernel {
        public array $commands = ['migrate' => true, 'migrate:status' => true, 'db:show' => true];
        public function bootstrap() {}
        public function all() { return $this->commands; }
        public function call($command, array $parameters = [], $outputBuffer = null) {
            if ($outputBuffer) { $outputBuffer->writeln('ok '.$command); $outputBuffer->getErrorOutput()->writeln(''); }
            return 0;
        }
    }
    class FakeApp {
        public function make($class) { return new FakeKernel(); }
        public function isBooted() { return true; }
    }
}
