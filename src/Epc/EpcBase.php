<?php

namespace Mickeywaugh\Gs1\Epc;

use Mickeywaugh\Gs1\Epc\EpcMesg;
use Mickeywaugh\Gs1\Spec\EpcSpec;

/**
 * EPC基类 - 所有EPC编码方案的抽象基类
 * 
 * 根据GS1 EPC标签数据标准版本1.13实现
 * 提供通用的EPC编码解码功能和属性管理
 * 
 * @package Mickeywaugh\Gs1\Epc
 * @author Mickey Wu <mickey.wu@boingtech.com>
 * @license MIT
 * @abstract
 */
abstract class EpcBase implements EpcInterface
{
    /** URI前缀常量 */
    protected const URI_PREFIX = 'urn:epc:id';
    protected const BIT_ALIGNMENT = 16;

    /** 方案名，由子类覆盖 */
    protected const SCHEME_NAME = '';
    protected const TAG_PREFIX = 'urn:epc:tag';
    protected const RAW_PREFIX = 'urn:epc:raw';

    /** 支持的EPC方案 */
    public const SUPPORTED_SCHEMES = [
        "Gs1" => [
            "sgtin" => "GTIN with serial",
            "sscc" => "SSCC",
            "sgln" => "GLN with extension",
            "grai" => "GRAI with serial",
            "giai" => "GIAI",
            "gsrn" => "GSRN",
            "gsrnp" => "GSRN-P",
            "gdti" => "GDTI with serial",
            "cpi" => "CPI, serial",
            "sgcn" => "GCN with serial",
            "itip" => "ITIP with piece and total, serial"
        ],
        "Others" => [
            "gid" => "GID",
            "usdod" => "USDoD",
            "adi" => "ADI"
        ]
    ];

    // ==================== 实例属性 ====================

    /** URI前缀 */
    protected string $uriPrefix = self::URI_PREFIX;
    protected string $tagPrefix = self::TAG_PREFIX;
    protected string $rawPrefix = self::RAW_PREFIX;

    /** EPC参数选项 */
    protected array $companyPrefixLengthOptions = [6, 7, 8, 9, 10, 11, 12];
    protected array $tagSizeOptions = [
        96 => "96 bits",
        110 => "110 bits",
        113 => "113 bits",
        170 => "170 bits",
        174 => "174 bits",
        195 => "195 bits",
        198 => "198 bits",
        202 => "202 bits",
        212 => "212 bits",
        "var" => "Variable"
    ];
    protected array $filterValueOptions = [
        0 => "All Others",
        1 => "Reserved",
        2 => "Reserved",
        3 => "Reserved",
        4 => "Reserved",
        5 => "Reserved",
        6 => "Reserved",
        7 => "Reserved"
    ];

    /** EPC方案相关属性 */
    protected ?string $scheme = null;
    protected ?string $encodeScheme = null;
    protected array $schemeParameters = [];

    /** EPC参数值 */
    protected int $companyPrefixLength = 0;
    protected int $tagSize = 0;
    protected int $filterValue = 0;

    /** EPC数据字段 */
    protected string $companyPrefix = "";
    protected string $itemReference = "";
    protected string $CI = "";
    protected string $serial = "";

    /** EPC输出结果 */
    protected string $epcURI = "";
    protected string $epcTagURI = "";
    protected string $epcRawURI = "";
    protected string $epcBinary = "";
    protected string $epcHexaDecimal = "";

    /** 错误信息 */
    protected ?int $errorCode = null;
    protected ?string $errorMsg = null;

    /** 头部结构信息 */
    protected array $headerStruct = [];

    // ==================== 错误处理方法 ====================

    /**
     * 设置错误信息
     * 
     * @param int $_errorCode 错误代码
     * @param mixed ...$parameters 错误消息参数
     * @return static 始终返回自身
     */
    public function setError(int $_errorCode, ...$parameters): static
    {
        $this->errorCode = $_errorCode;
        $this->errorMsg = EpcMesg::getMessage($_errorCode, ...$parameters);
        return $this;
    }

    /**
     * 清除错误状态，便于在循环中复用同一实例
     */
    public function clearError(): static
    {
        $this->errorCode = null;
        $this->errorMsg = null;
        return $this;
    }

