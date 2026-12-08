<?php

namespace App\Modules\Hub\Infrastructure;

use App\Shared\Contracts\QrCodeGenerator;
use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QROutputInterface;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

/**
 * QR code lewat chillerlan/php-qrcode (dependensi Filament). PNG butuh ekstensi GD.
 * Koreksi galat tingkat M agar tetap terbaca bila poster sedikit rusak.
 */
final class ChillerlanQrCodeGenerator implements QrCodeGenerator
{
    public function png(string $data): string
    {
        return $this->render($data, QROutputInterface::GDIMAGE_PNG, ['scale' => 12]);
    }

    public function svg(string $data): string
    {
        return $this->render($data, QROutputInterface::MARKUP_SVG, ['svgAddXmlHeader' => true]);
    }

    /**
     * @param  array<string, mixed>  $options
     */
    private function render(string $data, string $outputType, array $options): string
    {
        $qr = new QRCode(new QROptions([
            'outputType' => $outputType,
            'outputBase64' => false,
            'eccLevel' => EccLevel::M,
            'addQuietzone' => true,
            'quietzoneSize' => 4,
            ...$options,
        ]));

        return (string) $qr->render($data);
    }
}
