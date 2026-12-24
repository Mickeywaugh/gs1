<?php

namespace Mickeywaugh\Gs1\Epc;

/**
 * SGLN (Serialised Global Location Number) EPC 编码类
 *
 * GLN 13 位 = GCP(cpl) + locationref(12-cpl) + checkdigit(1)；
 * EPC 的 locationref 字段不含校验位（12 - cpl 位数字）。
 * 支持 SGLN-96（数字扩展）与 SGLN-195（GS3A3 字符扩展）。
 *
 * @package Mickeywaugh\Gs1\Epc
 * @license MIT
 */
class Sgln extends EpcBase
{
    protected const SCHEME_NAME = 'sgln';
    protected const NUMERIC_SERIAL_PATTERN = '/^[0-9]{1,13}$/';
    protected const CHARACTER_SERIAL_PATTERN = '/^[!%-?A-Z_a-z\x22]{1,20}$/';

    public function __construct(
        array $schemeParameters = ["CI" => "", "serial" => ""],
        int $tagSize = 96,
        int $filterValue = 1
    ) {
        $this->setScheme("SGLN")
            ->setSchemeParameters($schemeParameters)
            ->setTagSize($tagSize)
            ->setFilterValue($filterValue);
    }

    public function setSchemeParameters(array $schemeParameters): static
    {
        foreach (["CI", "serial"] as $param) {
            if (!array_key_exists($param, $schemeParameters)) {
                return $this->setError(EpcMesg::EPC_OPTION_MISSING, $param);
            }
            if (empty($schemeParameters[$param]) && $schemeParameters[$param] !== 0 && $schemeParameters[$param] !== '0') {
                return $this->setError(EpcMesg::EPC_OPTION_SHOULD_NOT_EMPTY, $param);
            }
        }
        $ci = (string)$schemeParameters['CI'];
        if (!preg_match('/^\d{13}$/', $ci)) {
            return $this->setError(EpcMesg::PARAM_FORMAT_ERROR, 'GLN must be 13 digits');
        }
        $this->clearError();
        return $this->setCI($ci)->setSerial((string)$schemeParameters['serial']);
    }

    public function getSchemeParameterFields(): array
    {
        return [
            "CI" => [
                "label" => "GLN (414)",
                "description" => "13-digit GLN: Company Prefix + Location Reference + Check Digit",
                "maxLength" => 13,
                "minLength" => 13,
                "type" => "string",
                "pattern" => "/^\d{13}$/",
                "hasCompanyPrefix" => true,
                "applicationIdentifier" => "414",
                "example" => "1234567123453"
            ],
            "serial" => [
                "label" => "GLN Extension (254)",
                "description" => "Numeric up to 13 digits (96-bit) or GS3A3 up to 20 chars (195-bit)",
                "maxLength" => 20,
                "minLength" => 1,
                "type" => "string",
                "pattern" => $this->getSerialPatternForTagSize($this->tagSize),
                "hasCompanyPrefix" => false,
                "applicationIdentifier" => "254",
                "example" => "1234567890123"
            ]
        ];
    }

    public function getTagSizeOptions(): array
    {
        return [96 => "96 bits (numeric serial)", 195 => "195 bits (GS3A3 serial)"];
    }

    public function getFilterValueOptions(): array
    {
        return [0 => "All Others", 1 => "Reserved", 2 => "Reserved", 3 => "Reserved",
                4 => "Reserved", 5 => "Reserved", 6 => "Reserved", 7 => "Reserved"];
    }

    /** 计算 GLN 13 位校验位（输入为前 12 位） */
    public function getCheckDigit(string $number): string
    {
        $number = preg_replace('/\D/', '', $number);
        if (strlen($number) !== 12) {
            return '0';
        }
        return self::calculateCheckDigit($number);
    }

    protected function getSerialPatternForTagSize(int $tagSize): string
    {
        return $tagSize === 195 ? self::CHARACTER_SERIAL_PATTERN : self::NUMERIC_SERIAL_PATTERN;
    }

    protected function validateEncodeInput(): bool
    {
        if (strlen($this->CI) !== 13 || !ctype_digit($this->CI)) {
            $this->setError(EpcMesg::PARAM_FORMAT_ERROR, 'GLN must be 13 digits');
            return false;
        }
        if (substr($this->CI, -1) !== $this->getCheckDigit(substr($this->CI, 0, 12))) {
            $this->setError(EpcMesg::PARAM_FORMAT_ERROR, 'Invalid GLN check digit');
            return false;
        }
        if (preg_match($this->getSerialPatternForTagSize($this->tagSize), $this->serial) !== 1) {
            $this->setError(EpcMesg::PARAM_FORMAT_ERROR, 'Invalid SGLN extension component');
            return false;
        }
        return true;
    }

    protected function getCharacterFieldPattern(string $fieldName): ?string
    {
        return self::CHARACTER_SERIAL_PATTERN;
    }

    protected function splitCI(int $companyPrefixLength): array
    {
        return [
            substr($this->CI, 0, $companyPrefixLength),
            substr($this->CI, $companyPrefixLength, 12 - $companyPrefixLength)
        ];
    }

    protected static function buildCI(string $companyPrefix, string $itemReference): ?string
    {
        $base = $companyPrefix . $itemReference;
        if (strlen($base) !== 12 || !ctype_digit($base)) {
            return null;
        }
        return $base . self::calculateCheckDigit($base);
    }

    protected static function getBinaryFieldOrder(): array
    {
        return ['gs1companyprefix', 'locationref', 'serial'];
    }

    protected static function getItemReferenceFieldName(): string
    {
        return 'locationref';
    }

    protected static function getFieldDecimalLength(string $fieldName, int $companyPrefixLength): ?int
    {
        if ($fieldName === 'gs1companyprefix') {
            return $companyPrefixLength;
        }
        if ($fieldName === 'locationref') {
            return 12 - $companyPrefixLength;
        }
        return null;
    }

    protected static function validateDecodedField(string $fieldName, string $value): bool
    {
        return preg_match(self::CHARACTER_SERIAL_PATTERN, $value) === 1;
    }

    public function setURI(?string $uri = ""): static
    {
        if (empty($uri)) { $this->buildUris(); } else { $this->epcURI = $uri; }
        return $this;
    }

    public function setTagURI(?string $tagUri = ""): static
    {
        if (empty($tagUri)) { $this->buildUris(); } else { $this->epcTagURI = $tagUri; }
        return $this;
    }

    public function setRawURI(string $rawUri): static
    {
        $this->epcRawURI = $rawUri;
        return $this;
    }

    public function setHexaDecimal(string $epcHex): static
    {
        return $this->setEpcHexaDecimal($epcHex);
    }
}
