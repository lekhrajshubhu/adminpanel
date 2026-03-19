<?php

namespace Systha\adminpanel\Commands;

use Illuminate\Console\Command;

class SysthaAdminRoutesCommand extends Command
{
    protected $signature = 'systha:admin:routes';

    protected $description = 'Canonical command alias for adminpanel:routes.';

    public function handle(): int
    {
        return (int) $this->call('adminpanel:routes');
    }
}
