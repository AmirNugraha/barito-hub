<?php

namespace App\Modules\Hub\Filament\Pages;

use App\Modules\Hub\Filament\Widgets\Leader\MonthlyTrendChart;
use App\Modules\Hub\Filament\Widgets\Leader\UnitReportTable;
use App\Modules\Hub\Reports\ReportSources;
use App\Shared\Data\ReportPeriod;
use App\Shared\Models\Unit;
use App\Shared\Models\User;
use App\Shared\Support\UnitScope;
use BackedEnum;
use Filament\Forms\Components\Select;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Pages\Dashboard\Concerns\HasFiltersForm;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;
use UnitEnum;

/**
 * Dashboard pimpinan hanya-baca (AC18): pemakaian layanan, nomor surat, dan
 * BMN per seksi beserta tren 12 bulan. Kepala seksi hanya melihat seksinya,
 * pimpinan balai semua seksi (UnitScope). Tidak ada aksi ubah di halaman ini.
 */
class LeaderDashboard extends BaseDashboard
{
    use HasFiltersForm;

    public const TREND_MONTHS = 12;

    protected static string $routePath = 'pimpinan';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPresentationChartLine;

    protected static ?int $navigationSort = 1;

    public static function canAccess(): bool
    {
        return Gate::allows('viewLeaderDashboard');
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('reports.navigation');
    }

    public static function getNavigationLabel(): string
    {
        return __('reports.dashboard.nav');
    }

    public function getTitle(): string
    {
        return __('reports.dashboard.title');
    }

    public function getSubheading(): string
    {
        $scope = self::scopeOf(null);

        $text = match (true) {
            $scope->isAll() => __('reports.dashboard.scope_all'),
            $scope->isEmpty() => __('reports.dashboard.scope_none'),
            default => __('reports.dashboard.scope_unit', ['unit' => implode(', ', Unit::query()->whereKey($scope->unitIds())->pluck('name')->all())]),
        };

        return $text.' '.__('reports.dashboard.note');
    }

    public function filtersForm(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    Select::make('period')
                        ->label(__('reports.filters.period'))
                        ->options(fn (): array => self::periodOptions())
                        ->default(ReportPeriod::current()->key())
                        ->selectablePlaceholder(false),
                    Select::make('unit_id')
                        ->label(__('reports.filters.unit'))
                        ->placeholder(__('reports.filters.all_units'))
                        ->visible(fn (): bool => self::scopeOf(null)->isAll())
                        ->options(fn (): array => Unit::query()->orderBy('sort_order')->pluck('name', 'id')->all()),
                ]),
        ]);
    }

    public function getWidgets(): array
    {
        $widgets = [];
        $sources = app(ReportSources::class)->all();

        foreach ($sources as $source) {
            $widgets[] = MonthlyTrendChart::make(['source' => $source->key()]);
        }

        foreach ($sources as $source) {
            $widgets[] = UnitReportTable::make(['source' => $source->key()]);
        }

        return $widgets;
    }

    public function getColumns(): int|array
    {
        return ['default' => 1, 'lg' => 3];
    }

    /**
     * Cakupan pengguna yang sedang login, disempitkan ke filter seksi bila
     * filter itu masih di dalam cakupannya (filter datang dari URL).
     */
    public static function scopeOf(mixed $unitFilter): UnitScope
    {
        $user = auth()->user();
        $scope = $user instanceof User ? UnitScope::for($user) : UnitScope::none();

        return $scope->narrow(is_numeric($unitFilter) ? (int) $unitFilter : null);
    }

    public static function periodOf(mixed $value): ReportPeriod
    {
        $options = self::periodOptions();

        return is_string($value) && isset($options[$value]) ? ReportPeriod::fromString($value) : ReportPeriod::current();
    }

    /**
     * @return array<string, string> YYYY-MM => label, bulan berjalan dan 23 bulan sebelumnya
     */
    public static function periodOptions(): array
    {
        $options = [];
        $current = ReportPeriod::current();

        for ($i = 0; $i < 24; $i++) {
            $period = $current->subMonths($i);
            $options[$period->key()] = $period->label();
        }

        return $options;
    }
}
