<?php

namespace App\Modules\Hub\Actions\Users;

/**
 * Hasil impor CSV pegawai: jumlah dibuat, diperbarui, dan baris yang gagal.
 */
final readonly class ImportReport
{
    /**
     * @param  list<array{line: int, email: string, errors: list<string>}>  $failures
     */
    public function __construct(
        public int $created,
        public int $updated,
        public array $failures,
    ) {}

    public function failed(): int
    {
        return count($this->failures);
    }

    /**
     * CSV berisi baris yang gagal, untuk diperbaiki lalu diunggah ulang.
     */
    public function failuresCsv(): string
    {
        $handle = fopen('php://temp', 'r+');

        if ($handle === false) {
            return '';
        }

        fputcsv($handle, ['baris', 'email', 'kesalahan'], escape: '');

        foreach ($this->failures as $failure) {
            fputcsv($handle, [$failure['line'], $failure['email'], implode('; ', $failure['errors'])], escape: '');
        }

        rewind($handle);
        $csv = (string) stream_get_contents($handle);
        fclose($handle);

        return $csv;
    }
}
