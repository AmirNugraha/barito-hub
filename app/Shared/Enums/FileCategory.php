<?php

namespace App\Shared\Enums;

/**
 * Kategori unggahan beserta aturannya (BSSN kategori k): ekstensi yang boleh,
 * MIME hasil deteksi isi (bukan dari klien) untuk tiap ekstensi, ukuran
 * maksimal, dan klasifikasi bawaan. Kategori baru ditambah saat dipakai
 * (template surat DOCX ditambah di S4).
 */
enum FileCategory: string
{
    case IdentityLogo = 'identity_logo';
    case EmployeeImport = 'employee_import';
    case LetterTemplate = 'letter_template';
    case ItemPhoto = 'item_photo';
    case MonthlyReport = 'monthly_report';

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
            // DOCX adalah arsip ZIP; finfo bisa mengenalinya sebagai salah satu dari keduanya.
            self::ItemPhoto => [
                'jpg' => ['image/jpeg'],
                'jpeg' => ['image/jpeg'],
                'webp' => ['image/webp'],
                'png' => ['image/png'],
            ],
            self::LetterTemplate => [
                'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip'],
            ],
            self::MonthlyReport => [
                'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip'],
            ],
        };
    }

    public function maxKilobytes(): int
    {
        return match ($this) {
            self::IdentityLogo, self::EmployeeImport => 1024,
            self::LetterTemplate, self::MonthlyReport => 10240,
            self::ItemPhoto => 2048,
        };
    }

    public function classification(): FileClassification
    {
        return match ($this) {
            self::IdentityLogo => FileClassification::Public,
            self::EmployeeImport => FileClassification::Restricted,
            // Semua pegawai aktif boleh mengunduh template versi aktif (AC09).
            self::LetterTemplate => FileClassification::Internal,
            // Foto barang BMN untuk pegawai yang login (S6; unggah di panel /bmn S7).
            self::ItemPhoto => FileClassification::Internal,
            // Laporan bulanan per seksi dibuat sistem (S8a); diunduh lewat MonthlyReportPolicy.
            self::MonthlyReport => FileClassification::Restricted,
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
            self::LetterTemplate => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
            self::ItemPhoto => ['image/jpeg', 'image/webp', 'image/png'],
            self::MonthlyReport => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
        };

        return $mimes;
    }

    /**
     * Kategori yang diunduh lewat rute modulnya sendiri, dengan Policy modul
     * (template surat: hanya versi aktif untuk pegawai; laporan bulanan: sesuai
     * cakupan unit). Rute umum /berkas/{id} menolak kategori ini.
     */
    public function hasDedicatedRoute(): bool
    {
        return in_array($this, [self::LetterTemplate, self::MonthlyReport], true);
    }

    public function isImage(): bool
    {
        return in_array($this, [self::IdentityLogo, self::ItemPhoto], true);
    }
}
