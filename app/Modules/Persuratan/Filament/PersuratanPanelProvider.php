<?php

namespace App\Modules\Persuratan\Filament;

use App\Shared\Filament\ModulePanel;
use Filament\Panel;
use Filament\PanelProvider;

/**
 * Panel /persuratan (S5): pustaka template untuk semua pegawai; register
 * nomor, template, dan data rujukan untuk Operator Persuratan. Tanpa halaman
 * beranda: /persuratan diteruskan ke menu pertama yang boleh dibuka.
 */
final class PersuratanPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return ModulePanel::configure($panel, 'persuratan', __('persuratan.brand'))
            ->discoverResources(in: __DIR__.'/Resources', for: 'App\Modules\Persuratan\Filament\Resources')
            ->discoverPages(in: __DIR__.'/Pages', for: 'App\Modules\Persuratan\Filament\Pages');
    }
}
