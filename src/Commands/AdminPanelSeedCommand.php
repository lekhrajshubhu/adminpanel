<?php

namespace Systha\adminpanel\Commands;

use Illuminate\Console\Command;

class AdminPanelSeedCommand extends Command
{
    protected $signature = 'adminpanel:seed';

    protected $description = 'Compatibility command that proxies to core:seed.';

    public function handle(): int
    {
        $this->components->warn('adminpanel:seed is deprecated. Use core:seed.');
        return (int) $this->call('core:seed');
    }
}
