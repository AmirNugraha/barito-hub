<?php

namespace App\Shared\Console;

use App\Shared\Actions\Files\PruneOrphanFiles;
use App\Shared\Contracts\StoredFileReferences;
use Illuminate\Console\Command;
use Illuminate\Contracts\Container\Container;

/**
 * Membersihkan berkas unggahan yang tidak pernah dipakai (yatim) setelah masa
 * tenggang 24 jam. Jejak metadatanya tetap ada (soft delete) untuk audit.
 */
final class PruneFilesCommand extends Command
{
    protected $signature = 'hub:prune-files';

    protected $description = 'Menghapus berkas unggahan yatim yang lebih tua dari 24 jam';

    public function handle(Container $app, PruneOrphanFiles $prune): int
    {
        /** @var iterable<StoredFileReferences> $references */
        $references = $app->tagged('files.references');

        $this->info(__('files.pruned', ['count' => $prune($references)]));

        return self::SUCCESS;
    }
}
