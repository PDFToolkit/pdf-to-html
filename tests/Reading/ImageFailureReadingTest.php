<?php

declare(strict_types=1);

namespace PDF\Html\Tests\Reading;

use PDF\Html\ContentRenderer;
use PDF\Html\DerivationResult;
use PDF\Html\HtmlDeriver;
use PDF\Html\Model\ContentGroup;
use PDF\Html\Model\GraphicContent;
use PDF\Html\Model\ImageContent;
use PDF\Html\PdfToHtml;
use PDF\Html\Reading\ReadingLimits;
use PDF\Html\Reading\ReadPdfSource;
use PDF\Reading\DocumentReader;
use PDF\Reading\ImageCodecs\CodecLimit;
use PDF\Reading\ImageCodecs\CodecRequest;
use PDF\Reading\ImageCodecs\CodecUnavailable;
use PDF\Reading\ImageCodecs\ColorInformation;
use PDF\Reading\ImageCodecs\ComponentPlane;
use PDF\Reading\ImageCodecs\DecodedImage;
use PDF\Reading\ImageCodecs\Decoder;
use PDF\Reading\ParseException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** One image that cannot be read never hides the rest of its document. */
final class ImageFailureReadingTest extends TestCase
{
    private const string PREFIX = 'An image could not be read and is replaced by a placeholder: ';
    private const string CODEC = '/Type /XObject /Subtype /Image /Width 4 /Height 3 /BitsPerComponent 8 /ColorSpace /DeviceCMYK /Filter /DCTDecode';

    /** @return iterable<string, array{\Throwable, string, string}> */
    public static function decoderFailures(): iterable
    {
        yield 'damaged data' => [new ParseException('The test decoder rejected damaged data.'), 'unsupported-image-data', self::PREFIX . 'The test decoder rejected damaged data.'];
        yield 'codec limit' => [new CodecLimit('The test decoder exceeded its limit.'), 'unsupported-image-data', self::PREFIX . 'The test decoder exceeded its limit.'];
        yield 'missing codec' => [new CodecUnavailable('The test application provides no codec.'), 'unsupported-image', 'The test application provides no codec.'];
    }

    #[DataProvider('decoderFailures')]
    public function testADecoderFailureKeepsThePlaceholderAndTheRestOfTheDocument(\Throwable $failure, string $kind, string $message): void
    {
        $decoder = new FailingDecoder($failure);
        $image = (new PdfFixture())->stream('not decoded', self::CODEC);
        $result = $this->convert($image, decoder: $decoder);
        self::assertSame(1, $decoder->calls);
        self::assertSame('BeforeAfter', $this->paragraphs($result->html));
        self::assertSame([['data:image/gif;base64', '27', '40']], $this->images($result->html));
        self::assertSame([$message], $this->sourceDiagnostics($result));
        self::assertSame(1, $this->placeholders($result));
        self::assertSame([[$kind, $failure->getMessage(), 20.0, 30.0]], $this->graphics($image, decoder: new FailingDecoder($failure)));
    }

    /** @return iterable<string, array{string, string}> */
    public static function unreadableImages(): iterable
    {
        $fixture = new PdfFixture();
        $rgb = '/Type /XObject /Subtype /Image /BitsPerComponent 8 /ColorSpace /DeviceRGB';
        yield 'JPEG marker structure' => [$fixture->stream("\xff\xd8\x00", $rgb . ' /Width 1 /Height 1 /Filter /DCTDecode'), 'A JPEG marker boundary is invalid.'];
        yield 'JPEG without its end marker' => [$fixture->stream("\xff\xd8", $rgb . ' /Width 1 /Height 1 /Filter /DCTDecode'), 'A JPEG image is missing its end marker.'];
        yield 'missing sample dimensions' => [$fixture->stream("\x00\x00\x00", $rgb . ' /Width 0 /Height 1'), 'An image requires positive integer sample dimensions.'];
        yield 'samples shorter than the dimensions' => [$fixture->stream("\x00\x00\x00", $rgb . ' /Width 2 /Height 1'), 'Image samples do not match their declared dimensions.'];
        yield 'invalid colour transform' => [$fixture->stream("\xff\xd8\xff\xd9", $rgb . ' /Width 1 /Height 1 /Filter /DCTDecode /DecodeParms << /ColorTransform 2 >>'), 'JPEG ColorTransform must be zero or one.'];
    }

