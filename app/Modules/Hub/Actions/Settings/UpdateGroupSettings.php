<?php

namespace App\Modules\Hub\Actions\Settings;

use App\Modules\Hub\Enums\NetworkScope;
use App\Modules\Hub\Settings\AccessDefaultSettings;
use App\Modules\Hub\Settings\DataSettings;
use App\Modules\Hub\Settings\IdentitySettings;
use App\Modules\Hub\Settings\LoginSettings;
use App\Shared\Actions\Files\DeleteStoredFile;
use App\Shared\Enums\FileCategory;
use App\Shared\Models\StoredFile;
use App\Shared\Models\User;
use BackedEnum;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Menyimpan kelompok Pengaturan sederhana (Akses bawaan, Login, Data,
 * Identitas). Validasi tetap di sisi server walau form panel sudah memeriksa.
 */
final class UpdateGroupSettings
{
    public const GROUPS = [
        'access_defaults' => AccessDefaultSettings::class,
        'login' => LoginSettings::class,
        'data' => DataSettings::class,
        'identity' => IdentitySettings::class,
    ];

    public function __construct(
        private readonly SettingsChange $change,
        private readonly DeleteStoredFile $deleteFile,
    ) {}

    /**
     * @param  key-of<self::GROUPS>  $group
     * @param  array<string, mixed>  $input
     * @return list<string>
     */
    public function __invoke(User $actor, string $group, array $input): array
    {
        $rules = self::rules()[$group];
        $input = array_map(fn (mixed $value): mixed => $value instanceof BackedEnum ? $value->value : $value, $input);
        $values = Validator::make($input, $rules)->validate();

        if ($group === 'access_defaults') {
            $values['requires_login'] = (bool) $values['requires_login'];
        }

        if ($group === 'login') {
            $values['google_enabled'] = (bool) $values['google_enabled'];
            $values['session_lifetime'] = (int) $values['session_lifetime'];
        }

        if ($group === 'data') {
            $values = array_map(intval(...), $values);
        }

        if ($group === 'identity') {
            $values = array_map(fn (mixed $value): ?string => is_string($value) && trim($value) !== '' ? trim($value) : null, $values);
            $values['institution_name'] ??= 'BPDAS Barito';
            $previousLogo = app(IdentitySettings::class)->logo_file_id;
        }

        $changed = $this->change->apply($actor, app(self::GROUPS[$group]), $values);

        // Logo lama dihapus dari disk setelah diganti atau dikosongkan.
        if (isset($previousLogo) && array_key_exists('logo_file_id', $values) && $values['logo_file_id'] !== $previousLogo) {
            $old = StoredFile::query()->find($previousLogo);

            if ($old !== null) {
                ($this->deleteFile)($old, $actor);
            }
        }

        return $changed;
    }

    /**
     * @return array<key-of<self::GROUPS>, array<string, list<mixed>>>
     */
    public static function rules(): array
    {
        return [
            'access_defaults' => [
                'requires_login' => ['required', 'boolean'],
                'network_scope' => ['required', 'in:'.implode(',', array_column(NetworkScope::cases(), 'value'))],
            ],
            'login' => [
                'google_enabled' => ['required', 'boolean'],
                'session_lifetime' => ['required', 'integer', 'min:15', 'max:720'],
            ],
            'data' => [
                // Minimal 3 bulan: dashboard statistik membaca log mentah sampai 90 hari ke belakang.
                'click_log_retention_months' => ['required', 'integer', 'min:3', 'max:60'],
                'login_log_retention_months' => ['required', 'integer', 'min:3', 'max:60'],
                'event_retention_months' => ['required', 'integer', 'min:3', 'max:60'],
            ],
            'identity' => [
                'institution_name' => ['required', 'string', 'max:150'],
                'footer_text' => ['nullable', 'string', 'max:300'],
                'privacy_url' => ['nullable', 'url:https', 'max:2048'],
                'support_contact' => ['nullable', 'string', 'max:300'],
                'privacy_updated_at' => ['nullable', 'date_format:Y-m-d'],
                'logo_file_id' => ['nullable', 'uuid', Rule::exists('stored_files', 'id')
                    ->where('category', FileCategory::IdentityLogo->value)
                    ->whereNull('deleted_at')],
            ],
        ];
    }
}
