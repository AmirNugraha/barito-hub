<?php

namespace App\Modules\Hub\Filament\Pages;

use App\Modules\Hub\Actions\Reports\GenerateMonthlyReports;
use App\Modules\Hub\Models\MonthlyReport;
use App\Shared\Data\ReportPeriod;
use App\Shared\Models\User;
use App\Shared\Support\SignedLink;
use App\Shared\Support\UnitScope;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Number;
use UnitEnum;

/**
 * Daftar laporan bulanan XLSX sesuai cakupan unit (AC18). Kepala seksi hanya
 * melihat laporan seksinya; rekap balai dan tombol "Buat ulang" hanya untuk
 * cakupan semua unit.
 */
class MonthlyReports extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentChartBar;

    protected static ?int $navigationSort = 2;

    protected static ?string $slug = 'laporan-bulanan';

    public static function canAccess(): bool
    {
        return Gate::allows('viewAny', MonthlyReport::class);
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('reports.navigation');
    }

    public static function getNavigationLabel(): string
    {
        return __('reports.monthly.nav');
    }

    public function getTitle(): string
    {
        return __('reports.monthly.title');
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Text::make(__('reports.monthly.description')),
            EmbeddedTable::make(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => $this->visibleReports())
            ->defaultSort('period', 'desc')
            ->columns([
                TextColumn::make('period')
                    ->label(__('reports.monthly.period'))
                    ->formatStateUsing(fn (MonthlyReport $record): string => $record->reportPeriod()->label())
                    ->sortable(),
                TextColumn::make('scope_key')
                    ->label(__('reports.monthly.scope'))
                    ->formatStateUsing(fn (MonthlyReport $record): string => $record->unit === null ? __('reports.monthly.scope_all') : $record->unit->name),
                TextColumn::make('generated_at')
                    ->label(__('reports.monthly.generated_at'))
                    ->dateTime('d-m-Y H:i'),
                TextColumn::make('generated_by')
                    ->label(__('reports.monthly.generated_by'))
                    ->formatStateUsing(fn (MonthlyReport $record): string => $record->generator === null ? __('reports.monthly.system') : $record->generator->name)
                    ->placeholder(__('reports.monthly.system')),
                TextColumn::make('file.size')
                    ->label(__('reports.monthly.size'))
                    ->formatStateUsing(fn (mixed $state): string => is_numeric($state) ? (string) Number::fileSize((int) $state) : '-'),
            ])
            ->recordActions([
                Action::make('download')
                    ->label(__('reports.monthly.download'))
                    ->icon(Heroicon::OutlinedArrowDownTray)
                    ->url(fn (MonthlyReport $record): string => SignedLink::route('reports.monthly.download', ['report' => $record->public_id]))
                    ->visible(fn (MonthlyReport $record): bool => Gate::allows('download', $record)),
            ])
            ->emptyStateHeading(__('reports.monthly.empty'))
            ->paginated([12, 24, 48]);
    }

    /**
     * @return array<Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('regenerate')
                ->label(__('reports.monthly.regenerate'))
                ->icon(Heroicon::OutlinedArrowPath)
                ->visible(fn (): bool => Gate::allows('regenerate', MonthlyReport::class))
                ->modalHeading(__('reports.monthly.regenerate_heading'))
                ->modalDescription(__('reports.monthly.regenerate_help'))
                ->schema([
                    Select::make('period')
                        ->label(__('reports.monthly.period'))
                        ->options(fn (): array => self::closedPeriods())
                        ->default(ReportPeriod::previous()->key())
                        ->required()
                        ->in(fn (): array => array_keys(self::closedPeriods())),
                ])
                ->action(function (array $data): void {
                    Gate::authorize('regenerate', MonthlyReport::class);

                    $user = auth()->user();
                    $period = ReportPeriod::fromString((string) $data['period']);
                    $reports = app(GenerateMonthlyReports::class)($period, $user instanceof User ? $user : null, true, 'manual');

                    Notification::make()
                        ->success()
                        ->title(__('reports.monthly.regenerated', ['period' => $period->label(), 'count' => count($reports)]))
                        ->send();
                }),
        ];
    }

    /**
     * @return Builder<MonthlyReport>
     */
    private function visibleReports(): Builder
    {
        $user = auth()->user();
        $scope = $user instanceof User ? UnitScope::for($user) : UnitScope::none();

        return $scope->apply(MonthlyReport::query()->with(['unit', 'generator', 'file']), 'unit_id');
    }

    /**
     * @return array<string, string> bulan yang sudah lewat, paling lama 24 bulan
     */
    private static function closedPeriods(): array
    {
        $options = [];
        $previous = ReportPeriod::previous();

        for ($i = 0; $i < GenerateMonthlyReports::MAX_MONTHS_BACK; $i++) {
            $period = $previous->subMonths($i);
            $options[$period->key()] = $period->label();
        }

        return $options;
    }
}