    #[DataProvider('unreadableImages')]
    public function testAnUnreadableImageIsReplacedWithoutCallingADecoder(string $image, string $reason): void
    {
        $decoder = new FailingDecoder(new \LogicException('No decoder is expected for this image.'));
        $result = $this->convert($image, decoder: $decoder);
        self::assertSame(0, $decoder->calls);
        self::assertSame('BeforeAfter', $this->paragraphs($result->html));
        self::assertSame([['data:image/gif;base64', '27', '40']], $this->images($result->html));
        self::assertSame([self::PREFIX . $reason], $this->sourceDiagnostics($result));
        self::assertSame([['unsupported-image-data', $reason, 20.0, 30.0]], $this->graphics($image));
    }

    public function testDamagedFilteredSamplesAreReplacedAndTheirDecodingIsNotRepeated(): void
    {
        $image = (new PdfFixture())->stream('not a zlib stream', '/Type /XObject /Subtype /Image /Width 1 /Height 1 /BitsPerComponent 8 /ColorSpace /DeviceRGB /Filter /FlateDecode');
        $result = $this->convert($image, painting: 'q 20 0 0 30 0 0 cm /Im Do Q q 20 0 0 30 40 0 cm /Im Do Q');
        self::assertSame('BeforeAfter', $this->paragraphs($result->html));
        self::assertCount(2, $this->images($result->html));
        $diagnostics = $this->sourceDiagnostics($result);
        self::assertCount(2, $diagnostics);
        self::assertStringStartsWith(self::PREFIX, $diagnostics[0]);
        self::assertSame($diagnostics[0], $diagnostics[1]);
    }

    /** @return iterable<string, array{\Throwable}> */
    public static function rejections(): iterable
    {
        yield 'damaged data' => [new ParseException('The test decoder rejected damaged data.')];
        yield 'codec limit' => [new CodecLimit('The test decoder exceeded its limit.')];
        yield 'missing codec' => [new CodecUnavailable('The test application provides no codec.')];
    }

    #[DataProvider('rejections')]
    public function testARejectedDecodeIsNotRepeatedForEveryPainting(\Throwable $failure): void
    {
        $decoder = new FailingDecoder($failure);
        $result = $this->convert((new PdfFixture())->stream('not decoded', self::CODEC), painting: str_repeat('q 20 0 0 30 0 0 cm /Im Do Q ', 3), decoder: $decoder);
        self::assertSame(1, $decoder->calls);
        self::assertCount(3, $this->images($result->html));
        self::assertCount(3, $this->sourceDiagnostics($result));
        self::assertSame(3, $this->placeholders($result));
        self::assertSame('BeforeAfter', $this->paragraphs($result->html));
    }

