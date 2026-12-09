<?php

namespace App\Shared\Actions\Files;

use App\Shared\Contracts\EventRecorder;
use App\Shared\Contracts\FileStorage;
use App\Shared\Enums\EventOutcome;
use App\Shared\Enums\FileCategory;
use App\Shared\Files\SvgSanitizer;
use App\Shared\Files\UploadInspector;
use App\Shared\Models\StoredFile;
use App\Shared\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/**
 * Menyimpan satu berkas unggahan ke disk privat: memeriksa aturan kategori,
 * membersihkan SVG, memberi nama UUID, dan mencatat SHA-256. Nama asli hanya
 * disimpan sebagai metadata, tidak pernah dipakai sebagai path.
 */
final class StoreUploadedFile
{
    public function __construct(
        private readonly UploadInspector $inspector,
        private readonly SvgSanitizer $svg,
        private readonly FileStorage $storage,
        private readonly EventRecorder $events,
    ) {}

    /**
     * @throws ValidationException
     */
    public function __invoke(UploadedFile $upload, FileCategory $category, ?User $owner, string $field = 'file'): StoredFile
    {
        $originalName = $this->safeName($upload->getClientOriginalName());
        $checked = $this->inspector->inspect((string) $upload->getRealPath(), $originalName, $category, $field);
        $contents = (string) file_get_contents((string) $upload->getRealPath());

        if ($checked['extension'] === 'svg') {
            try {
                $contents = $this->svg->sanitize($contents);
            } catch (InvalidArgumentException) {
                throw ValidationException::withMessages([$field => __('files.svg_invalid')]);
            }
        }

        $id = (string) Str::uuid7();
        $path = $category->value.'/'.now()->format('Y/m').'/'.$id.'.'.$checked['extension'];

        $this->storage->put($path, $contents);

        $file = new StoredFile;
        $file->forceFill([
            'id' => $id,
            'category' => $category,
            'classification' => $category->classification(),
            'disk' => $this->storage->disk(),
            'path' => $path,
            'original_name' => $originalName,
            'mime' => $checked['mime'],
            'extension' => $checked['extension'],
            'size' => strlen($contents),
            'sha256' => hash('sha256', $contents),
            'owner_id' => $owner?->getKey(),
        ])->save();

        $this->events->record('file.uploaded', 'shared', EventOutcome::Success, $file, $owner, [
            'category' => $category->value,
            'mime' => $checked['mime'],
            'size' => $file->size,
        ]);

        return $file;
    }

    private function safeName(string $name): string
    {
        $name = basename(str_replace('\\', '/', $name));
        $name = preg_replace('/[^\pL\pN._ -]+/u', '_', $name) ?? 'berkas';

        return Str::limit(trim($name) === '' ? 'berkas' : $name, 200, '');
    }
}
