<?php

namespace App\Modules\Bmn\Filament\Pages;

use App\Modules\Bmn\Actions\ExportBmnReport;
use App\Modules\Bmn\Models\Item;
use App\Shared\Filament\PanelUser;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Pages\Page;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;
use UnitEnum;

/**
 * Laporan BMN XLSX untuk Operator BMN (AC10).
 */
class BmnReports extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentChartBar;

    protected static ?int $navigationSort = 4;

    protected static ?string $slug = 'laporan';

    public static function canAccess(): bool
    {
        return Gate::allows('export', Item::class);
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('bmn.navigation.activity');
    }

    public static function getNavigationLabel(): string
    {
        return __('bmn.reports.nav');
    }

    public function getTitle(): string
    {
        return __('bmn.reports.title');
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Text::make(__('bmn.reports.description')),
        ]);
    }

    protected function getHeaderActions(): array
    {
        return array_map(fn (string $report): Action => $this->reportAction($report), ExportBmnReport::REPORTS);
    }

    private function reportAction(string $report): Action
    {
        $action = Action::make('export_'.$report)
            ->label(__('bmn.reports.types.'.$report))
            ->icon(Heroicon::OutlinedArrowDownTray)
            ->color('gray');

        if ($report === 'repair_cost') {
            $years = range((int) now()->year, (int) now()->year - 9);
            $action->schema([
                Select::make('year')->label(__('bmn.attributes.year'))
                    ->options(array_combine($years, array_map('strval', $years)))
                    ->default((int) now()->year)
                    ->required(),
            ]);
        }

        return $action->action(function (array $data) use ($report): StreamedResponse {
            $year = isset($data['year']) ? (int) $data['year'] : null;
            $export = app(ExportBmnReport::class)(PanelUser::get(), $report, $year);

            return response()->streamDownload(function () use ($export): void {
                echo $export['contents'];
            }, $export['name'], [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Cache-Control' => 'no-store, private',
            ]);
        });
    }
}
