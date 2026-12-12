<?php

namespace App\Modules\Bmn\Actions;

use App\Modules\Bmn\Data\ItemData;
use App\Modules\Bmn\Enums\ItemCondition;
use App\Modules\Bmn\Models\Category;
use App\Modules\Bmn\Models\Item;
use App\Modules\Bmn\Models\Location;
use App\Shared\Contracts\EventRecorder;
use App\Shared\Enums\EventOutcome;
use App\Shared\Files\SpreadsheetReader;
use App\Shared\Models\Unit;
use App\Shared\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * Impor data awal barang dari CSV atau XLSX (S7). Setiap baris diperiksa
 * dengan aturan yang sama dengan formulir (ItemData). Semua atau tidak sama
 * sekali: bila satu baris salah, tidak ada yang disimpan dan semua galat
 * dilaporkan per nomor baris, sehingga unggah ulang tidak membuat barang ganda.
 */
final class ImportItems
{
    public const MAX_ROWS = 1000;

    public const REQUIRED = ['nama', 'kategori', 'gedung', 'ruang', 'kode_unit'];

    private const COLUMNS = [
        'nama' => 'name',
        'kondisi' => 'condition',
        'kode_barang' => 'asset_code',
        'nup' => 'nup',
        'merek' => 'brand',
        'model' => 'model',
        'nomor_seri' => 'serial_number',
        'tahun_perolehan' => 'acquisition_year',
        'catatan' => 'notes',
    ];

    public function __construct(
        private readonly SpreadsheetReader $reader,
        private readonly RegisterItem $register,
        private readonly EventRecorder $events,
    ) {}

    /**
     * @return array{imported: int, errors: list<string>}
     *
     * @throws ValidationException berkas tidak sah (jenis atau ukuran)
     */
    public function __invoke(User $operator, UploadedFile $file): array
    {
        Gate::forUser($operator)->authorize('import', Item::class);

        Validator::make(['file' => $file], ['file' => ['required', 'file', 'max:2048', 'mimes:csv,txt,xlsx']], [], __('bmn.attributes'))->validate();

        try {
            $rows = iterator_to_array($this->reader->rows((string) $file->getRealPath(), $file->getClientOriginalExtension()));
        } catch (RuntimeException) {
            return $this->failed([__('bmn.import.unreadable')]);
        }

        // array_shift() akan mengindeks ulang kunci (nomor baris), jadi header diambil manual.
        $first = array_key_first($rows);
        $header = array_map(fn (string $name): string => str_replace([' ', '-'], '_', mb_strtolower($name)), $first === null ? [] : $rows[$first]);
        unset($rows[$first]);
        $missing = array_diff(self::REQUIRED, $header);

        if ($missing !== []) {
            return $this->failed([__('bmn.import.header', ['columns' => implode(', ', $missing)])]);
        }

        if ($rows === []) {
            return $this->failed([__('bmn.import.empty')]);
        }

        if (count($rows) > self::MAX_ROWS) {
            return $this->failed([__('bmn.import.too_many', ['max' => self::MAX_ROWS])]);
        }

        [$items, $errors] = $this->validateRows($header, $rows);

        if ($errors !== []) {
            return $this->failed($errors);
        }

        // Pemeriksaan terakhir (kode barang dan NUP yang sudah terdaftar) ada
        // di RegisterItem; galatnya membatalkan seluruh transaksi.
        $line = 0;

        try {
            DB::transaction(function () use ($operator, $items, &$line): void {
                foreach ($items as $current => $data) {
                    $line = $current;
                    ($this->register)($operator, $data);
                }
            });
        } catch (ValidationException $exception) {
            return $this->failed([__('bmn.import.row', ['line' => $line, 'message' => $exception->validator->errors()->first()])]);
        }

        $this->events->record('bmn.item.imported', 'bmn', EventOutcome::Success, null, $operator, ['rows' => count($items)]);

        return ['imported' => count($items), 'errors' => []];
    }

    /**
     * @param  list<string>  $header
     * @param  array<int, list<string>>  $rows
     * @return array{0: array<int, ItemData>, 1: list<string>}
     */
    private function validateRows(array $header, array $rows): array
    {
        $categories = Category::query()->where('is_active', true)->pluck('id', 'name')
            ->mapWithKeys(fn (int $id, string $name): array => [mb_strtolower($name) => $id]);
        $locations = Location::query()->where('is_active', true)->get(['id', 'building', 'room'])
            ->mapWithKeys(fn (Location $location): array => [mb_strtolower($location->building.'|'.$location->room) => $location->id]);
        $units = Unit::query()->where('is_active', true)->pluck('id', 'code')
            ->mapWithKeys(fn (int $id, string $code): array => [mb_strtoupper($code) => $id]);

        $items = [];
        $errors = [];
        $assets = [];

        foreach ($rows as $line => $cells) {
            $row = [];

            foreach ($header as $index => $column) {
                $row[$column] = $cells[$index] ?? '';
            }

            $input = [];
            $problems = [];

            foreach (self::COLUMNS as $column => $field) {
                $input[$field] = $row[$column] ?? '';
            }

            $input['category_id'] = $categories[mb_strtolower($row['kategori'])] ?? null;
            $input['location_id'] = $locations[mb_strtolower($row['gedung'].'|'.$row['ruang'])] ?? null;
            $input['unit_id'] = $units[mb_strtoupper($row['kode_unit'])] ?? null;
            $input['condition'] = $input['condition'] === '' ? ItemCondition::Good->value : str_replace(' ', '_', mb_strtolower($input['condition']));

            if ($input['category_id'] === null) {
                $problems[] = __('bmn.import.unknown_category', ['value' => $row['kategori']]);
            }

            if ($input['location_id'] === null) {
                $problems[] = __('bmn.import.unknown_location', ['value' => $row['gedung'].' / '.$row['ruang']]);
            }

            if ($input['unit_id'] === null) {
                $problems[] = __('bmn.import.unknown_unit', ['value' => $row['kode_unit']]);
            }

            if (ItemCondition::tryFrom($input['condition']) === null) {
                $problems[] = __('bmn.import.unknown_condition', ['value' => $row['kondisi'] ?? '']);
            }

            if ($input['asset_code'] !== '') {
                $key = $input['asset_code'].'|'.$input['nup'];

                if (isset($assets[$key])) {
                    $problems[] = __('bmn.import.duplicate_in_file', ['line' => $assets[$key]]);
                }

                $assets[$key] ??= $line;
            }

            if ($problems === []) {
                try {
                    $items[$line] = ItemData::fromInput($input);
                } catch (ValidationException $exception) {
                    $problems = $exception->validator->errors()->all();
                }
            }

            foreach ($problems as $problem) {
                $errors[] = __('bmn.import.row', ['line' => $line, 'message' => $problem]);
            }
        }

        return [$items, $errors];
    }

    /**
     * @param  list<string>  $errors
     * @return array{imported: int, errors: list<string>}
     */
    private function failed(array $errors): array
    {
        return ['imported' => 0, 'errors' => $errors];
    }
}