    /**
     * 获取错误消息
     * 
     * @return ?string 错误消息，无错误时返回null
     */
    public function getErrorMsg(): ?string
    {
        return $this->errorMsg;
    }

    /**
     * 获取错误代码
     * 
     * @return int|null 错误代码，无错误时返回null
     */
    public function getErrorCode(): ?int
    {
        return $this->errorCode;
    }

    /**
     * 检查是否有错误
     * 
     * @return bool 有错误时返回true
     */
    public function hasError(): bool
    {
        return $this->errorCode !== null;
    }

    // ==================== 方案相关方法 ====================

    /**
     * 设置EPC方案
     * 
     * @param string $scheme 方案名称，为空时从headerStruct中获取
     * @return static 返回自身
     */
    public function setScheme(?string $scheme = ""): static
    {
        if (empty($scheme)) {
            if (isset($this->headerStruct['scheme'])) {
                $scheme = $this->headerStruct['scheme'];
            } else {
                return $this->setError(EpcMesg::PARAM_MISSING, 'scheme');
            }
        }

        if (!is_string($scheme)) {
            return $this->setError(EpcMesg::PARAM_TYPE_ERROR, 'scheme');
        }

        $normalizedScheme = strtolower($scheme);
        $allSchemes = array_merge(
            array_keys(self::SUPPORTED_SCHEMES["Gs1"]),
            array_keys(self::SUPPORTED_SCHEMES["Others"])
        );

        if (!in_array($normalizedScheme, $allSchemes)) {
            return $this->setError(EpcMesg::EPC_SCHEMA_UNSUPPORT, $scheme);
        }

        $this->scheme = $normalizedScheme;
        return $this;
    }

    /**
     * 获取当前方案
     * 
     * @return ?string 方案名称
     */
    public function getScheme(): ?string
    {
        return $this->scheme;
    }

    /**
     * 设置编码方案（方案-标签大小组合）
     * 
     * @return static 返回自身以支持链式调用
     */
    public function setEncodeScheme(): static
    {
        $this->encodeScheme = $this->scheme . "-" . $this->tagSize;
        return $this;
    }

    /**
     * 获取编码方案
     * 
     * @return string|null 编码方案名称
     */
    public function getEncodeScheme(): ?string
    {
        return $this->encodeScheme;
    }

    // ==================== 公司前缀相关方法 ====================

    /**
     * 设置公司前缀长度
     * 
     * @param ?int $_companyPrefixLength 公司前缀长度，为空时从CI自动计算
     * @return static 返回自身
     */
    public function setCompanyPrefixLength(?int $_companyPrefixLength = null): static
    {
        $length = $_companyPrefixLength;
        if ($length === null) {
            // 未显式指定时，才依据 CI 从 GS1 前缀表中推断
            $length = EpcSpec::getCompanyPrefixLength($this->CI);
            if (!in_array($length, $this->getCompanyPrefixLengthOptions(), true)) {
                $length = 7;
            }
        }
        if (!in_array($length, $this->getCompanyPrefixLengthOptions(), true)) {
            return $this->setError(EpcMesg::PARAM_OUTOF_RANGE, "Company prefix length is out of range. $length");
        }

        $this->companyPrefixLength = $length;
        return $this;
    }

    /**
     * 获取公司前缀长度
     * 
     * @return int 公司前缀长度
     */
    public function getCompanyPrefixLength(): int
    {
        return $this->companyPrefixLength;
    }

    /**
     * 获取支持的公司前缀长度选项
     * 
     * @return array 公司前缀长度数组
     */
    public function getCompanyPrefixLengthOptions(): array
    {
        return $this->companyPrefixLengthOptions;
    }

    /**
     * 设置公司前缀
     * 
     * @param string $companyPrefix 公司前缀字符串
     * @return static 返回自身以支持链式调用
     */
    public function setCompanyPrefix(string $companyPrefix): static
    {
        $this->companyPrefix = $companyPrefix;
        return $this;
    }

    /**
     * 获取公司前缀
     * 
     * @return string 公司前缀字符串
     */
    public function getCompanyPrefix(): string
    {
        return $this->companyPrefix;
    }

