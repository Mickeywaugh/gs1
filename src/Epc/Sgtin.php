<?php

namespace Mickeywaugh\Gs1\Epc;

use Mickeywaugh\Gs1\Epc\EpcBase;
use Mickeywaugh\Gs1\Epc\EpcMesg;

/**
 * SGTIN (Serialized Global Trade Item Number) EPC编码类
 *
 * 实现GS1标准下带序列号的贸易项目标识编码
 * 支持96位和198位标签格式
 *
 * @package Mickeywaugh\Gs1\Epc
 * @author Mickeywaugh <mickeywaugh@qq.com>
 * @license MIT
 * @link https://www.gs1.org/standards/epc-rfid-tag-data-standard
 */
class Sgtin extends EpcBase
{
    protected const SCHEME_NAME = 'sgtin';
    protected const SERIAL_PATTERN = '/^[!%-?A-Z_a-z\x22]{1,20}$/';

    /**
     * 构造函数
     * @param array $schemeParameters 方案参数，必须包含'CI'(GTIN)和'serial'(序列号)
     * @param int $tagSize 标签大小，96或198位，默认96
     * @param int $filterValue 过滤值，0-7，默认1（POS零售商品）
     */
    public function __construct(
        array $schemeParameters = ["CI" => "", "serial" => ""],
        int $tagSize = 96,
        int $filterValue = 1
    ) {
        $this->setScheme("SGTIN")
            ->setSchemeParameters($schemeParameters)
            ->setTagSize($tagSize)
            ->setFilterValue($filterValue);
    }

    /**
     * 设置并验证方案参数
     *
     * @param array $schemeParameters 包含'CI'和'serial'的关联数组
     * @return static 返回自身
     */
    public function setSchemeParameters(array $schemeParameters): static
    {
        $requiredParams = ["CI", "serial"];

        foreach ($requiredParams as $param) {
            if (!array_key_exists($param, $schemeParameters)) {
                return $this->setError(EpcMesg::EPC_OPTION_MISSING, $param);
            }

            if (empty($schemeParameters[$param]) && $schemeParameters[$param] !== 0 && $schemeParameters[$param] !== '0') {
                return $this->setError(EpcMesg::EPC_OPTION_SHOULD_NOT_EMPTY, $param);
            }
        }

        // 验证GTIN格式（14位数字）
        $ci = (string)$schemeParameters['CI'];
        if (!preg_match('/^\d{14}$/', $ci)) {
            return $this->setError(EpcMesg::PARAM_FORMAT_ERROR, "CI (GTIN must be 14 digits)");
        }

        $this->clearError();
        return $this->setCI($ci)->setSerial((string)$schemeParameters['serial']);
    }

    /**
     * 获取方案参数字段定义
     * @return array 字段定义数组
     */
    public function getSchemeParameterFields(): array
    {
        return [
            "CI" => [
                "label" => "GTIN (01)",
                "description" => "Global Trade Item Number with check digit",
                "maxLength" => 14,
                "minLength" => 14,
                "type" => "string",
                "pattern" => "/^\d{14}$/",
                "message" => "GTIN must be exactly 14 digits",
                "hasCompanyPrefix" => true,
                "applicationIdentifier" => "01",
                "example" => "01234567890128"
            ],
            "serial" => [
                "label" => "Serial Number (21)",
                "description" => "Serial number for item identification",
                "maxLength" => 20,
                "minLength" => 1,
                "type" => "string",
                "pattern" => self::SERIAL_PATTERN,
                "message" => "Serial must be 1-20 characters (alphanumeric and special chars)",
                "hasCompanyPrefix" => false,
                "applicationIdentifier" => "21",
                "example" => "ABC123"
            ]
        ];
    }

    /**
     * 获取支持的标签大小选项
     *
     * @return array 标签大小选项
     */
    public function getTagSizeOptions(): array
    {
        return [
            96 => "96 bits (fixed serial length)",
            198 => "198 bits (variable serial length)"
        ];
    }

    /**
     * 获取支持的过滤值选项
     *
     * @return array 过滤值选项
     */
    public function getFilterValueOptions(): array
    {
        return [
            0 => "All Others",
            1 => "Point of Sale (POS) Trade Item",
            2 => "Full Case for Transport",
            3 => "Reserved",
            4 => "Inner Pack Trade Item Grouping",
            5 => "Reserved",
            6 => "Unit Load",
            7 => "Component inside a product not intended for individual sale"
        ];
    }

