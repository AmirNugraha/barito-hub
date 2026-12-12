<?php

namespace App\Modules\Hub\Auth;

enum LoginMethod: string
{
    case Google = 'google';
    case Emergency = 'emergency';
    // Akun uji di komputer pengembang (ADR 0012); tidak pernah aktif di produksi.
    case LocalTest = 'local_test';
}