    // ==================== CI (Control Indicator) 相关方法 ====================

    /**
     * 设置CI（控制指示符）
     * 
     * @param string $CI CI值
     * @return static 返回自身以支持链式调用
     */
    public function setCI(string $CI): static
    {
        $this->CI = $CI;
        $this->setCompanyPrefixLength();
        return $this;
    }

    /**
     * 获取CI
     * 
     * @return string CI值
     */
    public function getCI(): string
    {
        return $this->CI;
    }

    // ==================== 项目参考相关方法 ====================

    /**
     * 设置项目参考
     * 
     * @param string $itemReference 项目参考字符串
     * @return static 返回自身以支持链式调用
     */
    public function setItemReference(string $itemReference): static
    {
        $this->itemReference = $itemReference;
        return $this;
    }

    /**
     * 获取项目参考
     * 
     * @return string 项目参考字符串
     */
    public function getItemReference(): string
    {
        return $this->itemReference;
    }

    // ==================== 序列号相关方法 ====================

    /**
     * 设置序列号
     * 
     * @param string $serial 序列号字符串
     * @return static 返回自身以支持链式调用
     */
    public function setSerial(string $serial): static
    {
        $this->serial = $serial;
        return $this;
    }

    /**
     * 获取序列号
     * 
     * @return string 序列号字符串
     */
    public function getSerial(): string
    {
        return $this->serial;
    }

    // ==================== 标签大小相关方法 ====================

    /**
     * 设置标签大小
     * 
     * @param int $tagSize 标签大小（位数）
     * @return static 返回自身
     */
    public function setTagSize(int $tagSize): static
    {
        if (!array_key_exists($tagSize, $this->getTagSizeOptions())) {
            return $this->setError(EpcMesg::PARAM_OUTOF_RANGE, "Tag size is out of range. $tagSize");
        }

        $this->tagSize = $tagSize;
        return $this;
    }

    /**
     * 获取标签大小
     * 
     * @return int 标签大小（位数）
     */
    public function getTagSize(): int
    {
        return $this->tagSize;
    }

    /**
     * 获取支持的标签大小选项
     * 
     * @return array 标签大小选项数组
     */
    public function getTagSizeOptions(): array
    {
        return $this->tagSizeOptions;
    }

    // ==================== 过滤值相关方法 ====================

    /**
     * 设置过滤值
     * 
     * @param int $filterValue 过滤值
     * @return static|null 返回自身
     */
    public function setFilterValue(int $filterValue): static
    {
        if (!array_key_exists($filterValue, $this->getFilterValueOptions())) {
            return $this->setError(EpcMesg::PARAM_OUTOF_RANGE, "Filter value is out of range. $filterValue");
        }

        $this->filterValue = $filterValue;
        return $this;
    }

    /**
     * 获取过滤值
     * 
     * @return int 过滤值
     */
    public function getFilterValue(): int
    {
        return $this->filterValue;
    }

    /**
     * 获取支持的过滤值选项
     * 
     * @return array 过滤值选项数组
     */
    public function getFilterValueOptions(): array
    {
        return $this->filterValueOptions;
    }

    // ==================== 方案参数相关方法 ====================

    /**
     * 设置方案参数
     * 
     * @param array $schemeParameters 方案参数字典
     * @return static 返回自身
     */
    public function setSchemeParameters(array $schemeParameters): static
    {
        if (empty($schemeParameters)) {
            return $this->setError(EpcMesg::EPC_OPTION_MISSING, 'scheme parameters');
        }

        foreach ($schemeParameters as $key => $parameter) {
            if (empty($parameter) && $parameter !== 0 && $parameter !== '0') {
                return $this->setError(EpcMesg::EPC_OPTION_SHOULD_NOT_EMPTY, $key);
            }
        }

        $this->schemeParameters = $schemeParameters;
        return $this;
    }

    /**
     * 获取方案参数
     * 
     * @return array 方案参数字典
     */
    public function getSchemeParameters(): array
    {
        return $this->schemeParameters;
    }

    // ==================== EPC输出相关方法 ====================

