<?php

declare(strict_types=1);

namespace PDF\Html\Tests\Reading;

use PDF\Html\DerivationResult;
use PDF\Html\HtmlDeriver;
use PDF\Html\PdfToHtml;
use PDF\Html\Reading\ReadingLimits;
use PDF\Html\Reading\ReadPdfSource;
use PDF\Reading\DocumentReader;
use PDF\Reading\ImageCodecs\Decoder;
use PHPUnit\Framework\TestCase;

/** A JPEG that only browser-applied metadata separates from its PDF meaning is reused without being decoded. */
final class JpegReuseReadingTest extends TestCase
{
    private const string IMAGE = '/Type /XObject /Subtype /Image /Width 13 /Height 7 /BitsPerComponent 8 /ColorSpace /DeviceRGB /Filter /DCTDecode';

    public function testAProfileAndAnExifBlockAreLeftOutOfTheReusedJpegAndNothingIsDecoded(): void
    {
        $decoder = new FailingDecoder(new \LogicException('A reusable JPEG must not be decoded.'));
        $result = $this->convert($this->tagged(), self::IMAGE, $decoder);
        self::assertSame(0, $decoder->calls);
        self::assertSame(['image/jpeg'], $this->mediaTypes($result));
        self::assertSame($this->jpeg(), $result->assets[0]->bytes, 'The asset is the PDF stream without its ICC profile and Exif block.');
        self::assertStringContainsString('src="data:image/jpeg;base64,' . base64_encode($this->jpeg()) . '"', $result->html);
        self::assertSame([], $this->imageDiagnostics($result));
        self::assertStringContainsString('Before', $result->html);
        self::assertStringContainsString('After', $result->html);
    }

    public function testTheCopyIsChargedToTheAssetBudgetByItsOwnLength(): void
    {
        $decoder = new FailingDecoder(new \LogicException('A reusable JPEG must not be decoded.'));
        $fits = $this->convert($this->tagged(), self::IMAGE, $decoder, new ReadingLimits(maximumAssetsBytes: strlen($this->jpeg())));
        self::assertSame(['image/jpeg'], $this->mediaTypes($fits), 'The source with its metadata is longer than the budget; its copy fits.');
        $refused = $this->convert($this->tagged(), self::IMAGE, $decoder, new ReadingLimits(maximumAssetsBytes: strlen($this->jpeg()) - 1));
        self::assertSame(['image/gif'], $this->mediaTypes($refused));
        self::assertContains('An image could not be read and is replaced by a placeholder: The cumulative source assets budget was exceeded.', array_map(static fn ($diagnostic): string => $diagnostic->message, $refused->diagnostics));
        self::assertSame(0, $decoder->calls);
    }

    public function testAnImageThatBrowsersWouldReadDifferentlyIsStillDecoded(): void
    {
        $result = $this->convert($this->tagged(), self::IMAGE . ' /DecodeParms << /ColorTransform 0 >>');
        self::assertSame(['image/png'], $this->mediaTypes($result), 'The PDF transform differs from the JFIF convention: samples are decoded.');
        self::assertStringNotContainsString('iCCP', $result->assets[0]->bytes, 'The DeviceRGB image carries no profile into its PNG.');
    }

    public function testDamageInsideTheCompressedDataOfAReusedJpegIsNotDetected(): void
    {
        $jpeg = $this->jpeg();
        $table = strpos($jpeg, "\xff\xc4");
        self::assertIsInt($table);
        // The first Huffman table declares more codes than its segment holds; every marker boundary stays valid.
        $damaged = substr_replace($jpeg, "\xff", $table + 5, 1);
        $decoded = $this->convert($damaged, self::IMAGE . ' /DecodeParms << /ColorTransform 0 >>');
        self::assertSame(['image/gif'], $this->mediaTypes($decoded), 'A decoder refuses this data.');
        self::assertSame(['source-interpretation', 'image-placeholder'], $this->imageDiagnostics($decoded));
        $decoder = new FailingDecoder(new \LogicException('A reusable JPEG must not be decoded.'));
        $reused = $this->convert($damaged, self::IMAGE, $decoder);
        self::assertSame(0, $decoder->calls);
        self::assertSame(['image/jpeg'], $this->mediaTypes($reused));
        self::assertSame($damaged, $reused->assets[0]->bytes, 'Documented limit: reuse reads markers only, and the browser receives the damaged data.');
        self::assertSame([], $this->imageDiagnostics($reused));
    }

    /** @return list<string> */
    private function mediaTypes(DerivationResult $result): array
    {
        return array_map(static fn ($asset): string => $asset->mediaType, $result->assets);
    }

    /** @return list<string> */
    private function imageDiagnostics(DerivationResult $result): array
    {
        return array_values(array_filter(array_map(static fn ($diagnostic): string => $diagnostic->code, $result->diagnostics), static fn (string $code): bool => in_array($code, ['source-interpretation', 'image-placeholder'], true)));
    }

    private function jpeg(): string
    {
        return (string) file_get_contents(dirname(__DIR__) . '/Fixtures/codec-images/rgb.jpg');
    }

    /** The same JPEG as an image library tags it: a JFIF segment, then an Exif block and a two-chunk ICC profile. */
    private function tagged(): string
    {
        $jpeg = $this->jpeg();
        $metadata = '';
        foreach ([[0xe1, "Exif\0\0MM\0*\0\0\0\x08\0\x01\x01\x12\0\x03\0\0\0\x01\0\x06\0\0\0\0\0\0"], [0xe2, "ICC_PROFILE\0\1\2first chunk"], [0xe2, "ICC_PROFILE\0\2\2second chunk"]] as [$marker, $body]) {
            $metadata .= "\xff" . chr($marker) . pack('n', strlen($body) + 2) . $body;
        }

        return substr($jpeg, 0, 20) . $metadata . substr($jpeg, 20);
    }

    private function convert(string $jpeg, string $dictionary, ?Decoder $decoder = null, ?ReadingLimits $limits = null): DerivationResult
    {
        $fixture = new PdfFixture();
        $converter = new PdfToHtml(new DocumentReader(imageDecoder: $decoder), new ReadPdfSource($limits ?? new ReadingLimits()), new HtmlDeriver());

        return $converter->convert($fixture->build([
            3 => '<< /Type /Page /Parent 2 0 R /StructParents 0 /MediaBox [0 0 200 200] /Resources << /Font << /F1 8 0 R >> /XObject << /Im 11 0 R >> >> /Contents 4 0 R >>',
            4 => $fixture->stream('/P <</MCID 0>> BDC BT /F1 12 Tf (Before) Tj ET EMC /Figure <</MCID 1>> BDC q 20 0 0 30 0 0 cm /Im Do Q EMC /P <</MCID 2>> BDC BT /F1 12 Tf (After) Tj ET EMC'),
            6 => '<< /Type /StructElem /S /Document /P 5 0 R /K [7 0 R 9 0 R 10 0 R] >>',
            9 => '<< /Type /StructElem /S /Figure /P 6 0 R /Pg 3 0 R /K 1 /Alt (Chart) >>',
            10 => '<< /Type /StructElem /S /P /P 6 0 R /Pg 3 0 R /K 2 >>',
            11 => $fixture->stream($jpeg, $dictionary),
            14 => '<< /Nums [0 [7 0 R 9 0 R 10 0 R]] >>',
        ]), 'images.pdf');
    }
}
