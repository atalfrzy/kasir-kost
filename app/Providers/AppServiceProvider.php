<?php

namespace App\Providers;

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
        // Filesystem serverless (Vercel) read-only dan folder storage tidak ikut ter-deploy,
        // sehingga folder temp ekspor Excel tidak bisa dibuat. Pakai direktori sistem
        // yang selalu bisa ditulis, baik di Vercel maupun di Laragon.
        // View pagination default Laravel (Tailwind) memakai <svg class="w-5 h-5">
        // yang ukurannya tidak terkendali karena CSS Tailwind tidak dipakai di web ini —
        // hasilnya panah pagination muncul seperti logo raksasa di bawah tabel.
        \Illuminate\Pagination\Paginator::useBootstrapFive();

        $excelCache = storage_path('framework/cache');
        if (! is_dir($excelCache) || ! is_writable($excelCache)) {
            config()->set('excel.temporary_files.local_path', rtrim(sys_get_temp_dir(), '\/').DIRECTORY_SEPARATOR.'laravel-excel');
        }
    }
}