    /**
     * 设置EPC十六进制值
     * 
     * @param string $epcHexaDecimal 十六进制字符串
     * @return static 返回自身
     */
    public function setEpcHexaDecimal(string $epcHexaDecimal): static
    {
        if (empty($epcHexaDecimal)) {
            return $this->setError(EpcMesg::PARAM_SHOULD_NOT_EMPTY, "epcHexaDecimal");
        }

        if (!EpcSpec::isHexChars($epcHexaDecimal)) {
            return $this->setError(EpcMesg::EPC_HEX_FORMAT_ERROR);
        }

        $this->epcHexaDecimal = strtoupper($epcHexaDecimal);
        return $this;
    }

    /**
     * 获取EPC十六进制值
     * 
     * @return string 十六进制字符串
     */
    public function getEpcHexaDecimal(): string
    {
        return $this->epcHexaDecimal;
    }

    /**
     * 设置EPC二进制值
     * 
     * @param string $epcBinary 二进制字符串
     * @return static 返回自身以支持链式调用
     */
    public function setEpcBinary(string $epcBinary): static
    {
        $this->epcBinary = $epcBinary;
        return $this;
    }

    /**
     * 获取EPC二进制值
     * 
     * @return string 二进制字符串
     */
    public function getEpcBinary(): string
    {
        return $this->epcBinary;
    }

    /**
     * 设置EPC URI
     * 
     * @param string $epcURI EPC URI字符串
     * @return static 返回自身以支持链式调用
     */
    public function setEpcURI(string $epcURI): static
    {
        $this->epcURI = $epcURI;
        return $this;
    }

    /**
     * 获取EPC URI
     * 
     * @return string EPC URI字符串
     */
    public function getEpcUri(): string
    {
        return $this->epcURI;
    }

    /**
     * 设置EPC Tag URI
     * 
     * @param string $epcTagURI EPC Tag URI字符串
     * @return static 返回自身以支持链式调用
     */
    public function setEpcTagURI(string $epcTagURI): static
    {
        $this->epcTagURI = $epcTagURI;
        return $this;
    }

    /**
     * 获取EPC Tag URI
     * 
     * @return string EPC Tag URI字符串
     */
    public function getEpcTagURI(): string
    {
        return $this->epcTagURI;
    }

    /**
     * 设置EPC Raw URI
     * 
     * @param string $epcRawURI EPC Raw URI字符串
     * @return static 返回自身以支持链式调用
     */
    public function setEpcRawURI(string $epcRawURI): static
    {
        $this->epcRawURI = $epcRawURI;
        return $this;
    }

    /**
     * 获取EPC Raw URI
     * 
     * @return string EPC Raw URI字符串
     */
    public function getEpcRawURI(): string
    {
        return $this->epcRawURI;
    }

    // ==================== 头部结构相关方法 ====================

    /**
     * 设置头部结构
     * 
     * @param string $headerValue 头部十六进制值
     * @return static 返回自身
     */
    public function setHeaderStruct(string $headerValue): static
    {
        if (empty($headerValue)) {
            return $this->setError(EpcMesg::PARAM_SHOULD_NOT_EMPTY, "headerValue");
        }

        $this->headerStruct = EpcSpec::getHeaderValues($headerValue);
        return $this;
    }

    /**
     * 获取头部结构
     * 
     * @return array 头部结构数组
     */
    public function getHeaderStruct(): array
    {
        return $this->headerStruct;
    }

    // ==================== EPC标准配置相关方法 ====================

    /**
     * 获取EPC标准配置
     * 
     * @param string $nodeName 节点名称（BINARY、PURE_IDENTITY等）
     * @return array 标准配置数组
     */
    public function getEpcStandard(string $nodeName): array
    {
        if (empty($nodeName) || empty($this->scheme) || $this->tagSize === 0) {
            return [];
        }

        $nodeName = strtoupper($nodeName);
        return EpcSpec::getDataStandard($this->scheme . '-' . $this->tagSize)[$nodeName] ?? [];
    }

    // ==================== 编码/解码模板方法 ====================

