<?php

namespace App\Providers;

use App\Services\Dse\Pdf2HtmlReportExtractor;
use App\Services\Dse\PdfTextExtractor;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // DSE serves reports as pdf2htmlEX HTML, not raw PDF.
        $this->app->bind(PdfTextExtractor::class, Pdf2HtmlReportExtractor::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
