<?php

namespace App\Shared\Console;

use App\Shared\Actions\Retention\PruneExpiredRecords;
use App\Shared\Contracts\RetentionTarget;
use Illuminate\Console\Command;
use Illuminate\Contracts\Container\Container;

/**
 * Membersihkan log mentah yang lebih tua dari masa simpan di Pengaturan > Data.
 * Rekap harian tetap disimpan permanen.
 */
final class PruneLogsCommand extends Command
{
    protected $signature = 'hub:prune-logs';

    protected $description = 'Merekap lalu menghapus log mentah yang melewati masa simpan';

    public function handle(Container $app, PruneExpiredRecords $prune): int
    {
        $rows = [];
        $complete = true;

        /** @var RetentionTarget $target */
        foreach ($app->tagged('retention.targets') as $target) {
            $result = $prune($target);
            $complete = $complete && $result['complete'];
            $rows[] = [$result['table'], $result['before'], $result['deleted'], $result['complete'] ? __('retention.ok') : __('retention.incomplete')];
        }

        $this->table([__('retention.table'), __('retention.before'), __('retention.deleted'), __('retention.status')], $rows);

        return $complete ? self::SUCCESS : self::FAILURE;
    }
}
