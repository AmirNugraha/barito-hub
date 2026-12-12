<?php

namespace App\Modules\Persuratan\Policies;

use App\Modules\Persuratan\Models\TemplateCategory;
use App\Shared\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Data rujukan Persuratan (kategori template, klasifikasi arsip, format
 * nomor, jenis naskah): dikelola Operator Persuratan. Rujukan yang dipakai
 * register tidak dihapus, hanya dinonaktifkan; kategori template boleh
 * dihapus selama belum berisi template.
 */
final class ReferenceDataPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isLetterOperator();
    }

    public function view(User $user, Model $model): bool
    {
        return $user->isLetterOperator();
    }

    public function create(User $user): bool
    {
        return $user->isLetterOperator();
    }

    public function update(User $user, Model $model): bool
    {
        return $user->isLetterOperator();
    }

    public function delete(User $user, Model $model): bool
    {
        return $user->isLetterOperator()
            && $model instanceof TemplateCategory
            && ! $model->templates()->withTrashed()->exists();
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
