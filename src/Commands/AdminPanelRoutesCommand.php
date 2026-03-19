<?php

namespace Systha\adminpanel\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;

class AdminPanelRoutesCommand extends Command
{
    protected $signature = 'adminpanel:routes';

    protected $description = 'List adminpanel API routes only (api/v1/admin/*).';

    public function handle(): int
    {
        $rows = $this->collectRows('api/v1/admin');

        if ($rows->isEmpty()) {
            $this->warn('No adminpanel API routes found for prefix: api/v1/admin');
            return self::SUCCESS;
        }

        $this->table(['METHOD', 'URI', 'NAME', 'ACTION', 'MIDDLEWARE'], $rows->all());

        return self::SUCCESS;
    }

    /**
     * @return Collection<int, array<int, string>>
     */
    private function collectRows(string $prefix): Collection
    {
        return collect(Route::getRoutes()->getRoutes())
            ->filter(function ($route) use ($prefix): bool {
                return str_starts_with($route->uri(), $prefix);
            })
            ->map(function ($route): array {
                $methods = implode('|', array_values(array_diff($route->methods(), ['HEAD'])));
                $middleware = implode(', ', $route->middleware());

                return [
                    $methods,
                    $route->uri(),
                    (string) ($route->getName() ?? ''),
                    $route->getActionName(),
                    $middleware,
                ];
            })
            ->sortBy(fn (array $row): string => $row[1] . '|' . $row[0])
            ->values();
    }
}
