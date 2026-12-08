<?php

namespace App\Modules\Hub\Filament\Pages;

use App\Modules\Hub\Catalog\QrCodeLinks;
use App\Shared\Contracts\QrCodeGenerator;
use App\Shared\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Schemas\Components\Html;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\HtmlString;
use Symfony\Component\HttpFoundation\StreamedResponse;
use UnitEnum;

/**
 * QR code beranda (?src=qr) untuk poster dan ruang layanan (AC08).
 */
class HomeQrCode extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQrCode;

    protected static ?int $navigationSort = 3;

    protected static ?string $slug = 'qr-code';

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && ($user->isAdministrator() || $user->isServiceOperator());
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('hub.navigation.catalog');
    }

    public static function getNavigationLabel(): string
    {
        return __('hub.qr_page.nav');
    }

    public function getTitle(): string
    {
        return __('hub.qr_page.title');
    }

    public function content(Schema $schema): Schema
    {
        $target = QrCodeLinks::home();

        return $schema->components([
            Section::make()
                ->schema([
                    Text::make(__('hub.qr_page.description')),
                    Text::make(__('hub.qr_page.target').': '.$target),
                    Html::make(fn (): HtmlString => new HtmlString(sprintf(
                        '<img src="data:image/svg+xml;base64,%s" alt="%s" width="256" height="256">',
                        base64_encode(app(QrCodeGenerator::class)->svg($target)),
                        e(__('hub.qr_page.title')),
                    ))),
                ]),
        ]);
    }

    /**
     * @return array<Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            $this->downloadAction('png'),
            $this->downloadAction('svg'),
        ];
    }

    private function downloadAction(string $format): Action
    {
        return Action::make('download_'.$format)
            ->label(__('hub.services.qr.'.$format))
            ->icon(Heroicon::OutlinedArrowDownTray)
            ->action(function () use ($format): StreamedResponse {
                abort_unless(static::canAccess(), 403);

                $generator = app(QrCodeGenerator::class);
                $content = $format === 'png'
                    ? $generator->png(QrCodeLinks::home())
                    : $generator->svg(QrCodeLinks::home());

                return response()->streamDownload(
                    function () use ($content): void {
                        echo $content;
                    },
                    QrCodeLinks::filename('beranda', $format),
                    ['Content-Type' => $format === 'png' ? 'image/png' : 'image/svg+xml'],
                );
            });
    }
}
