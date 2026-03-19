<?php

namespace Systha\adminpanel\Commands;

use Illuminate\Console\Command;

class SysthaAdminBuildCommand extends Command
{
    protected $signature = 'systha:admin:build';

    protected $description = 'Canonical command alias for adminpanel:build.';

    public function handle(): int
    {
        return (int) $this->call('adminpanel:build');
    }
}
