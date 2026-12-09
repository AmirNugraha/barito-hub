<?php

namespace App\Modules\Hub\Auth;

enum LoginMethod: string
{
    case Google = 'google';
    case Emergency = 'emergency';
}