    public function testARejectedDecodeIsNotRepeatedOnAnotherPage(): void
    {
        $decoder = new FailingDecoder(new ParseException('The test decoder rejected damaged data.'));
        $fixture = new PdfFixture();
        $result = $this->convert($fixture->stream('not decoded', self::CODEC), decoder: $decoder, overrides: [
            2 => '<< /Type /Pages /Kids [3 0 R 12 0 R] /Count 2 >>',
            5 => '<< /Type /StructTreeRoot /K 6 0 R /ParentTree 14 0 R /ParentTreeNextKey 2 >>',
            6 => '<< /Type /StructElem /S /Document /P 5 0 R /K [7 0 R 9 0 R 10 0 R 15 0 R] >>',
            12 => '<< /Type /Page /Parent 2 0 R /StructParents 1 /MediaBox [0 0 200 200] /Resources << /XObject << /Im 11 0 R >> >> /Contents 13 0 R >>',
            13 => $fixture->stream('/Figure <</MCID 0>> BDC q 20 0 0 30 0 0 cm /Im Do Q EMC'),
            14 => '<< /Nums [0 [7 0 R 9 0 R 10 0 R] 1 [15 0 R]] >>',
            15 => '<< /Type /StructElem /S /Figure /P 6 0 R /Pg 12 0 R /K 0 /Alt (Chart again) >>',
        ]);
        self::assertSame(1, $decoder->calls);
        self::assertSame([['data:image/gif;base64', '27', '40'], ['data:image/gif;base64', '27', '40']], $this->images($result->html));
        self::assertSame(array_fill(0, 2, self::PREFIX . 'The test decoder rejected damaged data.'), $this->sourceDiagnostics($result));
        self::assertSame(2, $this->placeholders($result));
        self::assertSame('BeforeAfter', $this->paragraphs($result->html));
    }

    public function testAnImageBeyondTheInstructionBudgetIsRefusedBeforeItIsDecoded(): void
    {
        $decoder = new FailingDecoder(new \LogicException('An image that cannot fit must not be decoded.'));
        $image = (new PdfFixture())->stream('not decoded', '/Type /XObject /Subtype /Image /Width 1000 /Height 1000 /BitsPerComponent 8 /ColorSpace /DeviceCMYK /Filter /DCTDecode');
        $result = $this->convert($image, decoder: $decoder, limits: new ReadingLimits(maximumInstructions: 999999));
        self::assertSame(0, $decoder->calls);
        self::assertSame('BeforeAfter', $this->paragraphs($result->html));
        self::assertSame([self::PREFIX . 'Decoded image samples exceed the cumulative source instructions budget.'], $this->sourceDiagnostics($result));
        self::assertSame(1, $this->placeholders($result));
    }

    public function testADeviceRgbImageIsRefusedBeforeDecodingWhenItsThreeSamplesPerPixelCannotFit(): void
    {
        $plane = new ComponentPlane(100, 100, 8, false, str_repeat("\x80", 10000));
        $decoder = new class ($plane) implements Decoder {
            public int $calls = 0;
            public function __construct(private readonly ComponentPlane $plane)
            {
            }
            public function decode(CodecRequest $request): DecodedImage
            {
                ++$this->calls;
                return new DecodedImage(100, 100, [$this->plane, $this->plane, $this->plane]);
            }
        };
        $fixture = new PdfFixture();
        $rgb = $fixture->stream('not decoded', '/Type /XObject /Subtype /Image /Width 100 /Height 100 /BitsPerComponent 8 /ColorSpace /DeviceRGB /Filter /JPXDecode');
        // Ten thousand pixels fit in the budget; their thirty thousand samples do not.
        $result = $this->convert($rgb, decoder: $decoder, limits: new ReadingLimits(maximumInstructions: 29999));
        self::assertSame(0, $decoder->calls, 'The colour space declares three samples per pixel: nothing is decoded.');
        self::assertSame('BeforeAfter', $this->paragraphs($result->html));
        self::assertSame([self::PREFIX . 'Decoded image samples exceed the cumulative source instructions budget.'], $this->sourceDiagnostics($result));
        self::assertSame(1, $this->placeholders($result));
        $converted = $this->convert($rgb, decoder: $decoder, limits: new ReadingLimits(maximumInstructions: 40000));
        self::assertSame(1, $decoder->calls);
        self::assertSame([], $this->sourceDiagnostics($converted));
        self::assertSame([['data:image/png;base64', '27', '40']], $this->images($converted->html));
    }