    /**
     * 编码模板方法：始终返回 $this，调用方通过 hasError() 判断结果
     */
    final public function encode(): static
    {
        if ($this->hasError()) {
            return $this;
        }

        if (!$this->validateEncodeInput()) {
            return $this;
        }

        $companyPrefixLength = $this->resolveCompanyPrefixLength();
        if ($companyPrefixLength === null) {
            return $this;
        }

        $standard = $this->getEpcStandard('BINARY');
        if (empty($standard) || !isset($standard['option'][$companyPrefixLength])) {
            return $this->setError(EpcMesg::EPC_STANDARD_ERROR, "{$this->scheme}-{$this->tagSize}");
        }
        $option = $standard['option'][$companyPrefixLength];
        $fields = $option['field'];

        [$companyPrefix, $itemReference] = $this->splitCI($companyPrefixLength);
        $this->companyPrefixLength = $companyPrefixLength;
        $this->companyPrefix = $companyPrefix;
        $this->itemReference = $itemReference;

        $binary = $standard['prefixMatch']
            . str_pad(decbin($this->filterValue), (int)$fields['filter']['bitLength'], '0', STR_PAD_LEFT)
            . $option['filter'];

        foreach (static::getBinaryFieldOrder() as $fieldName) {
            $fieldDef = $fields[$fieldName] ?? [];
            $bitLength = (int)($fieldDef['bitLength'] ?? 0);
            if ($bitLength <= 0) {
                return $this->setError(EpcMesg::EPC_STANDARD_ERROR, "Field {$fieldName}");
            }
            $encoded = $this->encodeField($fieldName, $bitLength, $fieldDef);
            if ($encoded === null) {
                return $this;
            }
            $binary .= $encoded;
        }

        $storageLength = self::alignedBitLength($this->tagSize);
        if (strlen($binary) > $storageLength) {
            return $this->setError(EpcMesg::EPC_BINARY_LENGTH_ERROR);
        }
        $binary = str_pad($binary, $storageLength, '0', STR_PAD_RIGHT);

        $this->epcBinary = $binary;
        $this->epcHexaDecimal = EpcSpec::numberBaseConvert($binary, 2, 16);
        $this->encodeScheme = $this->scheme . '-' . $this->tagSize;
        $this->buildUris();

        return $this;
    }

    /**
     * 解码模板方法：始终返回 $this（新实例），调用方通过 hasError() 判断结果
     */
    final public static function decode(string $epcHexString): static
    {
        $instance = new static();
        $instance->clearError();
        $result = static::parse($epcHexString);
        if (!$result['success']) {
            return $instance->setError($result['error']['code'], ...$result['error']['params']);
        }

        $d = $result['data'];
        $instance->scheme = static::SCHEME_NAME;
        $instance->tagSize = $d['tagSize'];
        $instance->filterValue = $d['filterValue'];
        $instance->companyPrefixLength = $d['companyPrefixLength'];
        $instance->companyPrefix = $d['companyPrefix'];
        $instance->itemReference = $d['itemReference'];
        $instance->serial = $d['serial'];
        $instance->CI = $d['CI'];
        $instance->epcBinary = $d['epcBinary'];
        $instance->epcHexaDecimal = $d['epcHexaDecimal'];
        $instance->headerStruct = $d['headerStruct'];
        $instance->schemeParameters = ['CI' => $d['CI'], 'serial' => $d['serial']];
        $instance->encodeScheme = $instance->scheme . '-' . $instance->tagSize;
        $instance->buildUris();

        return $instance;
    }

