<?php

namespace App\Modules\Hub\Filament\Resources\Services\Pages;

use App\Modules\Hub\Actions\Services\UpdateServiceAccess;
use App\Modules\Hub\Data\AccessRules;
use App\Modules\Hub\Filament\Resources\Services\Schemas\AccessRulesFields;
use App\Modules\Hub\Filament\Resources\Services\ServiceResource;
use App\Modules\Hub\Filament\Support\CurrentUser;
use App\Modules\Hub\Models\Service;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;

/**
 * Aturan akses layanan: hanya administrator. Operator mendapat 403 (AC06).
 */
class EditServiceAccess extends EditRecord
{
    protected static string $resource = ServiceResource::class;

    protected function authorizeAccess(): void
    {
        abort_unless(Gate::allows('manageAccess', $this->getRecord()), 403);
    }

    public function getTitle(): string
    {
        /** @var Service $service */
        $service = $this->getRecord();

        return __('hub.access.page_title', ['name' => $service->name]);
    }

    public static function getNavigationLabel(): string
    {
        return __('hub.access.nav');
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make(__('hub.access.section'))
                    ->description(__('hub.access.description'))
                    ->columns(2)
                    ->schema(AccessRulesFields::make()),
            ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var Service $record */
        return app(UpdateServiceAccess::class)(CurrentUser::get(), $record, AccessRules::fromArray($data));
    }

    protected function getSavedNotificationTitle(): ?string
    {
        return __('hub.access.saved');
    }

    protected function getHeaderActions(): array
    {
        return [];
    }
}
