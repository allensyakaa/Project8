<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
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
        // Template Dasher memakai Bootstrap 5, bukan Tailwind
        Paginator::useBootstrapFive();

        // @rupiah($angka) -> "Rp 1.250.000"
        Blade::directive('rupiah', function (string $ekspresi) {
            return "<?php echo 'Rp ' . number_format((float) ({$ekspresi}), 0, ',', '.'); ?>";
        });

        // @qty($angka) -> "2,5" atau "3" (tanpa nol di belakang koma)
        Blade::directive('qty', function (string $ekspresi) {
            return "<?php echo rtrim(rtrim(number_format((float) ({$ekspresi}), 2, ',', '.'), '0'), ','); ?>";
        });
    }
}
