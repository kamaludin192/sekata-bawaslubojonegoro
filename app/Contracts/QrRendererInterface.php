<?php

namespace App\Contracts;

interface QrRendererInterface
{
    public function renderSvg(string $payload): string;

    public function renderPngBase64(string $payload): string;
}
