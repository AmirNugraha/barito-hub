<?php

namespace App\Shared\Files;

use Generator;
use OpenSpout\Reader\CSV\Options as CsvOptions;
use OpenSpout\Reader\CSV\Reader as CsvReader;
use OpenSpout\Reader\XLSX\Options as XlsxOptions;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use RuntimeException;

/**
 * Membaca baris CSV atau XLSX (lembar pertama) lewat OpenSpout, untuk impor.
 * Nomor baris mengikuti berkas (baris kosong ikut dihitung lalu dilewati),
 * agar pesan galat per baris cocok dengan yang dilihat pengguna.
 */
final class SpreadsheetReader
{
    /**
     * @return Generator<int, list<string>> nomor baris => isi sel sebagai teks
     *
     * @throws RuntimeException berkas tidak bisa dibaca
     */
    public function rows(string $path, string $extension): Generator
    {
        $reader = match (strtolower($extension)) {
            'xlsx' => $this->xlsx(),
            'csv', 'txt' => $this->csv($path),
            default => throw new RuntimeException('Jenis berkas tidak didukung.'),
        };

        try {
            $reader->open($path);
        } catch (\Throwable $exception) {
            throw new RuntimeException('Berkas tidak bisa dibuka.', 0, $exception);
        }

        try {
            foreach ($reader->getSheetIterator() as $sheet) {
                $line = 0;

                foreach ($sheet->getRowIterator() as $row) {
                    $line++;
                    $cells = array_map(fn (mixed $value): string => $this->text($value), $row->toArray());

                    if (implode('', $cells) === '') {
                        continue;
                    }

                    yield $line => $cells;
                }

                break;
            }
        } finally {
            $reader->close();
        }
    }

    private function xlsx(): XlsxReader
    {
        $options = new XlsxOptions;
        $options->SHOULD_PRESERVE_EMPTY_ROWS = true;

        return new XlsxReader($options);
    }

    /**
     * CSV dari Excel berbahasa Indonesia sering memakai titik koma.
     */
    private function csv(string $path): CsvReader
    {
        $handle = fopen($path, 'r');
        $first = $handle === false ? '' : (string) fgets($handle);

        if ($handle !== false) {
            fclose($handle);
        }

        $options = new CsvOptions;
        $options->SHOULD_PRESERVE_EMPTY_ROWS = true;
        $options->FIELD_DELIMITER = substr_count($first, ';') > substr_count($first, ',') ? ';' : ',';

        return new CsvReader($options);
    }

    private function text(mixed $value): string
    {
        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        if (is_float($value) && floor($value) === $value) {
            return (string) (int) $value;
        }

        return is_scalar($value) ? trim((string) $value) : '';
    }
}
