<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // @rp($angka) -> "Rp 1.250.000"
        Blade::directive('rp', fn ($expr) => "<?php echo 'Rp '.number_format((int) ({$expr}), 0, ',', '.'); ?>");

        Paginator::defaultView('vendor.pagination.simple');
        config(['app.locale' => 'id']);
        \Carbon\Carbon::setLocale('id');
    }
}