    /**
     * 纯静态解码入口：返回结构化数组，循环大量解码时可避免对象创建开销
     *
     * @return array{success: bool, data?: array, error?: array{code: int, params: array}}
     */
    final public static function parse(string $epcHex): array
    {
        $fail = static fn(int $code, ...$params): array => [
            'success' => false,
            'error' => ['code' => $code, 'params' => $params],
        ];

        if ($epcHex === '' || !EpcSpec::isHexChars($epcHex) || strlen($epcHex) % 2 !== 0) {
            return $fail(EpcMesg::EPC_HEX_FORMAT_ERROR);
        }
        $epcHex = strtoupper($epcHex);

        $headerStruct = EpcSpec::getHeaderValues(substr($epcHex, 0, 2));
        if (empty($headerStruct) || ($headerStruct['scheme'] ?? '') !== static::SCHEME_NAME) {
            return $fail(EpcMesg::EPC_HEADER_ERROR);
        }

        $tagSize = (int)$headerStruct['tagSize'];
        $storageLength = self::alignedBitLength($tagSize);
        $binary = EpcSpec::numberBaseConvert($epcHex, 16, 2);
        if (strlen($binary) > $storageLength) {
            return $fail(EpcMesg::EPC_BINARY_LENGTH_ERROR);
        }
        $binary = str_pad($binary, $storageLength, '0', STR_PAD_LEFT);

        // 16 位对齐填充位必须全为 0
        if (strpos(substr($binary, $tagSize), '1') !== false) {
            return $fail(EpcMesg::EPC_BINARY_FORMAT_ERROR);
        }
        $logicalBinary = substr($binary, 0, $tagSize);

        $standard = EpcSpec::getDataStandard(static::SCHEME_NAME . '-' . $tagSize)['BINARY'] ?? [];
        if (empty($standard)) {
            return $fail(EpcMesg::EPC_STANDARD_ERROR);
        }

        $filterBin = substr($logicalBinary, 8, 3);
        $partitionBin = substr($logicalBinary, 11, 3);

        $segmentTable = null;
        foreach ($standard['option'] as $val) {
            if ($val['filter'] === $partitionBin) {
                $segmentTable = $val;
                break;
            }
        }
        if ($segmentTable === null) {
            return $fail(EpcMesg::EPC_BINARY_FORMAT_ERROR);
        }

        $fields = $segmentTable['field'];
        $cpl = (int)$segmentTable['optionKey'];
        $offset = 14;
        $values = [];
        foreach (static::getBinaryFieldOrder() as $fieldName) {
            $fieldDef = $fields[$fieldName] ?? [];
            $bitLength = (int)($fieldDef['bitLength'] ?? 0);
            if ($bitLength <= 0) {
                return $fail(EpcMesg::EPC_STANDARD_ERROR);
            }
            $segment = substr($logicalBinary, $offset, $bitLength);
            $offset += $bitLength;

            if (static::isCharacterField($fieldName, $fieldDef)) {
                $value = EpcSpec::decodingString($segment);
                if (!static::validateDecodedField($fieldName, $value)) {
                    return $fail(EpcMesg::EPC_BINARY_FORMAT_ERROR);
                }
            } else {
                $decimals = static::getFieldDecimalLength($fieldName, $cpl);
                if ($decimals === 0) {
                    // 0 位数字字段（如 cpl=12 时的 doctype/locationref），对应位必须全为 0
                    if (strpos($segment, '1') !== false) {
                        return $fail(EpcMesg::EPC_BINARY_FORMAT_ERROR);
                    }
                    $value = '';
                } else {
                    $value = (string)bindec($segment);
                    if ($decimals !== null) {
                        $value = str_pad($value, $decimals, '0', STR_PAD_LEFT);
                    }
                }
            }
            $values[$fieldName] = $value;
        }

        $companyPrefix = $values['gs1companyprefix'];
        $itemReference = $values[static::getItemReferenceFieldName()] ?? '';
        $serial = $values['serial'] ?? '';
        $ci = static::buildCI($companyPrefix, $itemReference);
        if ($ci === null) {
            return $fail(EpcMesg::EPC_BINARY_FORMAT_ERROR);
        }

        return [
            'success' => true,
            'data' => [
                'tagSize' => $tagSize,
                'filterValue' => bindec($filterBin),
                'companyPrefixLength' => (int)$segmentTable['optionKey'],
                'companyPrefix' => $companyPrefix,
                'itemReference' => $itemReference,
                'serial' => $serial,
                'CI' => $ci,
                'epcBinary' => $binary,
                'epcHexaDecimal' => $epcHex,
                'headerStruct' => $headerStruct,
            ],
        ];
    }

    // ==================== 模板方法钩子（子类实现）====================

    abstract protected function validateEncodeInput(): bool;

    /** @return array{0: string, 1: string} [companyPrefix, itemReference] */
    abstract protected function splitCI(int $companyPrefixLength): array;

    abstract protected static function buildCI(string $companyPrefix, string $itemReference): ?string;

    /** @return string[] 除 filter/partition 外的二进制字段顺序 */
    abstract protected static function getBinaryFieldOrder(): array;

