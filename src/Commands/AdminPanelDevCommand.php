<?php

namespace Systha\adminpanel\Commands;

use Illuminate\Console\Command;
use Symfony\Component\Process\Process;

class AdminPanelDevCommand extends Command
{
    protected $signature = 'adminpanel:dev {--host=127.0.0.1 : Dev server host} {--port=5173 : Dev server port}';

    protected $description = 'Run adminpanel frontend in Vite dev mode.';

    public function handle(): int
    {
        $packageRoot = dirname(__DIR__, 2);
        $host = (string) $this->option('host');
        $port = (string) $this->option('port');

        if (!file_exists($packageRoot . '/package.json')) {
            $this->error('package.json not found in adminpanel package root.');
            return self::FAILURE;
        }

        if (!$this->hasBinary('node') || !$this->hasBinary('npm')) {
            $this->error('Node.js and npm are required to run admin panel dev server.');
            return self::FAILURE;
        }

        $this->info("Starting admin panel dev server at http://{$host}:{$port}");

        $command = ['npm', 'run', 'dev', '--', '--host=' . $host, '--port=' . $port];
        $process = new Process($command, $packageRoot);
        $process->setTimeout(null);
        $process->run(function ($type, $buffer) {
            $this->output->write($buffer);
        });

        return $process->isSuccessful() ? self::SUCCESS : self::FAILURE;
    }

    private function hasBinary(string $binary): bool
    {
        $process = new Process(['which', $binary]);
        $process->run();

        return $process->isSuccessful();
    }
}
