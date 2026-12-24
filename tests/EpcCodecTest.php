<?php

declare(strict_types=1);

namespace Mickeywaugh\Gs1\Tests;

use Mickeywaugh\Gs1\Gs1;
use Mickeywaugh\Gs1\Epc\Sgtin;
use Mickeywaugh\Gs1\Epc\Gdti;
use Mickeywaugh\Gs1\Epc\Sscc;
use Mickeywaugh\Gs1\Epc\Sgln;
use Mickeywaugh\Gs1\Epc\Grai;
use Mickeywaugh\Gs1\Epc\Giai;
use Mickeywaugh\Gs1\Spec\EpcSpec;
use PHPUnit\Framework\TestCase;

class EpcCodecTest extends TestCase
{
    public function testSgtin96RoundTrip(): void
    {
        $sgtin = Gs1::encodeSgtin([
            'schemeParameters' => ['CI' => '01234567890128', 'serial' => '123456'],
        ]);
        $this->assertFalse($sgtin->hasError(), (string)$sgtin->getErrorMsg());
        $this->assertSame('sgtin-96', $sgtin->getEncodeScheme());

        $decoded = Sgtin::decode($sgtin->getEpcHexaDecimal());
        $this->assertFalse($decoded->hasError(), (string)$decoded->getErrorMsg());
        $this->assertSame('01234567890128', $decoded->getCI());
        $this->assertSame('123456', $decoded->getSerial());
        $this->assertSame('1234567', $decoded->getCompanyPrefix());
        $this->assertSame(7, $decoded->getCompanyPrefixLength());
        $this->assertSame($sgtin->getEpcHexaDecimal(), $decoded->getEpcHexaDecimal());
        $this->assertSame('urn:epc:raw:96.x' . $sgtin->getEpcHexaDecimal(), $sgtin->getEpcRawURI());
    }

    public function testSgtin96RejectsNonNumericSerial(): void
    {
        $sgtin = Gs1::encodeSgtin([
            'schemeParameters' => ['CI' => '01234567890128', 'serial' => 'ABC123'],
        ]);
        $this->assertTrue($sgtin->hasError());
    }

    public function testSgtin198RoundTripWithVariableSerial(): void
    {
        $sgtin = Gs1::Sgtin198([
            'schemeParameters' => ['CI' => '01234567890128', 'serial' => 'ABC123'],
        ])->encode();
        $this->assertFalse($sgtin->hasError(), (string)$sgtin->getErrorMsg());
        $this->assertSame(198, $sgtin->getTagSize());

        $decoded = Sgtin::decode($sgtin->getEpcHexaDecimal());
        $this->assertFalse($decoded->hasError(), (string)$decoded->getErrorMsg());
        $this->assertSame('01234567890128', $decoded->getCI());
        $this->assertSame('ABC123', $decoded->getSerial());
        $this->assertSame($sgtin->getEpcUri(), $decoded->getEpcUri());
    }

    public function testSgtin198UriEscaping(): void
    {
        $sgtin = Gs1::Sgtin198([
            'schemeParameters' => ['CI' => '01234567890128', 'serial' => 'AB/1:2'],
        ])->encode();
        $this->assertFalse($sgtin->hasError(), (string)$sgtin->getErrorMsg());
        $this->assertStringContainsString('AB%2F1%3A2', $sgtin->getEpcUri());

        $decoded = Sgtin::decode($sgtin->getEpcHexaDecimal());
        $this->assertFalse($decoded->hasError(), (string)$decoded->getErrorMsg());
        $this->assertSame('AB/1:2', $decoded->getSerial());
    }

    public function testGdti96RoundTrip(): void
    {
        $gdti = Gs1::encodeGdti([
            'companyPrefixLength' => 7,
            'schemeParameters' => ['CI' => '1234567123453', 'serial' => '123456789'],
        ]);
        $this->assertFalse($gdti->hasError(), (string)$gdti->getErrorMsg());

        $decoded = Gdti::decode($gdti->getEpcHexaDecimal());
        $this->assertFalse($decoded->hasError(), (string)$decoded->getErrorMsg());
        $this->assertSame('1234567123453', $decoded->getCI());
        $this->assertSame('123456789', $decoded->getSerial());
        $this->assertSame('12345', $decoded->getItemReference());
        $this->assertSame(7, $decoded->getCompanyPrefixLength());
    }