    public function testDecodedSamplesBeyondTheRemainingBudgetLeaveItUntouched(): void
    {
        $plane = new ComponentPlane(100, 100, 8, false, str_repeat("\x80", 10000));
        $decoder = new class ($plane) implements Decoder {
            public int $calls = 0;
            public function __construct(private readonly ComponentPlane $plane)
            {
            }
            public function decode(CodecRequest $request): DecodedImage
            {
                ++$this->calls;
                return new DecodedImage(100, 100, [$this->plane, $this->plane, $this->plane], new ColorInformation('RGB', 16));
            }
        };
        // Without a PDF colour space, only the decoded JPX data tells how many channels each pixel holds.
        $image = (new PdfFixture())->stream('decoded by the test', '/Type /XObject /Subtype /Image /Width 100 /Height 100 /BitsPerComponent 8 /Filter /JPXDecode');
        // One plane fits and three do not: the exact check after decoding refuses the image, and the text that follows still fits.
        $result = $this->convert($image, decoder: $decoder, limits: new ReadingLimits(maximumInstructions: 20000));
        self::assertSame(1, $decoder->calls);
        self::assertSame('BeforeAfter', $this->paragraphs($result->html));
        self::assertSame([self::PREFIX . 'Decoded image samples exceed the cumulative source instructions budget.'], $this->sourceDiagnostics($result));
        $converted = $this->convert($image, decoder: $decoder, limits: new ReadingLimits(maximumInstructions: 40000));
        self::assertSame([], $this->sourceDiagnostics($converted));
        self::assertSame([['data:image/png;base64', '27', '40']], $this->images($converted->html));
    }

    public function testAnAssetBeyondTheRemainingBudgetIsReplacedAndSmallerAssetsStillFit(): void
    {
        $jpeg = (string) file_get_contents(dirname(__DIR__) . '/Fixtures/codec-images/rgb.jpg');
        $fixture = new PdfFixture();
        $dictionary = '/Type /XObject /Subtype /Image /Width 13 /Height 7 /BitsPerComponent 8 /ColorSpace /DeviceRGB /Filter /DCTDecode';
        $limits = new ReadingLimits(maximumAssetsBytes: strlen($jpeg) + 16);
        $result = $this->convert($fixture->stream($jpeg, $dictionary), painting: 'q 20 0 0 30 0 0 cm /Im Do Q q 20 0 0 30 40 0 cm /Im Do Q', limits: $limits);
        self::assertSame([['data:image/jpeg;base64', '27', '40'], ['data:image/gif;base64', '27', '40']], $this->images($result->html));
        self::assertSame([self::PREFIX . 'The cumulative source assets budget was exceeded.'], $this->sourceDiagnostics($result));
        self::assertSame('BeforeAfter', $this->paragraphs($result->html));
    }

    public function testAnUnreadableInlineImageIsReportedOnce(): void
    {
        $result = $this->convert(null, painting: 'q 20 0 0 30 0 0 cm BI /W 2 /H 1 /BPC 8 /CS /G /F /AHx ID 41> EI Q');
        self::assertSame('BeforeAfter', $this->paragraphs($result->html));
        self::assertSame([['data:image/gif;base64', '27', '40']], $this->images($result->html));
        self::assertSame([self::PREFIX . 'Image samples do not match their declared dimensions.'], $this->sourceDiagnostics($result));
    }

    public function testAnExplicitRendererReceivesTheUnreadableImageWithItsSourceProgram(): void
    {
        $renderer = new class () implements ContentRenderer {
            /** @var list<GraphicContent> */
            public array $received = [];
            public function render(GraphicContent|ContentGroup $content): ?ImageContent
            {
                if ($content instanceof GraphicContent) {
                    $this->received[] = $content;
                }
                return null;
            }
        };
        $image = (new PdfFixture())->stream("\xff\xd8\x00", '/Type /XObject /Subtype /Image /Width 1 /Height 1 /BitsPerComponent 8 /ColorSpace /DeviceRGB /Filter /DCTDecode');
        $result = $this->convert($image, renderer: $renderer);
        self::assertCount(1, $renderer->received);
        self::assertSame('unsupported-image-data', $renderer->received[0]->kind);
        self::assertNotNull($renderer->received[0]->source);
        self::assertSame(1, $this->placeholders($result));
    }

