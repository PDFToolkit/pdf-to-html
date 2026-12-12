<?php

declare(strict_types=1);

namespace PDF\Html\Tests;

use PDF\Html\PdfToHtml;
use PDF\Reading\DocumentReader;
use PDF\Reading\FileBytes;
use PDF\Reading\ImageCodecs\CodecRequest;
use PDF\Reading\ImageCodecs\CodecUnavailable;
use PDF\Reading\ImageCodecs\DecodedImage;
use PDF\Reading\ImageCodecs\Decoder;
use PHPUnit\Framework\TestCase;

final class CodecImageReadingTest extends TestCase
{
    public function testUnavailableImageDecoderNeverDropsImagesOrSilentlyPassesUnsafeJpegs(): void
    {
        $decoder = new class () implements Decoder {
            public function decode(CodecRequest $request): DecodedImage
            {
                throw new CodecUnavailable('Test application deliberately provides no image codec.');
            }
        };
        $pdf = (string) file_get_contents(__DIR__ . '/Fixtures/codec-images.pdf');
        $result = (new PdfToHtml(reader: new DocumentReader(imageDecoder: $decoder)))->convert(new FileBytes($pdf), 'codec-images.pdf');
        $document = new \DOMDocument();
        @$document->loadHTML($result->html);
        $images = $document->getElementsByTagName('img');
        self::assertCount(28, $images);
        foreach ($images as $image) {
            // Leaving out an ICC profile or an Exif block needs no decoder either.
            if (in_array($image->getAttribute('alt'), ['jpeg-native', 'jpeg-adobe-zero', 'jpeg-adobe-extended', 'jpeg-icc-profile', 'jpeg-exif-orientation'], true)) {
                self::assertStringStartsWith('data:image/jpeg;base64,', $image->getAttribute('src'));
            } else {
                self::assertStringStartsWith('data:image/gif;base64,', $image->getAttribute('src'));
            }
            self::assertGreaterThan(0, (int) $image->getAttribute('width'));
            self::assertGreaterThan(0, (int) $image->getAttribute('height'));
        }
        self::assertCount(23, array_filter($result->diagnostics, static fn ($diagnostic): bool => $diagnostic->code === 'image-placeholder'));
        self::assertCount(23, array_filter($result->diagnostics, static fn ($diagnostic): bool => $diagnostic->code === 'source-interpretation' && str_contains($diagnostic->message, 'deliberately provides no image codec')));
    }

    public function testAutomaticSelectionConvertsEveryReadableCaseAndReplacesTheDamagedImage(): void
    {
        $manifest = json_decode((string) file_get_contents(__DIR__ . '/Fixtures/codec-images.json'), true, flags: JSON_THROW_ON_ERROR);
        $pdf = (string) file_get_contents(__DIR__ . '/Fixtures/codec-images.pdf');
        self::assertSame($manifest['sha256'], hash('sha256', $pdf));
        $result = (new PdfToHtml())->convert(new FileBytes($pdf), 'codec-images.pdf');
        $document = new \DOMDocument();
        @$document->loadHTML($result->html);
        $images = $document->getElementsByTagName('img');
        self::assertCount(28, $manifest['cases']);
        self::assertCount(28, $images);
        foreach ($manifest['cases'] as $index => $case) {
            $image = $images->item($index);
            self::assertInstanceOf(\DOMElement::class, $image);
            self::assertSame($case['name'], $image->getAttribute('alt'));
            self::assertStringStartsWith('data:' . ($case['fallback'] === null ? $case['mediaType'] : 'image/gif') . ';base64,', $image->getAttribute('src'), $case['name']);
        }
        self::assertCount(5, array_filter($result->diagnostics, static fn ($diagnostic): bool => $diagnostic->code === 'image-placeholder'));
        $unreadable = array_values(array_filter($result->diagnostics, static fn ($diagnostic): bool => str_starts_with($diagnostic->message, 'An image could not be read and is replaced by a placeholder: ')));
        self::assertCount(1, $unreadable, 'Only the damaged JPEG is unreadable, with the native engine as with the PHP engine.');
        self::assertSame('source-interpretation', $unreadable[0]->code);
    }
}
