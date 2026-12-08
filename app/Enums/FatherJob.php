<?php

namespace App\Enums;

enum FatherJob: string
{
    case TidakBekerja = 'tidak_bekerja';
    case BuruhHarian = 'buruh_harian';
    case Informal = 'informal';
    case Wiraswasta = 'wiraswasta';
    case Pns = 'pns';
}
