<?php

namespace App\Enums;

enum UserRole: string
{
    case Operator = 'operator';
    case Asesor = 'asesor';
    case Admin = 'admin';
}
