<?php

namespace Systha\adminpanel;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class AdminpanelServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/adminpanel.php', 'adminpanel');

        $this->app['router']->aliasMiddleware('adminpanel.auth', \Systha\Core\Http\Middleware\AdminPanelJwtAuth::class);
        $this->app['router']->aliasMiddleware('systha.admin.auth', \Systha\Core\Http\Middleware\AdminPanelJwtAuth::class);

        // Legacy alias
        $this->app['router']->aliasMiddleware('tenant.context', \Systha\Core\Http\Middleware\TenantContextFromToken::class);
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__ . '/../config/adminpanel.php' => config_path('adminpanel.php'),
        ], 'adminpanel-config');

        $this->loadRoutesFrom(__DIR__ . '/../routes/api.php');
        $this->registerSpaFallbackRoute();

        if ($this->app->runningInConsole()) {
            $this->commands($this->discoverCommands());
        }
    }

    private function discoverCommands(): array
    {
        $commands = [];
        $namespace = __NAMESPACE__ . '\\Commands\\';

        foreach (glob(__DIR__ . '/Commands/*Command.php') as $file) {
            $class = $namespace . pathinfo($file, PATHINFO_FILENAME);

            if (class_exists($class)) {
                $commands[] = $class;
            }
        }

        return $commands;
    }

    private function registerSpaFallbackRoute(): void
    {
        $prefix = trim((string) config('adminpanel.public_path', 'admin-panel'), '/');
        $indexPath = public_path($prefix . '/index.html');

        Route::middleware('web')
            ->get($prefix . '/{any?}', function (Request $request) use ($indexPath, $prefix) {
                if ($request->path() === $prefix) {
                    return redirect('/' . $prefix . '/dashboard');
                }

                $relativePath = ltrim(str_replace($prefix, '', $request->path()), '/');
                $requestedFile = public_path($prefix . ($relativePath !== '' ? '/' . $relativePath : ''));

                if ($relativePath !== '' && is_file($requestedFile)) {
                    return response()->file($requestedFile);
                }

                if (!is_file($indexPath)) {
                    abort(404, 'Admin panel build not found. Run: php artisan adminpanel:setup');
                }

                return response()->file($indexPath);
            })
            ->where('any', '.*');
    }
}
