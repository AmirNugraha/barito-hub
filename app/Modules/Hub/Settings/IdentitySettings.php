<?php

namespace App\Modules\Hub\Settings;

use Spatie\LaravelSettings\Settings;

/**
 * Identitas instansi yang tampil di sisi pengguna dan di kebijakan privasi.
 */
class IdentitySettings extends Settings
{
    public string $institution_name;

    public ?string $footer_text;

    /** Kosong = halaman /tentang#privasi bawaan. */
    public ?string $privacy_url;

    /** Kontak staf IT untuk pertanyaan dan permintaan data pribadi. */
    public ?string $support_contact;

    /** Tanggal berlaku kebijakan privasi (Y-m-d). */
    public ?string $privacy_updated_at;

    /** UUID baris stored_files untuk logo instansi. */
    public ?string $logo_file_id;

    public static function group(): string
    {
        return 'identity';
    }
}