    public function testGdti113RoundTrip(): void
    {
        $gdti = Gs1::Gdti([
            'companyPrefixLength' => 7,
            'tagSize' => 113,
            'schemeParameters' => ['CI' => '1234567123453', 'serial' => '12345678'],
        ])->encode();
        $this->assertFalse($gdti->hasError(), (string)$gdti->getErrorMsg());

        $decoded = Gdti::decode($gdti->getEpcHexaDecimal());
        $this->assertFalse($decoded->hasError(), (string)$decoded->getErrorMsg());
        $this->assertSame('1234567123453', $decoded->getCI());
        $this->assertSame('12345678', $decoded->getSerial());
        $this->assertSame(113, $decoded->getTagSize());
    }

    public function testGdti174RoundTripWithAlphanumericSerial(): void
    {
        $gdti = Gs1::Gdti([
            'companyPrefixLength' => 7,
            'tagSize' => 174,
            'schemeParameters' => ['CI' => '1234567123453', 'serial' => 'DOC-A1'],
        ])->encode();
        $this->assertFalse($gdti->hasError(), (string)$gdti->getErrorMsg());
        $this->assertSame('gdti-174', $gdti->getEncodeScheme());
        $this->assertSame(174, $gdti->getTagSize());
        $this->assertSame('3E', substr($gdti->getEpcHexaDecimal(), 0, 2));
        $this->assertSame('urn:epc:tag:gdti-174:0.1234567.12345.DOC-A1', $gdti->getEpcTagURI());
        $this->assertSame('urn:epc:id:gdti:1234567.12345.DOC-A1', $gdti->getEpcUri());

        $decoded = Gdti::decode($gdti->getEpcHexaDecimal());
        $this->assertFalse($decoded->hasError(), (string)$decoded->getErrorMsg());
        $this->assertSame('1234567123453', $decoded->getCI());
        $this->assertSame('DOC-A1', $decoded->getSerial());
        $this->assertSame(174, $decoded->getTagSize());
        $this->assertSame($gdti->getEpcUri(), $decoded->getEpcUri());
    }

    public function testGdti174Max17CharacterSerial(): void
    {
        $gdti = Gs1::Gdti([
            'companyPrefixLength' => 7,
            'tagSize' => 174,
            'schemeParameters' => ['CI' => '1234567123453', 'serial' => '12345678901234567'],
        ])->encode();
        $this->assertFalse($gdti->hasError(), (string)$gdti->getErrorMsg());
        $this->assertSame('12345678901234567', Gdti::decode($gdti->getEpcHexaDecimal())->getSerial());
    }

    public function testGdti174ZeroLengthDoctype(): void
    {
        $gdti = Gs1::Gdti([
            'companyPrefixLength' => 12,
            'tagSize' => 174,
            'schemeParameters' => ['CI' => '1234567890120', 'serial' => 'ABC'],
        ])->encode();
        $this->assertFalse($gdti->hasError(), (string)$gdti->getErrorMsg());
        $decoded = Gdti::decode($gdti->getEpcHexaDecimal());
        $this->assertFalse($decoded->hasError(), (string)$decoded->getErrorMsg());
        $this->assertSame('1234567890120', $decoded->getCI());
        $this->assertSame('ABC', $decoded->getSerial());
    }

    public function testGdti96RejectsNonNumericSerial(): void
    {
        $gdti = Gs1::Gdti([
            'companyPrefixLength' => 7,
            'tagSize' => 96,
            'schemeParameters' => ['CI' => '1234567123453', 'serial' => 'DOC-A1'],
        ])->encode();
        $this->assertTrue($gdti->hasError());
    }

    /**
     * @dataProvider companyPrefixLengthProvider
     */
    public function testExplicitCompanyPrefixLength(int $cpl): void
    {
        $sgtin = Gs1::Sgtin([
            'companyPrefixLength' => $cpl,
            'schemeParameters' => ['CI' => '01234567890128', 'serial' => '1'],
        ])->encode();
        $this->assertFalse($sgtin->hasError(), (string)$sgtin->getErrorMsg());
        $this->assertSame($cpl, $sgtin->getCompanyPrefixLength());
    }

