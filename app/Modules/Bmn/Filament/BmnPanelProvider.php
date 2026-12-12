<?php

namespace App\Modules\Bmn\Filament;

use App\Shared\Filament\ModulePanel;
use Filament\Panel;
use Filament\PanelProvider;

/**
 * Panel /bmn (S7): pegawai melihat barang dan pinjamannya sendiri; Operator
 * BMN mengelola barang, peminjaman, perbaikan, lokasi, kategori, impor,
 * laporan, dan label QR. Susunan panel sama dengan /persuratan (ADR 0008).
 */
final class BmnPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return ModulePanel::configure($panel, 'bmn', __('bmn.brand'))
            ->discoverResources(in: __DIR__.'/Resources', for: 'App\Modules\Bmn\Filament\Resources')
            ->discoverPages(in: __DIR__.'/Pages', for: 'App\Modules\Bmn\Filament\Pages')
            ->discoverWidgets(in: __DIR__.'/Widgets', for: 'App\Modules\Bmn\Filament\Widgets');
    }
}
