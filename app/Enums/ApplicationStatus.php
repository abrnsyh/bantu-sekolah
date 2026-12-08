<?php

namespace App\Enums;

enum ApplicationStatus: string
{
    case Draft = 'draft';
    case Scored = 'scored';
    case Assessed = 'assessed';
    case SurveyPending = 'survey_pending';
    case Surveyed = 'surveyed';
    case Decided = 'decided';
}
