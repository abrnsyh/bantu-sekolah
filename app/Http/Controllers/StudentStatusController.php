<?php

namespace App\Http\Controllers;

use App\Models\Application;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class StudentStatusController extends Controller
{
    public function __invoke(Request $request): View
    {
        $application = null;

        if ($request->filled('application_id')) {
            $validated = $request->validate([
                'application_id' => ['required', 'integer', 'min:1'],
            ]);

            $application = Application::query()
                ->with(['student', 'scoreResult', 'assessment', 'homeSurvey', 'finalDecision'])
                ->find($validated['application_id']);

            if ($application === null) {
                throw ValidationException::withMessages([
                    'application_id' => 'Nomor pengajuan tidak ditemukan.',
                ]);
            }
        }

        return view('student.status', [
            'application' => $application,
        ]);
    }
}
