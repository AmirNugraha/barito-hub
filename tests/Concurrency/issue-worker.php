<?php

/*
| Pekerja tes konkurensi penomoran (tests/Concurrency). Dijalankan sebagai
| proses PHP terpisah agar tiap pekerja punya koneksi MySQL sendiri, persis
| seperti dua operator yang menekan tombol bersamaan.
|
| Argumen: JSON {start_at, count, hold_ms, operator_id, input}
| - start_at: detik Unix (float); semua pekerja menunggu sampai waktu ini.
| - hold_ms : bila > 0, transaksi ditahan sekian milidetik setelah nomor
|             diambil, sehingga kunci baris counter belum dilepas.
| Keluaran: JSON {sequences, numbers, started, finished, late}.
*/

use App\Modules\Persuratan\Actions\IssueLetterNumber;
use App\Modules\Persuratan\Data\IssueNumberData;
use App\Shared\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

/** @var array{start_at: float, count: int, hold_ms: int, operator_id: int, input: array<string, mixed>} $job */
$job = json_decode($argv[1], true, flags: JSON_THROW_ON_ERROR);

$operator = User::query()->findOrFail($job['operator_id']);
$issue = $app->make(IssueLetterNumber::class);
$data = IssueNumberData::fromInput($job['input']);

// Sambungan dibuka sebelum barrier agar waktu koneksi tidak ikut terukur.
DB::connection()->getPdo();

$late = microtime(true) > $job['start_at'];

while (microtime(true) < $job['start_at']) {
    usleep(500);
}

$started = microtime(true);
$sequences = [];
$numbers = [];

try {
    for ($i = 0; $i < $job['count']; $i++) {
        $run = function () use ($issue, $operator, $data, $job, &$sequences, &$numbers): void {
            $letter = $issue($operator, $data);
            $sequences[] = $letter->sequence;
            $numbers[] = $letter->full_number;

            if ($job['hold_ms'] > 0) {
                usleep($job['hold_ms'] * 1000);
            }
        };

        // Dengan hold_ms, transaksi luar menahan kunci baris counter sampai commit.
        $job['hold_ms'] > 0 ? DB::transaction($run) : $run();
    }
} catch (Throwable $exception) {
    // Kode keluar bukan nol agar tes gagal dengan pesan yang jelas (misalnya nomor ganda).
    fwrite(STDERR, get_class($exception).': '.$exception->getMessage().PHP_EOL);
    exit(1);
}

echo json_encode([
    'sequences' => $sequences,
    'numbers' => $numbers,
    'started' => $started,
    'finished' => microtime(true),
    'late' => $late,
], JSON_THROW_ON_ERROR);