    /** @param array<int, string> $overrides */
    private function convert(?string $image, string $painting = 'q 20 0 0 30 0 0 cm /Im Do Q', ?Decoder $decoder = null, ?ReadingLimits $limits = null, ?ContentRenderer $renderer = null, array $overrides = []): DerivationResult
    {
        $converter = new PdfToHtml(new DocumentReader(imageDecoder: $decoder), new ReadPdfSource($limits ?? new ReadingLimits()), new HtmlDeriver(renderer: $renderer));
        return $converter->convert((new PdfFixture())->build(array_replace($this->objects($image, $painting), $overrides)), 'images.pdf');
    }

    /** @return list<array{string, string, float, float}> */
    private function graphics(string $image, ?Decoder $decoder = null): array
    {
        $document = (new DocumentReader(imageDecoder: $decoder))->read((new PdfFixture())->build($this->objects($image, 'q 20 0 0 30 0 0 cm /Im Do Q')));
        $figure = (new ReadPdfSource())->read($document, 'images.pdf')->structure[0]->children[1];
        $graphics = [];
        foreach ($figure->children[0]->children as $node) {
            self::assertInstanceOf(GraphicContent::class, $node);
            $graphics[] = [$node->kind, $node->instructions, $node->widthPoints, $node->heightPoints];
        }
        return $graphics;
    }

    /** @return array<int, string> */
    private function objects(?string $image, string $painting): array
    {
        $fixture = new PdfFixture();
        $objects = [
            3 => '<< /Type /Page /Parent 2 0 R /StructParents 0 /MediaBox [0 0 200 200] /Resources << /Font << /F1 8 0 R >> /XObject << /Im 11 0 R >> >> /Contents 4 0 R >>',
            4 => $fixture->stream('/P <</MCID 0>> BDC BT /F1 12 Tf (Before) Tj ET EMC /Figure <</MCID 1>> BDC ' . $painting . ' EMC /P <</MCID 2>> BDC BT /F1 12 Tf (After) Tj ET EMC'),
            6 => '<< /Type /StructElem /S /Document /P 5 0 R /K [7 0 R 9 0 R 10 0 R] >>',
            9 => '<< /Type /StructElem /S /Figure /P 6 0 R /Pg 3 0 R /K 1 /Alt (Chart) >>',
            10 => '<< /Type /StructElem /S /P /P 6 0 R /Pg 3 0 R /K 2 >>',
            14 => '<< /Nums [0 [7 0 R 9 0 R 10 0 R]] >>',
        ];
        if ($image !== null) {
            $objects[11] = $image;
        }
        return $objects;
    }

    private function paragraphs(string $html): string
    {
        $document = new \DOMDocument();
        @$document->loadHTML($html);
        $text = '';
        foreach ($document->getElementsByTagName('p') as $paragraph) {
            $text .= $paragraph->textContent;
        }
        return $text;
    }

    /** @return list<array{string, string, string}> */
    private function images(string $html): array
    {
        $document = new \DOMDocument();
        @$document->loadHTML($html);
        $images = [];
        foreach ($document->getElementsByTagName('img') as $image) {
            $images[] = [strstr($image->getAttribute('src'), ',', true) ?: '', $image->getAttribute('width'), $image->getAttribute('height')];
        }
        return $images;
    }

    /** @return list<string> */
    private function sourceDiagnostics(DerivationResult $result): array
    {
        $messages = [];
        foreach ($result->diagnostics as $diagnostic) {
            if ($diagnostic->code === 'source-interpretation') {
                $messages[] = $diagnostic->message;
            }
        }
        return $messages;
    }

    private function placeholders(DerivationResult $result): int
    {
        return count(array_filter($result->diagnostics, static fn ($diagnostic): bool => $diagnostic->code === 'image-placeholder'));
    }
}
