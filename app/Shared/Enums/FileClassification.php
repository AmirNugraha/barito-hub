<?php

namespace App\Shared\Enums;

/**
 * Klasifikasi berkas yang menentukan siapa boleh mengunduh (StoredFilePolicy).
 */
enum FileClassification: string
{
    /** Semua orang, termasuk tamu (misalnya logo instansi). */
    case Public = 'umum';

    /** Pegawai yang login dan aktif. */
    case Internal = 'internal';

    /** Pemilik berkas dan administrator. */
    case Restricted = 'terbatas';
}
