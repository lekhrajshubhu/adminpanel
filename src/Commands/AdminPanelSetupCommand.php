<?php

namespace Systha\adminpanel\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;

class AdminPanelSetupCommand extends Command
{
    protected $signature = 'adminpanel:setup {--skip-install : Skip npm install/ci and only run build}';

    protected $description = 'Build Vue 3 + Vuetify 3 admin panel assets and publish to public/admin-panel';

    public function handle(): int
    {
        $this->ensureJwtConfigured();

        $packageRoot = dirname(__DIR__, 2);
        $frontendPath = $packageRoot . '/' . trim((string) config('adminpanel.frontend_path', 'resources'), '/');
        $distPath = $frontendPath . '/dist';
        $npmPath = $packageRoot;
        $targetPath = public_path(config('adminpanel.public_path', 'admin-panel'));

        if (!is_dir($frontendPath)) {
            $this->error("Frontend path not found: {$frontendPath}");
            return self::FAILURE;
        }

        if (!file_exists($npmPath . '/package.json')) {
            $this->error('package.json not found in adminpanel package root.');
            return self::FAILURE;
        }

        if (!$this->hasBinary('node') || !$this->hasBinary('npm')) {
            $this->error('Node.js and npm are required to build admin panel assets.');
            return self::FAILURE;
        }

        if (!(bool) $this->option('skip-install')) {
            $installCmd = file_exists($npmPath . '/package-lock.json') ? ['npm', 'ci'] : ['npm', 'install'];
            if (!$this->runProcess($installCmd, $npmPath, 'Installing npm dependencies')) {
                return self::FAILURE;
            }
        }

        if (!$this->runProcess(['npm', 'run', 'build'], $npmPath, 'Building admin panel assets')) {
            return self::FAILURE;
        }

        if (!is_dir($distPath)) {
            $this->error("Build output not found at: {$distPath}");
            return self::FAILURE;
        }

        if (is_dir($targetPath)) {
            File::deleteDirectory($targetPath);
        }

        File::makeDirectory($targetPath, 0755, true);
        File::copyDirectory($distPath, $targetPath);

        $this->info("Admin panel assets published to: {$targetPath}");

        return self::SUCCESS;
    }

    private function ensureJwtConfigured(): void
    {
        $jwtConfigPath = config_path('jwt.php');
        if (!file_exists($jwtConfigPath)) {
            $this->call('vendor:publish', [
                '--provider' => 'Tymon\\JWTAuth\\Providers\\LaravelServiceProvider',
            ]);
        }

        if (!env('JWT_SECRET')) {
            $this->call('jwt:secret');
        }
    }

    private function hasBinary(string $binary): bool
    {
        $process = new Process(['which', $binary]);
        $process->run();

        return $process->isSuccessful();
    }

    private function runProcess(array $command, string $cwd, string $title): bool
    {
        $this->info($title . '...');

        $process = new Process($command, $cwd);
        $process->setTimeout(1800);
        $process->run(function ($type, $buffer) {
            $this->output->write($buffer);
        });

        if (!$process->isSuccessful()) {
            $this->error("Failed: " . implode(' ', $command));
            return false;
        }

        return true;
    }
}
