<?php

namespace App\Modules\Hub\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class TwoFactorChallengeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            // 6 digit TOTP, atau kode pemulihan (21 karakter).
            'code' => ['required', 'string', 'min:6', 'max:30'],
        ];
    }
}
