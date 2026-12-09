<?php

namespace App\Modules\Hub\Filament\Pages;

use App\Modules\Hub\Actions\Settings\AddTemporaryOfficeIp;
use App\Modules\Hub\Actions\Settings\RefreshOfficeIp;
use App\Modules\Hub\Actions\Settings\RemoveTemporaryOfficeIp;
use App\Modules\Hub\Actions\Settings\UpdateGroupSettings;
use App\Modules\Hub\Actions\Settings\UpdateOfficeNetwork;
use App\Modules\Hub\Enums\NetworkScope;
use App\Modules\Hub\Settings\AccessDefaultSettings;
use App\Modules\Hub\Settings\DataSettings;
use App\Modules\Hub\Settings\IdentitySettings;
use App\Modules\Hub\Settings\LoginSettings;
use App\Modules\Hub\Settings\OfficeNetworkSettings;
use App\Shared\Actions\Files\StoreUploadedFile;
use App\Shared\Enums\FileCategory;
use App\Shared\Models\StoredFile;
use App\Shared\Models\User;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use UnitEnum;

/**
 * Menu Pengaturan (khusus administrator). Setiap kelompok disimpan lewat
 * Action-nya sendiri; Action yang mencatat settings.changed dan log audit.
 *
 * @property-read Schema $form
 */
