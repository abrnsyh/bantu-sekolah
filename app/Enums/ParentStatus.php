<?php

namespace App\Enums;

enum ParentStatus: string
{
    case Lengkap = 'lengkap';
    case Yatim = 'yatim';
    case Piatu = 'piatu';
    case YatimPiatu = 'yatim_piatu';
    case Cerai = 'cerai';
}
