<?php

namespace App\Modules\Hub\database\seeders;

use App\Modules\Hub\Enums\NetworkScope;
use App\Modules\Hub\Models\Application;
use App\Modules\Hub\Models\Service;
use App\Shared\Models\Unit;
use Illuminate\Database\Seeder;

/**
 * Enam layanan awal (F03). Aman dijalankan ulang: layanan dicari berdasarkan
 * slug dan data yang sudah diubah administrator tidak ditimpa.
 *
 * URL aplikasi eksternal tidak ditulis di kode; administrator mengisinya lewat
 * panel. Persuratan dan BMN mendapat aplikasi internal (/persuratan, /bmn) yang
 * nonaktif sampai modulnya dibangun (S4 dan S6).
 */
class ServiceSeeder extends Seeder
{
    /**
     * @var list<array{slug: string, name: string, icon: string, short: string, owner: ?string, internal: ?array{name: string, slug: string, url: string}}>
     */
    public const SERVICES = [
        [
            'slug' => 'persuratan',
            'name' => 'Persuratan',
            'icon' => 'envelope',
            'short' => 'Template surat dan pengambilan nomor surat keluar.',
            'owner' => 'TU',
            'internal' => ['name' => 'Register nomor surat', 'slug' => 'register-nomor-surat', 'url' => '/persuratan'],
        ],
        [
            'slug' => 'keuangan',
            'name' => 'Keuangan',
            'icon' => 'banknotes',
            'short' => 'Aplikasi pengelolaan anggaran dan keuangan.',
            'owner' => 'TU',
            'internal' => null,
        ],
        [
            'slug' => 'kepegawaian',
            'name' => 'Kepegawaian',
            'icon' => 'user-group',
            'short' => 'Layanan dan aplikasi administrasi kepegawaian.',
            'owner' => 'TU',
            'internal' => null,
        ],
        [
            'slug' => 'barang-milik-negara',
            'name' => 'Barang Milik Negara',
            'icon' => 'computer-desktop',
            'short' => 'Lokasi, peminjaman, dan perbaikan perangkat elektronik.',
            'owner' => 'TU',
            'internal' => ['name' => 'Pengelolaan BMN', 'slug' => 'pengelolaan-bmn', 'url' => '/bmn'],
        ],
        [
            'slug' => 'pengadaan-barang-dan-jasa',
            'name' => 'Pengadaan Barang dan Jasa',
            'icon' => 'shopping-cart',
            'short' => 'Aplikasi dan informasi pengadaan barang dan jasa.',
            'owner' => 'TU',
            'internal' => null,
        ],
        [
            'slug' => 'klinik-rehabilitasi-das-dan-reklamasi-hutan',
            'name' => 'Klinik Rehabilitasi DAS dan Reklamasi Hutan',
            'icon' => 'globe-asia-australia',
            'short' => 'Konsultasi rehabilitasi DAS dan reklamasi hutan.',
            'owner' => 'RHL',
            'internal' => null,
        ],
    ];

    public function run(): void
    {
        $units = Unit::query()->pluck('id', 'code');

        foreach (self::SERVICES as $index => $data) {
            $service = Service::withTrashed()->firstOrCreate(
                ['slug' => $data['slug']],
                [
                    'name' => $data['name'],
                    'icon' => $data['icon'],
                    'short_description' => $data['short'],
                    'owner_unit_id' => $units->get($data['owner']),
                    'requires_login' => true,
                    'network_scope' => NetworkScope::Anywhere,
                    'is_active' => true,
                    'sort_order' => $index + 1,
                ],
            );

            if ($data['internal'] !== null) {
                Application::withTrashed()->firstOrCreate(
                    ['slug' => $data['internal']['slug']],
                    [
                        'service_id' => $service->id,
                        'name' => $data['internal']['name'],
                        'url' => $data['internal']['url'],
                        'owner_unit' => 'BPDAS Barito',
                        'inherit_access' => true,
                        'is_active' => false,
                        'sort_order' => 1,
                    ],
                );
            }
        }
    }
}