    /**
     * 计算GTIN校验位
     * 使用模10算法计算最后一位校验位
     * @param string $number 13位GTIN数字字符串（不含校验位）
     * @return string 校验位数字（0-9）
     */
    public function getCheckDigit(string $number): string
    {
        $number = preg_replace('/\D/', '', $number);
        if (strlen($number) !== 13) {
            return '0';
        }
        return self::calculateCheckDigit($number);
    }

    protected function validateEncodeInput(): bool
    {
        if (strlen($this->CI) !== 14 || !ctype_digit($this->CI)) {
            $this->setError(EpcMesg::PARAM_FORMAT_ERROR, 'GTIN must be 14 digits');
            return false;
        }

        if (substr($this->CI, -1) !== $this->getCheckDigit(substr($this->CI, 0, 13))) {
            $this->setError(EpcMesg::PARAM_FORMAT_ERROR, 'Invalid GTIN check digit');
            return false;
        }

        if (preg_match(self::SERIAL_PATTERN, $this->serial) !== 1) {
            $this->setError(EpcMesg::PARAM_FORMAT_ERROR, 'Invalid serial number');
            return false;
        }

        if ($this->tagSize === 96 && !ctype_digit($this->serial)) {
            $this->setError(EpcMesg::PARAM_FORMAT_ERROR, '96-bit SGTIN requires a numeric serial number');
            return false;
        }

        return true;
    }

    protected function splitCI(int $companyPrefixLength): array
    {
        // GTIN结构: 指示符(1位) + 公司前缀(cpl) + 项目参考 + 校验位(1位)
        $companyPrefix = substr($this->CI, 1, $companyPrefixLength);
        $itemReference = substr($this->CI, 0, 1) . substr($this->CI, $companyPrefixLength + 1, -1);
        return [$companyPrefix, $itemReference];
    }

    protected static function buildCI(string $companyPrefix, string $itemReference): ?string
    {
        if ($itemReference === '') {
            return null;
        }
        $gtinWithoutCheck = substr($itemReference, 0, 1) . $companyPrefix . substr($itemReference, 1);
        if (strlen($gtinWithoutCheck) !== 13 || !ctype_digit($gtinWithoutCheck)) {
            return null;
        }

        $sum = 0;
        for ($i = 0; $i < 13; $i++) {
            $sum += ($i % 2 === 0) ? (int)$gtinWithoutCheck[$i] * 3 : (int)$gtinWithoutCheck[$i];
        }
        return $gtinWithoutCheck . ((10 - ($sum % 10)) % 10);
    }

    protected static function getBinaryFieldOrder(): array
    {
        return ['gs1companyprefix', 'itemref', 'serial'];
    }

    protected static function getItemReferenceFieldName(): string
    {
        return 'itemref';
    }

    protected static function getFieldDecimalLength(string $fieldName, int $companyPrefixLength): ?int
    {
        if ($fieldName === 'gs1companyprefix') {
            return $companyPrefixLength;
        }
        if ($fieldName === 'itemref') {
            return 13 - $companyPrefixLength;
        }
        return null;
    }

    protected static function validateDecodedField(string $fieldName, string $value): bool
    {
        return preg_match(self::SERIAL_PATTERN, $value) === 1;
    }

    /**
     * 设置EPC URI（用于解码后重建）
     *
     * @param string|null $uri URI字符串，为空时自动生成
     * @return static 返回自身以支持链式调用
     */
    public function setURI(?string $uri = ""): static
    {
        if (empty($uri)) {
            $this->buildUris();
        } else {
            $this->epcURI = $uri;
        }
        return $this;
    }

    /**
     * 设置EPC Tag URI（用于解码后重建）
     *
     * @param string|null $tagUri Tag URI字符串，为空时自动生成
     * @return static 返回自身以支持链式调用
     */
    public function setTagURI(?string $tagUri = ""): static
    {
        if (empty($tagUri)) {
            $this->buildUris();
        } else {
            $this->epcTagURI = $tagUri;
        }
        return $this;
    }

    /**
     * 设置EPC Raw URI（用于解码后重建）
     *
     * @param string $rawUri Raw URI字符串
     * @return static 返回自身以支持链式调用
     */
    public function setRawURI(string $rawUri): static
    {
        $this->epcRawURI = $rawUri;
        return $this;
    }

    /**
     * 设置十六进制值（别名方法，用于向后兼容）
     *
     * @param string $epcHex 十六进制字符串
     * @return static 返回自身以支持链式调用
     */
    public function setHexaDecimal(string $epcHex): static
    {
        return $this->setEpcHexaDecimal($epcHex);
    }
}
