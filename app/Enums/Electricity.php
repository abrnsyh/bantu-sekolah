<?php

namespace App\Enums;

enum Electricity: string
{
    case TidakAda = 'tidak_ada';
    case VA450 = '450';
    case VA900 = '900';
    case VA1300Plus = '1300_plus';
}
