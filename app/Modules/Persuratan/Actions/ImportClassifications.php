<?php

namespace App\Modules\Persuratan\Actions;

use App\Modules\Persuratan\Models\Classification;
use Illuminate\Support\Facades\DB;
use SplFileObject;

/**
 * Mengimpor kode klasifikasi arsip dari CSV (kolom kode,nama[,aktif]; pemisah
 * koma atau titik koma). Induk dan tingkat diturunkan dari segmen kode:
 * KEU -> KEU.01 -> KEU.01.03. Upsert per kode, sehingga aman dijalankan ulang.
 * Baris yang tidak sah dilewati dan dilaporkan.
 */
final class ImportClassifications
{
    public const CODE_PATTERN = '/^[A-Z0-9]{1,10}(\.[A-Z0-9]{1,10}){0,5}$/';

    /**
     * @return array{imported: int, errors: list<string>}
     */
    public function __invoke(string $path): array
    {
        $rows = $this->read($path);

        if ($rows === null) {
            return ['imported' => 0, 'errors' => [__('persuratan.import.header')]];
        }

        $errors = [];
        $valid = [];

        foreach ($rows as [$line, $code, $name, $active]) {
            if (preg_match(self::CODE_PATTERN, $code) !== 1) {
                $errors[] = __('persuratan.import.invalid_code', ['line' => $line, 'code' => $code]);
            } elseif ($name === '') {
                $errors[] = __('persuratan.import.missing_name', ['line' => $line]);
            } else {
                $valid[$code] = ['line' => $line, 'name' => $name, 'active' => $active, 'level' => substr_count($code, '.') + 1];
            }
        }

        // Induk diproses lebih dulu.
        uasort($valid, fn (array $a, array $b): int => $a['level'] <=> $b['level']);
        $imported = 0;

        DB::transaction(function () use ($valid, &$errors, &$imported): void {
            foreach ($valid as $code => $row) {
                $parentId = null;

                if ($row['level'] > 1) {
                    $parentCode = substr((string) $code, 0, (int) strrpos((string) $code, '.'));
                    $parentId = Classification::query()->where('code', $parentCode)->value('id');

                    if ($parentId === null) {
                        $errors[] = __('persuratan.import.missing_parent', ['line' => $row['line'], 'parent' => $parentCode]);

                        continue;
                    }
                }

                Classification::query()->updateOrCreate(['code' => (string) $code], [
                    'name' => $row['name'],
                    'parent_id' => $parentId,
                    'level' => $row['level'],
                    'is_active' => $row['active'],
                ]);
                $imported++;
            }
        });

        return ['imported' => $imported, 'errors' => $errors];
    }

    /**
     * @return list<array{int, string, string, bool}>|null baris [nomor baris, kode, nama, aktif]; null bila header salah
     */
    private function read(string $path): ?array
    {
        $file = new SplFileObject($path);
        $header = (string) $file->fgets();
        $header = trim(preg_replace('/^\xEF\xBB\xBF/', '', $header) ?? '');
        $delimiter = str_contains($header, ';') && ! str_contains($header, ',') ? ';' : ',';
        $columns = array_map(fn (string $column): string => strtolower(trim($column)), explode($delimiter, $header));

        if (! in_array($columns, [['kode', 'nama'], ['kode', 'nama', 'aktif']], true)) {
            return null;
        }

        $file->setFlags(SplFileObject::READ_CSV | SplFileObject::SKIP_EMPTY | SplFileObject::READ_AHEAD | SplFileObject::DROP_NEW_LINE);
        $file->setCsvControl($delimiter, '"', '');
        $rows = [];
        $line = 1;

        while (! $file->eof()) {
            $record = $file->fgetcsv();
            $line++;

            if (! is_array($record) || $record === [null]) {
                continue;
            }

            $active = strtolower(trim((string) ($record[2] ?? '1')));
            $rows[] = [
                $line,
                strtoupper(trim((string) ($record[0] ?? ''))),
                trim((string) ($record[1] ?? '')),
                ! in_array($active, ['0', 'tidak', 'nonaktif', 'false'], true),
            ];
        }

        return $rows;
    }
}
