<?php

namespace App\Enums;

enum StatusTone: string
{
    case Success = 'success';
    case Warning = 'warning';
    case Danger = 'danger';
    case Info = 'info';
    case Neutral = 'neutral';
}
