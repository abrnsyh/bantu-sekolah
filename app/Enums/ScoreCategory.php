<?php

namespace App\Enums;

enum ScoreCategory: string
{
    case Direkomendasikan = 'direkomendasikan';
    case Dipertimbangkan = 'dipertimbangkan';
    case Tidak = 'tidak';
}
