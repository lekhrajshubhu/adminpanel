<?php

namespace Systha\adminpanel\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class AdminPanelUninstallCommand extends Command
{
    protected $signature = 'adminpanel:uninstall';

    protected $description = 'Remove published admin panel assets from public/admin-panel';

    public function handle(): int
    {
        $targetPath = public_path(config('adminpanel.public_path', 'admin-panel'));

        if (!is_dir($targetPath)) {
            $this->warn("Nothing to remove. Path not found: {$targetPath}");
            return self::SUCCESS;
        }

        File::deleteDirectory($targetPath);

        $this->info("Removed admin panel assets: {$targetPath}");

        return self::SUCCESS;
    }
}
