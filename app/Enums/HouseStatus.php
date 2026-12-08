<?php

namespace App\Enums;

enum HouseStatus: string
{
    case Menumpang = 'menumpang';
    case Sewa = 'sewa';
    case Milik = 'milik';
}