    public static function companyPrefixLengthProvider(): array
    {
        return [[6], [7], [8], [9], [10], [11], [12]];
    }

    public function testInvalidGtinCheckDigit(): void
    {
        $sgtin = Gs1::encodeSgtin([
            'schemeParameters' => ['CI' => '01234567890129', 'serial' => '1'],
        ]);
        $this->assertTrue($sgtin->hasError());
    }

    public function testStaticFacadeAndParse(): void
    {
        $epc = Gs1::encode('sgtin', [
            'schemeParameters' => ['CI' => '01234567890128', 'serial' => '999'],
        ]);
        $this->assertFalse($epc->hasError(), (string)$epc->getErrorMsg());

        $parsed = Sgtin::parse($epc->getEpcHexaDecimal());
        $this->assertTrue($parsed['success']);
        $this->assertSame('01234567890128', $parsed['data']['CI']);
        $this->assertSame('999', $parsed['data']['serial']);

        $decoded = Gs1::decode('sgtin', $epc->getEpcHexaDecimal());
        $this->assertFalse($decoded->hasError());
        $this->assertSame('999', $decoded->getSerial());
    }

    public function testHeaderMismatchRejected(): void
    {
        $gdti = Gs1::encodeGdti([
            'companyPrefixLength' => 7,
            'schemeParameters' => ['CI' => '1234567123456', 'serial' => '123'],
        ]);
        $decoded = Sgtin::decode($gdti->getEpcHexaDecimal());
        $this->assertTrue($decoded->hasError());
    }

    public function testInstanceReuseInLoop(): void
    {
        $sgtin = Gs1::Sgtin(['schemeParameters' => ['CI' => '01234567890128', 'serial' => '1']]);
        for ($i = 1; $i <= 50; $i++) {
            $sgtin->setSchemeParameters(['CI' => '01234567890128', 'serial' => (string)$i])->encode();
            $this->assertFalse($sgtin->hasError(), (string)$sgtin->getErrorMsg());
            $back = Sgtin::decode($sgtin->getEpcHexaDecimal());
            $this->assertSame((string)$i, $back->getSerial());
        }
    }

    public function testCompanyPrefixIndex(): void
    {
        $this->assertSame(12, EpcSpec::getCompanyPrefixLength('00000400000012'));
        $this->assertSame(7, EpcSpec::getCompanyPrefixLength('06957680700260'));
        $this->assertSame(7, EpcSpec::getCompanyPrefixLength(''));
    }

    public function testCheckDigit(): void
    {
        $sgtin = new Sgtin();
        $this->assertSame('8', $sgtin->getCheckDigit('0123456789012'));
        $this->assertSame('3', (new Gdti())->getCheckDigit('123456712345'));
        $this->assertSame('', (new Giai())->getCheckDigit('1234567123456'));
    }

    public function testSscc96RoundTrip(): void
    {
        $sscc = Gs1::encodeSscc([
            'companyPrefixLength' => 7,
            'schemeParameters' => ['CI' => '001234567890123452'],
        ]);
        $this->assertFalse($sscc->hasError(), (string)$sscc->getErrorMsg());
        $this->assertSame('urn:epc:id:sscc:0123456.0789012345', $sscc->getEpcUri());

        $decoded = Sscc::decode($sscc->getEpcHexaDecimal());
        $this->assertFalse($decoded->hasError(), (string)$decoded->getErrorMsg());
        $this->assertSame('001234567890123452', $decoded->getCI());
    }

    public function testSsccRejectsInvalidCheckDigit(): void
    {
        $sscc = Gs1::encodeSscc([
            'companyPrefixLength' => 7,
            'schemeParameters' => ['CI' => '001234567890123456'],
        ]);
        $this->assertTrue($sscc->hasError());
    }

