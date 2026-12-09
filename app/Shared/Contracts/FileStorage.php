<?php

namespace App\Shared\Contracts;

/**
 * Penyimpanan isi berkas. Implementasi bawaan memakai disk privat Laravel di
 * hosting; layanan penyimpanan lain (Tahap 5) cukup mengganti implementasi ini.
 */
interface FileStorage
{
    /** Nama disk yang dicatat di stored_files.disk. */
    public function disk(): string;

    public function put(string $path, string $contents): void;

    /**
     * @return resource
     */
    public function readStream(string $path);

    public function exists(string $path): bool;

    public function delete(string $path): void;
}
