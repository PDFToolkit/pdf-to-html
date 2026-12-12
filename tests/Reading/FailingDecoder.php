<?php

declare(strict_types=1);

namespace PDF\Html\Tests\Reading;

use PDF\Reading\ImageCodecs\CodecRequest;
use PDF\Reading\ImageCodecs\DecodedImage;
use PDF\Reading\ImageCodecs\Decoder;

/** Test decoder that refuses every image and counts how often it was asked. */
final class FailingDecoder implements Decoder
{
    public int $calls = 0;

    public function __construct(private readonly \Throwable $failure)
    {
    }

    public function decode(CodecRequest $request): DecodedImage
    {
        ++$this->calls;
        throw $this->failure;
    }
}