    public function testSgln96RoundTrip(): void
    {
        $sgln = Gs1::encodeSgln([
            'companyPrefixLength' => 7,
            'schemeParameters' => ['CI' => '1234567123453', 'serial' => '123456789'],
        ]);
        $this->assertFalse($sgln->hasError(), (string)$sgln->getErrorMsg());

        $decoded = Sgln::decode($sgln->getEpcHexaDecimal());
        $this->assertFalse($decoded->hasError(), (string)$decoded->getErrorMsg());
        $this->assertSame('1234567123453', $decoded->getCI());
        $this->assertSame('123456789', $decoded->getSerial());
    }

    public function testSgln195VariableSerial(): void
    {
        $sgln = Gs1::Sgln([
            'companyPrefixLength' => 7,
            'tagSize' => 195,
            'schemeParameters' => ['CI' => '1234567123453', 'serial' => 'EXT-ABC'],
        ])->encode();
        $this->assertFalse($sgln->hasError(), (string)$sgln->getErrorMsg());

        $decoded = Sgln::decode($sgln->getEpcHexaDecimal());
        $this->assertFalse($decoded->hasError(), (string)$decoded->getErrorMsg());
        $this->assertSame('EXT-ABC', $decoded->getSerial());
    }

    public function testGrai96RoundTrip(): void
    {
        $grai = Gs1::encodeGrai([
            'companyPrefixLength' => 7,
            'schemeParameters' => ['CI' => '1234567123453', 'serial' => '123456789012'],
        ]);
        $this->assertFalse($grai->hasError(), (string)$grai->getErrorMsg());

        $decoded = Grai::decode($grai->getEpcHexaDecimal());
        $this->assertFalse($decoded->hasError(), (string)$decoded->getErrorMsg());
        $this->assertSame('1234567123453', $decoded->getCI());
        $this->assertSame('123456789012', $decoded->getSerial());
    }

    public function testGrai170VariableSerial(): void
    {
        $grai = Gs1::Grai([
            'companyPrefixLength' => 7,
            'tagSize' => 170,
            'schemeParameters' => ['CI' => '1234567123453', 'serial' => 'ASSET-A1'],
        ])->encode();
        $this->assertFalse($grai->hasError(), (string)$grai->getErrorMsg());

        $decoded = Grai::decode($grai->getEpcHexaDecimal());
        $this->assertFalse($decoded->hasError(), (string)$decoded->getErrorMsg());
        $this->assertSame('ASSET-A1', $decoded->getSerial());
    }

    public function testGiai96RoundTrip(): void
    {
        $giai = Gs1::encodeGiai([
            'companyPrefixLength' => 7,
            'schemeParameters' => ['CI' => '123456712345678'],
        ]);
        $this->assertFalse($giai->hasError(), (string)$giai->getErrorMsg());
        $this->assertSame('urn:epc:id:giai:1234567.12345678', $giai->getEpcUri());

        $decoded = Giai::decode($giai->getEpcHexaDecimal());
        $this->assertFalse($decoded->hasError(), (string)$decoded->getErrorMsg());
        $this->assertSame('123456712345678', $decoded->getCI());
    }

    public function testGiai202CharacterReference(): void
    {
        $giai = Gs1::Giai([
            'companyPrefixLength' => 7,
            'tagSize' => 202,
            'schemeParameters' => ['CI' => '1234567ASSET-A1'],
        ])->encode();
        $this->assertFalse($giai->hasError(), (string)$giai->getErrorMsg());

        $decoded = Giai::decode($giai->getEpcHexaDecimal());
        $this->assertFalse($decoded->hasError(), (string)$decoded->getErrorMsg());
        $this->assertSame('1234567ASSET-A1', $decoded->getCI());
    }

    public function testStaticFacadeForAllSchemes(): void
    {
        foreach (['sgtin', 'gdti', 'sscc', 'sgln', 'grai', 'giai'] as $scheme) {
            $this->assertTrue(isset(Gs1::SCHEME_CLASS_MAP[$scheme]));
        }
        $sscc = Gs1::encode('sscc', [
            'companyPrefixLength' => 7,
            'schemeParameters' => ['CI' => '001234567890123452'],
        ]);
        $this->assertFalse($sscc->hasError());
        $this->assertSame('001234567890123452', Gs1::decode('sscc', $sscc->getEpcHexaDecimal())->getCI());
    }
}
