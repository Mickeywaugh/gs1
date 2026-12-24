<?php

namespace Mickeywaugh\Gs1\Epc;

/**
 * GDTI (Global Document Type Identifier) EPC 编码类
 *
 * 按 GS1 General Specifications Release 26.0 与 EPC Tag Data Standard 实现：
 * GDTI 的 13 位数据段 = GS1 Company Prefix + Document Type + Check Digit，
 * EPC 二进制中的 doctype 字段不含校验位（12 - cpl 位）。
 * 支持 GDTI-96（数字序列号）、GDTI-174（17 位 GS3A3 字母数字序列号，R26.0），
 * 并保留 GDTI-113（TDS 1.13 旧版数字序列号）以兼容旧数据。
 *
 * @package Mickeywaugh\Gs1\Epc
 * @author Mickeywaugh <mickeywaugh@qq.com>
 * @license MIT
 */
class Gdti extends EpcBase
{
    protected const SCHEME_NAME = 'gdti';
    protected const NUMERIC_SERIAL_PATTERN = '/^[0-9]{1,17}$/';
    protected const CHARACTER_SERIAL_PATTERN = '/^[!%-?A-Z_a-z\x22]{1,17}$/';

    /**
     * @param array $schemeParameters 必须包含 'CI'(13位含校验位) 和 'serial'
     * @param int $tagSize 96（数字）、174（GS3A3 字符）或 113（旧版数字）
     * @param int $filterValue 过滤值 0-7
     */
    public function __construct(
        array $schemeParameters = ["CI" => "", "serial" => ""],
        int $tagSize = 96,
        int $filterValue = 1
    ) {
        $this->setScheme("GDTI")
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
            return $this->setError(EpcMesg::PARAM_FORMAT_ERROR, "CI must be 13 digits (company prefix + document type + check digit)");
        }

        $this->clearError();
        return $this->setCI($ci)->setSerial((string)$schemeParameters['serial']);
    }

    public function getSchemeParameterFields(): array
    {
        return [
            "CI" => [
                "label" => "GDTI (253)",
                "description" => "13-digit GDTI: Company Prefix + Document Type + Check Digit",
                "maxLength" => 13,
                "minLength" => 13,
                "type" => "string",
                "pattern" => "/^\d{13}$/",
                "message" => "Must be exactly 13 digits (Company Prefix + Document Type + Check Digit)",
                "hasCompanyPrefix" => true,
                "applicationIdentifier" => "253",
                "example" => "1234567123453"
            ],
            "serial" => [
                "label" => "Serial Number",
                "description" => "Document serial: numeric (96/113-bit) or GS3A3 up to 17 chars (174-bit)",
                "maxLength" => 17,
                "minLength" => 1,
                "type" => "string",
                "pattern" => $this->getSerialPatternForTagSize($this->tagSize),
                "message" => "Serial must be 1-17 numeric digits (96/113-bit) or 1-17 GS3A3 chars (174-bit)",
                "hasCompanyPrefix" => false,
                "applicationIdentifier" => "",
                "example" => "123456789"
            ]
        ];
    }

    public function getTagSizeOptions(): array
    {
        return [
            96 => "96 bits (numeric serial)",
            174 => "174 bits (GS3A3 alphanumeric serial, R26.0)",
            113 => "113 bits (legacy TDS 1.13 numeric serial)"
        ];
    }

    public function getFilterValueOptions(): array
    {
        return [0 => "All Others", 1 => "Reserved", 2 => "Reserved", 3 => "Reserved",
                4 => "Reserved", 5 => "Reserved", 6 => "Reserved", 7 => "Reserved"];
    }

    /** 计算 GDTI 13 位段的校验位（输入为前 12 位：GCP + document type） */
    public function getCheckDigit(string $number): string
    {
        $number = preg_replace('/\D/', '', $number);
        if (strlen($number) !== 12) {
            return '0';
        }
        return self::calculateCheckDigit($number);
    }

    protected function validateEncodeInput(): bool
    {
        if (strlen($this->CI) !== 13 || !ctype_digit($this->CI)) {
            $this->setError(EpcMesg::PARAM_FORMAT_ERROR, 'GDTI CI must be 13 digits');
            return false;
        }
        if (substr($this->CI, -1) !== $this->getCheckDigit(substr($this->CI, 0, 12))) {
            $this->setError(EpcMesg::PARAM_FORMAT_ERROR, 'Invalid GDTI check digit');
            return false;
        }
        if (preg_match($this->getSerialPatternForTagSize($this->tagSize), $this->serial) !== 1) {
            $this->setError(EpcMesg::PARAM_FORMAT_ERROR, 'Invalid GDTI serial for tag size');
            return false;
        }
        return true;
    }

    protected function getSerialPatternForTagSize(int $tagSize): string
    {
        return $tagSize === 174 ? self::CHARACTER_SERIAL_PATTERN : self::NUMERIC_SERIAL_PATTERN;
    }

    protected function getCharacterFieldPattern(string $fieldName): ?string
    {
        return self::CHARACTER_SERIAL_PATTERN;
    }

    protected function splitCI(int $companyPrefixLength): array
    {
        // GDTI 13 位 = GCP(cpl) + doctype(12-cpl) + checkdigit(1)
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
        return ['gs1companyprefix', 'doctype', 'serial'];
    }

    protected static function getItemReferenceFieldName(): string
    {
        return 'doctype';
    }

    protected static function getFieldDecimalLength(string $fieldName, int $companyPrefixLength): ?int
    {
        if ($fieldName === 'gs1companyprefix') {
            return $companyPrefixLength;
        }
        if ($fieldName === 'doctype') {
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
        if (empty($uri)) {
            $this->buildUris();
        } else {
            $this->epcURI = $uri;
        }
        return $this;
    }

    public function setTagURI(?string $tagUri = ""): static
    {
        if (empty($tagUri)) {
            $this->buildUris();
        } else {
            $this->epcTagURI = $tagUri;
        }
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
