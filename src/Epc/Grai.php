<?php

namespace Mickeywaugh\Gs1\Epc;

/**
 * GRAI (Global Returnable Asset Identifier) EPC 编码类
 *
 * GRAI 13 位 = GCP(cpl) + assettype(12-cpl) + checkdigit(1)（AI 8003 前导 0 不属于 GRAI 值）；
 * EPC 的 assettype 字段不含校验位。支持 GRAI-96（数字序列号）与 GRAI-170（GS3A3 序列号）。
 *
 * @package Mickeywaugh\Gs1\Epc
 * @license MIT
 */
class Grai extends EpcBase
{
    protected const SCHEME_NAME = 'grai';
    protected const NUMERIC_SERIAL_PATTERN = '/^[0-9]{1,12}$/';
    protected const CHARACTER_SERIAL_PATTERN = '/^[!%-?A-Z_a-z\x22]{1,16}$/';

    public function __construct(
        array $schemeParameters = ["CI" => "", "serial" => ""],
        int $tagSize = 96,
        int $filterValue = 1
    ) {
        $this->setScheme("GRAI")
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
            return $this->setError(EpcMesg::PARAM_FORMAT_ERROR, 'GRAI must be 13 digits (without AI 8003 leading zero)');
        }
        $this->clearError();
        return $this->setCI($ci)->setSerial((string)$schemeParameters['serial']);
    }

    public function getSchemeParameterFields(): array
    {
        return [
            "CI" => [
                "label" => "GRAI Asset Type (8003)",
                "description" => "13-digit GRAI: Company Prefix + Asset Type + Check Digit",
                "maxLength" => 13,
                "minLength" => 13,
                "type" => "string",
                "pattern" => "/^\d{13}$/",
                "hasCompanyPrefix" => true,
                "applicationIdentifier" => "8003",
                "example" => "1234567123453"
            ],
            "serial" => [
                "label" => "GRAI Serial Component",
                "description" => "Numeric up to 12 digits (96-bit) or GS3A3 up to 16 chars (170-bit)",
                "maxLength" => 16,
                "minLength" => 1,
                "type" => "string",
                "pattern" => $this->getSerialPatternForTagSize($this->tagSize),
                "hasCompanyPrefix" => false,
                "applicationIdentifier" => "",
                "example" => "123456789012"
            ]
        ];
    }

    public function getTagSizeOptions(): array
    {
        return [96 => "96 bits (numeric serial)", 170 => "170 bits (GS3A3 serial)"];
    }

    public function getFilterValueOptions(): array
    {
        return [0 => "All Others", 1 => "Reserved", 2 => "Reserved", 3 => "Reserved",
                4 => "Reserved", 5 => "Reserved", 6 => "Reserved", 7 => "Reserved"];
    }

    /** 计算 GRAI 13 位校验位（输入为前 12 位） */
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
        return $tagSize === 170 ? self::CHARACTER_SERIAL_PATTERN : self::NUMERIC_SERIAL_PATTERN;
    }

    protected function validateEncodeInput(): bool
    {
        if (strlen($this->CI) !== 13 || !ctype_digit($this->CI)) {
            $this->setError(EpcMesg::PARAM_FORMAT_ERROR, 'GRAI must be 13 digits');
            return false;
        }
        if (substr($this->CI, -1) !== $this->getCheckDigit(substr($this->CI, 0, 12))) {
            $this->setError(EpcMesg::PARAM_FORMAT_ERROR, 'Invalid GRAI check digit');
            return false;
        }
        if (preg_match($this->getSerialPatternForTagSize($this->tagSize), $this->serial) !== 1) {
            $this->setError(EpcMesg::PARAM_FORMAT_ERROR, 'Invalid GRAI serial component');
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
        return ['gs1companyprefix', 'assettype', 'serial'];
    }

    protected static function getItemReferenceFieldName(): string
    {
        return 'assettype';
    }

    protected static function getFieldDecimalLength(string $fieldName, int $companyPrefixLength): ?int
    {
        if ($fieldName === 'gs1companyprefix') {
            return $companyPrefixLength;
        }
        if ($fieldName === 'assettype') {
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
