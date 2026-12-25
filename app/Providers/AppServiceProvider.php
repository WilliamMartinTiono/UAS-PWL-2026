<?php

namespace App\Providers;

use App\Support\Rupiah;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Model::preventLazyLoading($this->app->runningUnitTests());
        Blade::directive('rp', fn (string $expression): string => '<?php echo e('.Rupiah::class."::format({$expression})); ?>");
    }
}
