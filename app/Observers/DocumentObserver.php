<?php

namespace App\Observers;

use App\Models\Document;

class DocumentObserver
{
    public function saved(Document $document): void
    {
        $this->syncApplicationScore($document);
    }

    public function deleted(Document $document): void
    {
        $this->syncApplicationScore($document);
    }

    private function syncApplicationScore(Document $document): void
    {
        $application = $document->application;

        if ($application === null) {
            return;
        }

        app(ApplicationObserver::class)->syncScore($application);
    }
}
