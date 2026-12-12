<?php

/*
| Pekerja tes konkurensi peminjaman BMN (tests/Concurrency). Tiap pekerja
| adalah proses PHP dengan koneksi MySQL sendiri yang mencoba meminjam barang
| yang sama pada saat bersamaan.
|
| Argumen: JSON {start_at, operator_id, item_id, borrower_id}
| Keluaran: JSON {ok, loan_id, error, late}. Penolakan validasi (barang sudah
| dipinjam) adalah hasil yang sah: kode keluar 0. Galat lain: kode keluar 1.
*/

use App\Modules\Bmn\Actions\BorrowItem;
use App\Modules\Bmn\Data\LoanData;
use App\Modules\Bmn\Models\Item;
use App\Shared\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

/** @var array{start_at: float, operator_id: int, item_id: int, borrower_id: int} $job */
$job = json_decode($argv[1], true, flags: JSON_THROW_ON_ERROR);

$operator = User::query()->findOrFail($job['operator_id']);
$item = Item::query()->findOrFail($job['item_id']);
$borrow = $app->make(BorrowItem::class);
$data = LoanData::fromInput([
    'borrower_id' => $job['borrower_id'],
    'purpose' => 'Uji konkurensi',
    'due_at' => now()->addDay()->toDateString(),
]);

DB::connection()->getPdo();
$late = microtime(true) > $job['start_at'];

while (microtime(true) < $job['start_at']) {
    usleep(500);
}

try {
    $loan = $borrow($operator, $item, $data);
    $result = ['ok' => true, 'loan_id' => $loan->id, 'error' => null];
} catch (ValidationException $exception) {
    $result = ['ok' => false, 'loan_id' => null, 'error' => $exception->getMessage()];
} catch (Throwable $exception) {
    fwrite(STDERR, get_class($exception).': '.$exception->getMessage().PHP_EOL);
    exit(1);
}

echo json_encode($result + ['late' => $late], JSON_THROW_ON_ERROR);