class Settings extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static ?int $navigationSort = 90;

    protected static ?string $slug = 'pengaturan';

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        return Gate::allows('manageSettings');
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('hub.navigation.system');
    }

    public static function getNavigationLabel(): string
    {
        return __('settings.nav');
    }

    public function getTitle(): string
    {
        return __('settings.title');
    }

    public function mount(): void
    {
        $this->fillForm();
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('settings')
                    ->persistTabInQueryString()
                    ->tabs([
                        $this->officeNetworkTab(),
                        $this->accessDefaultsTab(),
                        $this->loginTab(),
                        $this->dataTab(),
                        $this->identityTab(),
                    ]),
            ])
            ->statePath('data');
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([
                    Actions::make([
                        Action::make('save')
                            ->label(__('settings.save'))
                            ->submit('save')
                            ->keyBindings(['mod+s']),
                    ])->key('form-actions'),
                ]),
        ]);
    }

    public function save(UpdateOfficeNetwork $updateOfficeNetwork, UpdateGroupSettings $updateGroup): void
    {
        $actor = $this->actor();
        $data = $this->form->getState();
        $changed = [];

        try {
            DB::transaction(function () use ($actor, $data, $updateOfficeNetwork, $updateGroup, &$changed): void {
                $networks = is_array($data['manual_networks'] ?? null) ? array_values($data['manual_networks']) : [];
                $host = is_string($data['ddns_host'] ?? null) ? $data['ddns_host'] : null;
                $changed = $updateOfficeNetwork($actor, $host, $networks);

                foreach (array_keys(UpdateGroupSettings::GROUPS) as $group) {
                    $input = array_intersect_key($data, UpdateGroupSettings::rules()[$group]);
                    $changed = [...$changed, ...$updateGroup($actor, $group, $input)];
                }
            });
        } catch (ValidationException $exception) {
            // Galat dari Action memakai nama kolom; form memakai prefiks data.
            throw ValidationException::withMessages(collect($exception->errors())
                ->mapWithKeys(fn (array $messages, string $key): array => ['data.'.$key => $messages])
                ->all());
        }

        $this->fillForm();

        Notification::make()
            ->success()
            ->title($changed === [] ? __('settings.no_changes') : __('settings.saved'))
            ->send();
    }

    /**
     * @return array<Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('refreshDdns')
                ->label(__('settings.office_network.refresh'))
                ->icon(Heroicon::OutlinedArrowPath)
                ->color('gray')
                ->action(function (RefreshOfficeIp $refresh, OfficeNetworkSettings $settings): void {
                    abort_unless(static::canAccess(), 403);

                    if ($settings->ddns_host === null) {
                        Notification::make()->warning()->title(__('settings.office_network.refresh_no_host'))->send();

                        return;
                    }

                    $before = $settings->ddns_resolved_at;
                    $ip = $refresh();
                    $settings->refresh();

                    if ($settings->ddns_resolved_at === $before) {
                        Notification::make()->danger()->title(__('settings.office_network.refresh_failed'))->send();
                    } else {
                        Notification::make()->success()->title(__('settings.office_network.refreshed', ['ip' => $ip]))->send();
                    }

                    $this->fillForm();
                }),

            Action::make('addCurrentIp')
                ->label(__('settings.office_network.add_current_ip'))
                ->icon(Heroicon::OutlinedPlusCircle)
                ->modalDescription(fn (): string => __('settings.office_network.add_current_ip_help', ['ip' => (string) request()->ip()]))
                ->schema([
                    Select::make('hours')
                        ->label(__('settings.office_network.duration'))
                        ->options(collect(AddTemporaryOfficeIp::ALLOWED_HOURS)
                            ->mapWithKeys(fn (int $hours): array => [$hours => __('settings.office_network.hours', ['hours' => $hours])])
                            ->all())
                        ->default(8)
                        ->required(),
                    TextInput::make('label')
                        ->label(__('settings.office_network.label'))
                        ->maxLength(100),
                ])
                ->action(function (array $data, AddTemporaryOfficeIp $add): void {
                    $ip = (string) request()->ip();
                    $hours = (int) $data['hours'];
                    $add($this->actor(), $ip, $hours, isset($data['label']) ? (string) $data['label'] : null);

                    Notification::make()->success()->title(__('settings.office_network.temporary_added', [
                        'ip' => $ip,
                        'until' => now()->addHours($hours)->translatedFormat('d M Y H:i'),
                    ]))->send();

                    $this->fillForm();
                }),

            Action::make('removeTemporaryIp')
                ->label(__('settings.office_network.remove_temporary'))
                ->icon(Heroicon::OutlinedTrash)
                ->color('danger')
                ->visible(fn (OfficeNetworkSettings $settings): bool => $settings->temporary_ips !== [])
                ->schema([
                    Select::make('ip')
                        ->label(__('settings.office_network.cidr'))
                        ->options(fn (OfficeNetworkSettings $settings): array => collect($settings->temporary_ips)
                            ->mapWithKeys(fn (array $entry): array => [$entry['ip'] => $entry['ip']])
                            ->all())
                        ->required(),
                ])
                ->action(function (array $data, RemoveTemporaryOfficeIp $remove): void {
                    $remove($this->actor(), (string) $data['ip']);

                    Notification::make()->success()->title(__('settings.office_network.temporary_removed'))->send();
                    $this->fillForm();
                }),
        ];
    }

    private function officeNetworkTab(): Tab
    {
        return Tab::make(__('settings.tabs.office_network'))
            ->id('jaringan-kantor')
            ->schema([
                Text::make(__('settings.office_network.intro')),
                TextInput::make('ddns_host')
                    ->label(__('settings.office_network.ddns_host'))
                    ->helperText(__('settings.office_network.ddns_host_help'))
                    ->maxLength(253),
                Text::make(function (): string {
                    $settings = app(OfficeNetworkSettings::class);

                    if ($settings->ddns_ip === null || $settings->ddns_resolved_at === null) {
                        return __('settings.office_network.ddns_status').': '.__('settings.office_network.ddns_never');
                    }

                    return __('settings.office_network.ddns_status').': '.__('settings.office_network.ddns_value', [
                        'ip' => $settings->ddns_ip,
                        'time' => Carbon::parse($settings->ddns_resolved_at)->timezone(config('app.timezone'))->translatedFormat('d M Y H:i'),
                    ]);
                }),
                Repeater::make('manual_networks')
                    ->label(__('settings.office_network.manual_networks'))
                    ->helperText(__('settings.office_network.manual_networks_help'))
                    ->addActionLabel(__('settings.office_network.add_network'))
                    ->schema([
                        TextInput::make('cidr')
                            ->label(__('settings.office_network.cidr'))
                            ->required()
                            ->maxLength(64)
                            ->rule(fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                                if (! UpdateOfficeNetwork::isValidNetwork((string) $value)) {
                                    $fail(__('settings.office_network.invalid_cidr', ['value' => (string) $value]));
                                }
                            }),
                        TextInput::make('label')
                            ->label(__('settings.office_network.label'))
                            ->maxLength(100),
                    ])
                    ->columns(2)
                    ->defaultItems(0),
                Section::make(__('settings.office_network.temporary'))
                    ->compact()
                    ->schema([
                        Text::make(fn (): string => $this->temporaryIpSummary()),
                    ]),
            ]);
    }

    private function accessDefaultsTab(): Tab
    {
        return Tab::make(__('settings.tabs.access_defaults'))
            ->id('akses-bawaan')
            ->schema([
                Text::make(__('settings.access_defaults.intro')),
                Toggle::make('requires_login')
                    ->label(__('settings.access_defaults.requires_login')),
                Select::make('network_scope')
                    ->label(__('settings.access_defaults.network_scope'))
                    ->options(NetworkScope::class)
                    ->required(),
            ]);
    }

    private function loginTab(): Tab
    {
        return Tab::make(__('settings.tabs.login'))
            ->id('login')
            ->schema([
                Toggle::make('google_enabled')
                    ->label(__('settings.login.google_enabled'))
                    ->helperText(__('settings.login.google_help')),
                Toggle::make('two_factor_required')
                    ->label(__('settings.login.two_factor'))
                    ->helperText(__('settings.login.two_factor_locked'))
                    ->default(true)
                    ->formatStateUsing(fn (): bool => true)
                    ->disabled()
                    ->dehydrated(false),
                TextInput::make('session_lifetime')
                    ->label(__('settings.login.session_lifetime'))
                    ->integer()
                    ->minValue(15)
                    ->maxValue(720)
                    ->required(),
            ]);
    }

    private function dataTab(): Tab
    {
        return Tab::make(__('settings.tabs.data'))
            ->id('data')
            ->schema([
                Text::make(__('settings.data.intro')),
                TextInput::make('click_log_retention_months')
                    ->label(__('settings.data.click_log_retention_months'))
                    ->integer()->minValue(3)->maxValue(60)->required(),
                TextInput::make('login_log_retention_months')
                    ->label(__('settings.data.login_log_retention_months'))
                    ->integer()->minValue(3)->maxValue(60)->required(),
                TextInput::make('event_retention_months')
                    ->label(__('settings.data.event_retention_months'))
                    ->integer()->minValue(3)->maxValue(60)->required(),
                Text::make(__('settings.data.rollup_note')),
            ]);
    }

    private function identityTab(): Tab
    {
        return Tab::make(__('settings.tabs.identity'))
            ->id('identitas')
            ->schema([
                TextInput::make('institution_name')
                    ->label(__('settings.identity.institution_name'))
                    ->required()
                    ->maxLength(150),
                TextInput::make('footer_text')
                    ->label(__('settings.identity.footer_text'))
                    ->maxLength(300),
                $this->logoUpload(),
                TextInput::make('privacy_url')
                    ->label(__('settings.identity.privacy_url'))
                    ->helperText(__('settings.identity.privacy_url_help'))
                    ->url()
                    ->startsWith(['https://'])
                    ->maxLength(2048),
                Textarea::make('support_contact')
                    ->label(__('settings.identity.support_contact'))
                    ->helperText(__('settings.identity.support_contact_help'))
                    ->rows(2)
                    ->maxLength(300),
                DatePicker::make('privacy_updated_at')
                    ->label(__('settings.identity.privacy_updated_at'))
                    ->native()
                    ->format('Y-m-d'),
            ]);
    }

    /**
     * Logo disimpan lewat StoreUploadedFile (cek MIME dari isi, SVG dibersihkan,
     * nama UUID di disk privat). State form berisi UUID stored_files.
     */
    private function logoUpload(): FileUpload
    {
        $category = FileCategory::IdentityLogo;

        return FileUpload::make('logo_file_id')
            ->label(__('settings.identity.logo'))
            ->helperText(__('settings.identity.logo_help', ['max' => $category->maxKilobytes()]))
            ->acceptedFileTypes($category->acceptedMimes())
            ->maxSize($category->maxKilobytes())
            ->preventFilePathTampering(allowFilePathUsing: fn (string $file): bool => $file === app(IdentitySettings::class)->logo_file_id)
            ->getUploadedFileUsing(function (string $file): ?array {
                $stored = StoredFile::query()->find($file);

                return $stored === null ? null : [
                    'name' => $stored->original_name,
                    'size' => $stored->size,
                    'type' => $stored->mime,
                    'url' => $stored->url(),
                ];
            })
            // Berkas lama baru dihapus saat Pengaturan disimpan (UpdateGroupSettings).
            ->deleteUploadedFileUsing(fn (): null => null)
            ->saveUploadedFileUsing(function (TemporaryUploadedFile $file, StoreUploadedFile $store): string {
                try {
                    return $store($file, FileCategory::IdentityLogo, $this->actor())->id;
                } catch (ValidationException $exception) {
                    throw ValidationException::withMessages(['data.logo_file_id' => $exception->errors()['file'] ?? []]);
                }
            });
    }

    private function fillForm(): void
    {
        $network = app(OfficeNetworkSettings::class);
        $access = app(AccessDefaultSettings::class);
        $login = app(LoginSettings::class);
        $dataSettings = app(DataSettings::class);
        $identity = app(IdentitySettings::class);

        $this->form->fill([
            'ddns_host' => $network->ddns_host,
            'manual_networks' => $network->manual_networks,
            'requires_login' => $access->requires_login,
            'network_scope' => $access->network_scope,
            'google_enabled' => $login->google_enabled,
            'session_lifetime' => $login->session_lifetime,
            'click_log_retention_months' => $dataSettings->click_log_retention_months,
            'login_log_retention_months' => $dataSettings->login_log_retention_months,
            'event_retention_months' => $dataSettings->event_retention_months,
            'institution_name' => $identity->institution_name,
            'footer_text' => $identity->footer_text,
            'privacy_url' => $identity->privacy_url,
            'support_contact' => $identity->support_contact,
            'privacy_updated_at' => $identity->privacy_updated_at,
            'logo_file_id' => $identity->logo_file_id,
        ]);
    }

    private function temporaryIpSummary(): string
    {
        $active = array_filter(
            app(OfficeNetworkSettings::class)->temporary_ips,
            fn (array $entry): bool => now()->lt($entry['expires_at']),
        );

        if ($active === []) {
            return __('settings.office_network.temporary_none');
        }

        return implode(' · ', array_map(fn (array $entry): string => __('settings.office_network.temporary_item', [
            'ip' => $entry['ip'],
            'label' => $entry['label'] ?? '-',
            'until' => Carbon::parse($entry['expires_at'])->timezone(config('app.timezone'))->translatedFormat('d M Y H:i'),
        ]), $active));
    }

    private function actor(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User && static::canAccess(), 403);

        return $user;
    }
}
