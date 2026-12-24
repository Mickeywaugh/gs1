<?php

namespace Mickeywaugh\Gs1\Epc;

use Mickeywaugh\Gs1\Spec\EpcSpec;

/**
 * GIAI (Global Individual Asset Identifier) EPC 编码类
 *
 * GIAI = GCP(cpl) + individual asset reference，无校验位，无独立序列号。
 * 支持 GIAI-96（数字资产参考）与 GIAI-202（GS3A3 字符资产参考）。
 *
 * @package Mickeywaugh\Gs1\Epc
 * @license MIT
 */
class Giai extends EpcBase
{
    protected const SCHEME_NAME = 'giai';
    protected const NUMERIC_REF_PATTERN = '/^[0-9]{1,19}$/';
    protected const CHARACTER_REF_PATTERN = '/^[!%-?A-Z_a-z\x22]{1,24}$/';

    public function __construct(
        array $schemeParameters = ["CI" => ""],
        int $tagSize = 96,
        int $filterValue = 1
    ) {
        $this->setScheme("GIAI")
            ->setSchemeParameters($schemeParameters)
            ->setTagSize($tagSize)
            ->setFilterValue($filterValue);
    }

    public function setSchemeParameters(array $schemeParameters): static
    {
        if (!array_key_exists('CI', $schemeParameters)) {
            return $this->setError(EpcMesg::EPC_OPTION_MISSING, 'CI');
        }
        $ci = (string)$schemeParameters['CI'];
        if (strlen($ci) < 13 || strlen($ci) > 31) {
            return $this->setError(EpcMesg::PARAM_FORMAT_ERROR, 'GIAI CI must be 13-31 characters');
        }
        $this->clearError();
        return $this->setCI($ci);
    }

    public function getSchemeParameterFields(): array
    {
        return [
            "CI" => [
                "label" => "GIAI (8004)",
                "description" => "Company Prefix + Individual Asset Reference (no check digit)",
                "maxLength" => 25,
                "minLength" => 13,
                "type" => "string",
                "pattern" => "/^[0-9][!%-?A-Z_a-z\x22]{12,30}$/",
                "hasCompanyPrefix" => true,
                "applicationIdentifier" => "8004",
                "example" => "123456712345678"
            ]
        ];
    }

    public function getTagSizeOptions(): array
    {
        return [96 => "96 bits (numeric reference)", 202 => "202 bits (GS3A3 reference)"];
    }

    public function getFilterValueOptions(): array
    {
        return [0 => "All Others", 1 => "Reserved", 2 => "Reserved", 3 => "Reserved",
                4 => "Reserved", 5 => "Reserved", 6 => "Reserved", 7 => "Reserved"];
    }

    /** GIAI 无校验位 */
    public function getCheckDigit(string $number): string
    {
        return '';
    }

    protected function getRefPatternForTagSize(int $tagSize): string
    {
        return $tagSize === 202 ? self::CHARACTER_REF_PATTERN : self::NUMERIC_REF_PATTERN;
    }

    protected function validateEncodeInput(): bool
    {
        $cpl = $this->companyPrefixLength > 0
            ? $this->companyPrefixLength
            : EpcSpec::getCompanyPrefixLength($this->CI);
        if (strlen($this->CI) < $cpl + 1 || strlen($this->CI) > $cpl + ($this->tagSize === 202 ? 24 : 19)) {
            $this->setError(EpcMesg::PARAM_FORMAT_ERROR, 'GIAI CI length out of range for tag size');
            return false;
        }
        $prefix = substr($this->CI, 0, $cpl);
        $ref = substr($this->CI, $cpl);
        if (!ctype_digit($prefix) || preg_match($this->getRefPatternForTagSize($this->tagSize), $ref) !== 1) {
            $this->setError(EpcMesg::PARAM_FORMAT_ERROR, 'Invalid GIAI individual asset reference');
            return false;
        }
        return true;
    }

    protected function getCharacterFieldPattern(string $fieldName): ?string
    {
        return self::CHARACTER_REF_PATTERN;
    }

    protected function splitCI(int $companyPrefixLength): array
    {
        return [
            substr($this->CI, 0, $companyPrefixLength),
            substr($this->CI, $companyPrefixLength)
        ];
    }

    protected static function buildCI(string $companyPrefix, string $itemReference): ?string
    {
        if ($itemReference === '') {
            return null;
        }
        return $companyPrefix . $itemReference;
    }

    protected static function getBinaryFieldOrder(): array
    {
        return ['gs1companyprefix', 'indassetref'];
    }

    protected static function getItemReferenceFieldName(): string
    {
        return 'indassetref';
    }

    protected static function getFieldDecimalLength(string $fieldName, int $companyPrefixLength): ?int
    {
        return $fieldName === 'gs1companyprefix' ? $companyPrefixLength : null;
    }

    protected static function validateDecodedField(string $fieldName, string $value): bool
    {
        return preg_match(self::CHARACTER_REF_PATTERN, $value) === 1;
    }

    protected function getUriSegments(): array
    {
        return [$this->companyPrefix, $this->itemReference];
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
