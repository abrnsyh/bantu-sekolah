<?php

namespace App\Observers;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\Student;

class StudentObserver
{
    public function saved(Student $student): void
    {
        $student->applications()
            ->whereIn('status', [ApplicationStatus::Draft, ApplicationStatus::Scored])
            ->get()
            ->each(function (Application $application) use ($student): void {
                $application->setRelation('student', $student);
                $application->save();
            });
    }
}
