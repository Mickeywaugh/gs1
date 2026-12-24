<?php

namespace Mickeywaugh\Gs1\Epc;

/**
 * SSCC (Serial Shipping Container Code) EPC 编码类
 *
 * SSCC 18 位 = 扩展位(1) + GCP(cpl) + 序列号剩余 + 校验位(1)。
 * EPC 的 serialref 字段 = 扩展位 + 序列号剩余（17 - cpl 位，不含校验位）。
 * 支持 SSCC-96。
 *
 * @package Mickeywaugh\Gs1\Epc
 * @license MIT
 */
class Sscc extends EpcBase
{
    protected const SCHEME_NAME = 'sscc';

    public function __construct(
        array $schemeParameters = ["CI" => ""],
        int $tagSize = 96,
        int $filterValue = 1
    ) {
        $this->setScheme("SSCC")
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
        if (!preg_match('/^\d{18}$/', $ci)) {
            return $this->setError(EpcMesg::PARAM_FORMAT_ERROR, 'SSCC must be 18 digits');
        }
        $this->clearError();
        return $this->setCI($ci);
    }

    public function getSchemeParameterFields(): array
    {
        return [
            "CI" => [
                "label" => "SSCC (00)",
                "description" => "18-digit SSCC: extension digit + Company Prefix + serial reference + check digit",
                "maxLength" => 18,
                "minLength" => 18,
                "type" => "string",
                "pattern" => "/^\d{18}$/",
                "hasCompanyPrefix" => true,
                "applicationIdentifier" => "00",
                "example" => "001234567890123456"
            ]
        ];
    }

    public function getTagSizeOptions(): array
    {
        return [96 => "96 bits"];
    }

    public function getFilterValueOptions(): array
    {
        return [0 => "All Others", 1 => "Reserved", 2 => "Reserved", 3 => "Reserved",
                4 => "Reserved", 5 => "Reserved", 6 => "Reserved", 7 => "Reserved"];
    }

    /** 计算 SSCC 18 位校验位（输入为前 17 位） */
    public function getCheckDigit(string $number): string
    {
        $number = preg_replace('/\D/', '', $number);
        if (strlen($number) !== 17) {
            return '0';
        }
        return self::calculateCheckDigit($number);
    }

    protected function validateEncodeInput(): bool
    {
        if (strlen($this->CI) !== 18 || !ctype_digit($this->CI)) {
            $this->setError(EpcMesg::PARAM_FORMAT_ERROR, 'SSCC must be 18 digits');
            return false;
        }
        if (substr($this->CI, -1) !== $this->getCheckDigit(substr($this->CI, 0, 17))) {
            $this->setError(EpcMesg::PARAM_FORMAT_ERROR, 'Invalid SSCC check digit');
            return false;
        }
        return true;
    }

    protected function splitCI(int $companyPrefixLength): array
    {
        // CI = extension(1) + GCP(cpl) + serialref remainder + checkdigit(1)
        $companyPrefix = substr($this->CI, 1, $companyPrefixLength);
        $serialRef = substr($this->CI, 0, 1) . substr($this->CI, $companyPrefixLength + 1, -1);
        return [$companyPrefix, $serialRef];
    }

    protected static function buildCI(string $companyPrefix, string $itemReference): ?string
    {
        // itemReference = serialref = extension + remainder
        $base = substr($itemReference, 0, 1) . $companyPrefix . substr($itemReference, 1);
        if (strlen($base) !== 17 || !ctype_digit($base)) {
            return null;
        }
        return $base . self::calculateCheckDigit($base);
    }

    protected static function getBinaryFieldOrder(): array
    {
        return ['gs1companyprefix', 'serialref'];
    }

    protected static function getItemReferenceFieldName(): string
    {
        return 'serialref';
    }

    protected static function getFieldDecimalLength(string $fieldName, int $companyPrefixLength): ?int
    {
        if ($fieldName === 'gs1companyprefix') {
            return $companyPrefixLength;
        }
        if ($fieldName === 'serialref') {
            return 17 - $companyPrefixLength;
        }
        return null;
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
