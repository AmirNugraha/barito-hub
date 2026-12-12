<?php

namespace App\Shared\Contracts;

/**
 * Daftar berkas yang dirujuk sebuah modul tanpa relasi fileable (misalnya logo
 * di Pengaturan). Modul mendaftarkannya dengan tag "files.references" agar
 * hub:prune-files tidak menghapus berkas yang masih dipakai.
 */
interface StoredFileReferences
{
    /**
     * @return list<string> UUID baris stored_files yang masih dipakai
     */
    public function referencedFileIds(): array;
}
