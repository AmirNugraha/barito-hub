<?php

namespace App\Shared\Enums;

/**
 * Kategori unggahan beserta aturannya (BSSN kategori k): ekstensi yang boleh,
 * MIME hasil deteksi isi (bukan dari klien) untuk tiap ekstensi, ukuran
 * maksimal, dan klasifikasi bawaan. Kategori baru ditambah saat dipakai
 * (misalnya template surat DOCX di S4).
 */
enum FileCategory: string
{
    case IdentityLogo = 'identity_logo';
    case EmployeeImport = 'employee_import';

    /**
     * @return array<string, list<string>> ekstensi => MIME yang diterima
     */
    public function allowedTypes(): array
    {
        return match ($this) {
            self::IdentityLogo => [
                'png' => ['image/png'],
                'jpg' => ['image/jpeg'],
                'jpeg' => ['image/jpeg'],
                'webp' => ['image/webp'],
                'svg' => ['image/svg+xml', 'image/svg', 'text/xml', 'application/xml', 'text/plain'],
            ],
            self::EmployeeImport => [
                'csv' => ['text/csv', 'text/plain', 'application/csv'],
            ],
        };
    }

    public function maxKilobytes(): int
    {
        return match ($this) {
            self::IdentityLogo, self::EmployeeImport => 1024,
        };
    }

    public function classification(): FileClassification
    {
        return match ($this) {
            self::IdentityLogo => FileClassification::Public,
            self::EmployeeImport => FileClassification::Restricted,
        };
    }

    /**
     * MIME untuk atribut accept di form unggah (pemeriksaan sisi klien saja).
     *
     * @return list<string>
     */
    public function acceptedMimes(): array
    {
        $mimes = match ($this) {
            self::IdentityLogo => ['image/png', 'image/jpeg', 'image/webp', 'image/svg+xml'],
            self::EmployeeImport => ['text/csv', 'text/plain', 'application/csv', 'application/vnd.ms-excel'],
        };

        return $mimes;
    }

    public function isImage(): bool
    {
        return $this === self::IdentityLogo;
    }
}
