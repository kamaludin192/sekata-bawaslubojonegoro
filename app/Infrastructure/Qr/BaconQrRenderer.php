<?php

namespace App\Infrastructure\Qr;

use App\Contracts\QrRendererInterface;
use BaconQrCode\Renderer\GDLibRenderer;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

final class BaconQrRenderer implements QrRendererInterface
{
    private const SIZE = 220;

    private const MARGIN = 2;

    public function renderSvg(string $payload): string
    {
        $renderer = new ImageRenderer(
            new RendererStyle(self::SIZE, self::MARGIN),
            new SvgImageBackEnd,
        );

        return (new Writer($renderer))->writeString($payload);
    }

    public function renderPngBase64(string $payload): string
    {
        $renderer = new GDLibRenderer(
            size: self::SIZE,
            margin: self::MARGIN,
            imageFormat: 'png',
        );

        return base64_encode((new Writer($renderer))->writeString($payload));
    }
}
