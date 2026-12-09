<?php

namespace App\Providers;

use App\Models\Application;
use App\Models\Assessment;
use App\Models\Document;
use App\Models\FinalDecision;
use App\Models\HomeSurvey;
use App\Models\Student;
use App\Observers\ApplicationObserver;
use App\Observers\AuditObserver;
use App\Observers\DocumentObserver;
use App\Observers\StudentObserver;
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
        Application::observe(ApplicationObserver::class);
        Application::observe(AuditObserver::class);
        Assessment::observe(AuditObserver::class);
        Document::observe(DocumentObserver::class);
        FinalDecision::observe(AuditObserver::class);
        HomeSurvey::observe(AuditObserver::class);
        Student::observe(StudentObserver::class);
    }
}
