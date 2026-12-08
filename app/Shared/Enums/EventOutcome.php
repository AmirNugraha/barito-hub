<?php

namespace App\Shared\Enums;

enum EventOutcome: string
{
    case Success = 'success';
    case Denied = 'denied';
    case Failed = 'failed';
}
