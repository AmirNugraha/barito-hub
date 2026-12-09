<?php

namespace App\Modules\Hub\Actions\Users;

use App\Shared\Contracts\EventRecorder;
use App\Shared\Enums\EventOutcome;
use App\Shared\Enums\FileCategory;
use App\Shared\Files\UploadInspector;
use App\Shared\Models\Unit;
use App\Shared\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Impor pegawai dari CSV berkolom nama, nip, email, kode_unit. Setiap baris
 * divalidasi sendiri: baris yang gagal dilaporkan, baris lain tetap diproses.
 * Pegawai baru mendapat peran pegawai; pegawai lama (email sama) diperbarui
 * nama, NIP, dan unitnya tanpa mengubah peran.
 */
final class ImportEmployees
{
    public const COLUMNS = ['nama', 'nip', 'email', 'kode_unit'];

    public const MAX_ROWS = 2000;

    public function __construct(
        private readonly EventRecorder $events,
        private readonly UploadInspector $inspector,
    ) {}

    public function __invoke(User $actor, string $path): ImportReport
    {
        Gate::forUser($actor)->authorize('create', User::class);

        // Aturan unggah kategori impor pegawai: .csv, MIME teks dari isi berkas, maks 1 MB.
        $this->inspector->inspect($path, basename($path), FileCategory::EmployeeImport);

        $rows = $this->read($path);
        $units = Unit::query()->pluck('id', 'code')->mapWithKeys(fn (int $id, string $code): array => [mb_strtoupper($code) => $id])->all();
        $seenEmails = [];
        $seenNips = [];
        $created = 0;
        $updated = 0;
        $failures = [];

        foreach ($rows as $line => $row) {
            $email = mb_strtolower(trim($row['email'] ?? ''));
            $nip = preg_replace('/\s+/', '', trim($row['nip'] ?? '')) ?? '';
            $unitCode = mb_strtoupper(trim($row['kode_unit'] ?? ''));
            $data = ['nama' => trim($row['nama'] ?? ''), 'nip' => $nip, 'email' => $email, 'kode_unit' => $unitCode];

            $validator = Validator::make($data, [
                'nama' => ['required', 'string', 'max:255'],
                'email' => ['required', 'email', 'max:255'],
                'nip' => ['nullable', 'regex:/^\d{18}$/'],
                'kode_unit' => ['nullable', 'in:'.implode(',', array_keys($units))],
            ], [
                'kode_unit.in' => __('hub.users.import.unknown_unit', ['code' => $unitCode]),
                'nip.regex' => __('hub.users.import.invalid_nip'),
            ], [
                'nama' => 'nama',
                'email' => 'email',
                'nip' => 'NIP',
                'kode_unit' => 'kode unit',
            ]);

            $errors = $validator->errors()->all();

            if ($email !== '' && isset($seenEmails[$email])) {
                $errors[] = __('hub.users.import.duplicate_email', ['line' => $seenEmails[$email]]);
            }

            if ($nip !== '' && isset($seenNips[$nip])) {
                $errors[] = __('hub.users.import.duplicate_nip', ['line' => $seenNips[$nip]]);
            }

            $existing = $email !== '' ? User::query()->where('email', $email)->first() : null;

            if ($nip !== '' && User::query()->where('nip', $nip)->when($existing, fn ($q) => $q->whereKeyNot($existing?->id))->exists()) {
                $errors[] = __('hub.users.import.nip_taken');
            }

            if ($email !== '') {
                $seenEmails[$email] ??= $line;
            }

            if ($nip !== '') {
                $seenNips[$nip] ??= $line;
            }

            if ($errors !== []) {
                $failures[] = ['line' => $line, 'email' => $email, 'errors' => array_values($errors)];

                continue;
            }

            $attributes = [
                'name' => $data['nama'],
                'nip' => $nip === '' ? null : $nip,
                'unit_id' => $unitCode === '' ? null : $units[$unitCode],
            ];

            DB::transaction(function () use ($existing, $attributes, $email, &$created, &$updated): void {
                if ($existing !== null) {
                    $existing->fill($attributes)->save();
                    $updated++;

                    return;
                }

                $user = User::query()->create([...$attributes, 'email' => $email, 'is_active' => true]);
                $user->assignRole('pegawai');
                $created++;
            });
        }

        $report = new ImportReport($created, $updated, $failures);

        $this->events->record('user.imported', 'hub', $report->failed() === 0 ? EventOutcome::Success : EventOutcome::Failed, null, $actor, [
            'created' => $created,
            'updated' => $updated,
            'failed' => $report->failed(),
        ]);

        return $report;
    }

    /**
     * @return array<int, array<string, string>> nomor baris berkas => isi baris
     */
    private function read(string $path): array
    {
        $content = @file_get_contents($path);

        if ($content === false) {
            throw ValidationException::withMessages(['file' => __('hub.users.import.unreadable')]);
        }

        // Buang BOM UTF-8 yang biasa ditambahkan Excel.
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content) ?? $content;
        $lines = preg_split('/\r\n|\n|\r/', $content) ?: [];
        $firstLine = $lines[0] ?? '';
        $delimiter = substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';

        $header = array_map(
            fn (?string $value): string => mb_strtolower(str_replace(' ', '_', trim((string) $value))),
            str_getcsv($firstLine, $delimiter, '"', ''),
        );

        if (array_diff(self::COLUMNS, $header) !== []) {
            throw ValidationException::withMessages(['file' => __('hub.users.import.bad_header', ['columns' => implode(', ', self::COLUMNS)])]);
        }

        $rows = [];

        foreach (array_slice($lines, 1, null, true) as $index => $line) {
            if (trim($line) === '') {
                continue;
            }

            $values = str_getcsv($line, $delimiter, '"', '');
            $row = [];

            foreach ($header as $position => $column) {
                $row[$column] = (string) ($values[$position] ?? '');
            }

            $rows[$index + 1] = $row;
        }

        if (count($rows) > self::MAX_ROWS) {
            throw ValidationException::withMessages(['file' => __('hub.users.import.too_many', ['max' => self::MAX_ROWS])]);
        }

        return $rows;
    }
}