    abstract protected static function getItemReferenceFieldName(): string;

    /** 字段是否为字符编码（7-bit GS3A3），默认依据 JSON 的 bitPadDir=RIGHT */
    protected static function isCharacterField(string $fieldName, array $fieldDef): bool
    {
        return ($fieldDef['bitPadDir'] ?? 'LEFT') === 'RIGHT';
    }

    /** 数字字段解码时应补齐的十进制长度，null 表示不补齐（按原值） */
    protected static function getFieldDecimalLength(string $fieldName, int $companyPrefixLength): ?int
    {
        if ($fieldName === 'gs1companyprefix') {
            return $companyPrefixLength;
        }
        return null;
    }

    /** 编码时取字段值，子类可覆盖以支持多字段方案 */
    protected function getFieldValue(string $fieldName): ?string
    {
        return match ($fieldName) {
            'gs1companyprefix' => $this->companyPrefix,
            'serial' => $this->serial,
            default => $this->itemReference,
        };
    }

    /** 字符字段的校验正则 */
    protected function getCharacterFieldPattern(string $fieldName): ?string
    {
        return $this->getSchemeParameterFields()['serial']['pattern'] ?? null;
    }

    protected static function validateDecodedField(string $fieldName, string $value): bool
    {
        return $value !== '';
    }

    protected function resolveCompanyPrefixLength(): ?int
    {
        $length = $this->companyPrefixLength;
        if ($length <= 0) {
            $length = EpcSpec::getCompanyPrefixLength($this->CI);
        }
        if (!in_array($length, $this->getCompanyPrefixLengthOptions(), true)) {
            $this->setError(EpcMesg::PARAM_OUTOF_RANGE, "Company prefix length is out of range. $length");
            return null;
        }
        return $length;
    }

    protected function encodeField(string $fieldName, int $bitLength, array $fieldDef): ?string
    {
        $value = $this->getFieldValue($fieldName);
        if ($value === null) {
            $this->setError(EpcMesg::EPC_STANDARD_ERROR, "Field {$fieldName}");
            return null;
        }

        // 0 位数字字段（如 cpl=12 时的 doctype/locationref）：与解码端一致，输出 bitLength 个 0 位
        if (static::getFieldDecimalLength($fieldName, $this->companyPrefixLength) === 0 && $value === '') {
            return str_repeat('0', $bitLength);
        }

        if (static::isCharacterField($fieldName, $fieldDef)) {
            $pattern = $this->getCharacterFieldPattern($fieldName);
            if ($pattern === null || preg_match($pattern, $value) !== 1) {
                $this->setError(EpcMesg::PARAM_FORMAT_ERROR, "Invalid value for {$fieldName}");
                return null;
            }
            $bin = EpcSpec::encodingString($value);
            if (strlen($bin) > $bitLength) {
                $this->setError(EpcMesg::PARAM_FORMAT_ERROR, "{$fieldName} exceeds tag capacity");
                return null;
            }
            return str_pad($bin, $bitLength, '0', STR_PAD_RIGHT);
        }

        if (!EpcSpec::isNumericComponent($value) || !self::isDecimalWithinBits($value, $bitLength)) {
            $this->setError(EpcMesg::PARAM_FORMAT_ERROR, "Field {$fieldName} value '{$value}' does not fit in {$bitLength} bits");
            return null;
        }
        return str_pad(decbin((int)$value), $bitLength, '0', STR_PAD_LEFT);
    }

    /** Pure Identity / Tag URI 的字段分段（已做 URI 转义），子类可覆盖 */
    protected function getUriSegments(): array
    {
        return [$this->companyPrefix, $this->itemReference, self::encodeSerialForUri($this->serial)];
    }

