<?php

namespace App\Providers;

use App\Models\Assignment;
use App\Models\Grade;
use App\Models\Lesson;
use App\Models\Submission;
use App\Policies\AssignmentPolicy;
use App\Policies\GradePolicy;
use App\Policies\LessonPolicy;
use App\Policies\SubmissionPolicy;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The policy mappings for the application.
     *
     * @var array
     */
    protected $policies = [
        Assignment::class => AssignmentPolicy::class,
        Grade::class => GradePolicy::class,
        Lesson::class => LessonPolicy::class,
        Submission::class => SubmissionPolicy::class,
    ];

    /**
     * Register services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        $this->registerPolicies();
    }
}