    protected function buildUris(): void
    {
        $segments = $this->getUriSegments();
        $identity = implode('.', $segments);
        $this->epcURI = sprintf(
            '%s:%s:%s',
            $this->uriPrefix,
            strtolower($this->scheme),
            $identity
        );
        $this->epcTagURI = sprintf(
            '%s:%s-%d:%d.%s',
            $this->tagPrefix,
            strtolower($this->scheme),
            $this->tagSize,
            $this->filterValue,
            $identity
        );
        // GS1 TDS Raw URI: urn:epc:raw:<bitcount>.x<hex>，bitcount 为 16 位对齐后的实际位数
        $bitCount = strlen($this->epcBinary);
        $hexLength = (int)ceil($bitCount / 4);
        $this->epcRawURI = sprintf(
            '%s:%d.x%s',
            $this->rawPrefix,
            $bitCount,
            str_pad($this->epcHexaDecimal, $hexLength, '0', STR_PAD_LEFT)
        );
    }

    protected static function encodeSerialForUri(string $serial): string
    {
        $uri = '';
        $len = strlen($serial);
        for ($i = 0; $i < $len; $i++) {
            $uri .= preg_match('/^[0-9A-Za-z_.~-]$/', $serial[$i])
                ? $serial[$i]
                : strtoupper(rawurlencode($serial[$i]));
        }
        return $uri;
    }

    protected static function alignedBitLength(int $tagSize): int
    {
        return (int)(ceil($tagSize / self::BIT_ALIGNMENT) * self::BIT_ALIGNMENT);
    }

    /**
     * GS1 7.9.1 标准 Mod-10 校验位：自最左位起权重 3,1,3,1... 交替，
     * 求和后取“大于等于和的最小 10 的倍数”与和之差。
     * 适用于所有含校验位的定长数字数据结构（GTIN、GDTI、GLN、GRAI、SSCC 等）。
     */
    protected static function calculateCheckDigit(string $number): string
    {
        $digits = preg_replace('/\D/', '', $number);
        $sum = 0;
        $len = strlen($digits);
        for ($i = 0; $i < $len; $i++) {
            $sum += ($i % 2 === 0) ? (int)$digits[$i] * 3 : (int)$digits[$i];
        }
        return (string)((10 - ($sum % 10)) % 10);
    }

    protected static function isDecimalWithinBits(string $digits, int $bits): bool
    {
        static $maxCache = [];
        $digits = ltrim($digits, '0');
        if ($digits === '') {
            return true;
        }
        if (!isset($maxCache[$bits])) {
            $max = '0';
            for ($i = 0; $i < $bits; $i++) {
                $carry = 1;
                $next = '';
                for ($j = strlen($max) - 1; $j >= 0; $j--) {
                    $v = (int)$max[$j] * 2 + $carry;
                    $next = ($v % 10) . $next;
                    $carry = intdiv($v, 10);
                }
                $max = ($carry > 0 ? $carry : '') . $next;
            }
            $maxCache[$bits] = $max;
        }
        $max = $maxCache[$bits];
        return strlen($digits) < strlen($max)
            || (strlen($digits) === strlen($max) && strcmp($digits, $max) <= 0);
    }

    // ==================== 工具方法 ====================

    /**
     * 获取校验位（不同方案有不同的实现）
     *
     * @param string $number 需要计算校验位的数字字符串
     * @return string 校验位字符
     * @abstract
     */
    abstract public function getCheckDigit(string $number): string;

    /**
     * 获取输出数据数组
     * 
     * @return array 包含所有EPC相关数据的关联数组
     */
    public function getOutput(): array
    {
        return [
            "scheme" => [
                "name" => $this->scheme,
                "parameters" => $this->schemeParameters
            ],
            "tagSize" => $this->tagSize,
            "filterValue" => $this->filterValue,
            "companyPrefixLength" => $this->companyPrefixLength,
            "companyPrefix" => $this->companyPrefix,
            "itemReference" => $this->itemReference,
            "serial" => $this->serial,
            "CI" => $this->CI,
            "epcURI" => $this->epcURI,
            "epcTagURI" => $this->epcTagURI,
            "epcRawURI" => $this->epcRawURI,
            "epcBinary" => $this->epcBinary,
            "epcHexaDecimal" => $this->epcHexaDecimal,
            "error" => [
                "code" => $this->errorCode,
                "message" => $this->errorMsg
            ]
        ];
    }

    /**
     * 转换为字符串表示
     * 
     * @return string 格式化的EPC信息字符串
     */
    public function __toString(): string
    {
        $output = $this->getOutput();
        return json_encode($output, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    }
}
