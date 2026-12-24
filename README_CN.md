# GS1 EPC 编码解码库

[English](README.md) | 简体中文

[![PHP Version](https://img.shields.io/badge/php-%5E8.1-blue.svg)](https://php.net)
[![License](https://img.shields.io/badge/license-MIT-green.svg)](LICENSE)
[![Composer](https://img.shields.io/badge/composer-mickeywaugh%2Fgs1-orange.svg)](https://packagist.org/packages/mickeywaugh/gs1)

## 📖 简介

这是一个基于 PHP 8.1+ 开发的 GS1 EPC（电子产品代码）编码解码库，已对齐 **GS1 General Specifications Release 26.0 (R26.0)** 与 **GS1 EPC Tag Data Standard**（同时保留 TDS 1.13 旧标签布局以兼容历史数据）。

### ✨ 特性

- ✅ 支持多种 EPC 编码方案（SGTIN、GDTI、SSCC、SGLN、GRAI、GIAI）
- ✅ 完整的编码和解码功能，含 GS1 Mod-10 校验位计算与验证
- ✅ 支持多种标签大小（96、113、170、174、195、198、202 bits 等）
- ✅ 生成标准 URI 格式（Pure Identity URI、Tag URI、Raw URI）
- ✅ 二进制和十六进制输出
- ✅ 完善的错误处理机制（`encode()` / `decode()` 返回实例，通过 `hasError()` 判断）
- ✅ 面向循环批量调用优化的静态快捷方法与实例复用
- ✅ 数据驱动的模板方法架构，前缀索引与 JSON 规范静态缓存
- ✅ 详细的 PHPDoc 文档与 PHPUnit 测试套件
- ✅ PSR-4 自动加载
- ✅ MIT 开源许可

### 🎯 支持的编码方案

| 方案 | 描述 | 标签大小 |
|------|------|----------|
| **SGTIN** | Serialized Global Trade Item Number（带序列号的全球贸易项目代码） | 96, 198 bits |
| **GDTI** | Global Document Type Identifier（全球文档类型标识符） | 96, 174 bits（113 旧版） |
| **SSCC** | Serial Shipping Container Code（系列货运包装箱代码） | 96 bits |
| **SGLN** | Serialised Global Location Number（带序列号的全球位置码） | 96, 195 bits |
| **GRAI** | Global Returnable Asset Identifier（全球可回收资产标识符） | 96, 170 bits |
| **GIAI** | Global Individual Asset Identifier（全球单个资产标识符） | 96, 202 bits |

## 📦 安装

使用 Composer 安装：

```bash
composer require mickeywaugh/gs1
```

或在 `composer.json` 中添加：

```json
{
    "require": {
        "mickeywaugh/gs1": "^1.0"
    }
}
```

## 🚀 快速开始

### SGTIN 编码示例

```php
<?php

use Mickeywaugh\Gs1\Gs1;

// 创建 SGTIN 实例
$sgtin = Gs1::Sgtin([
    'companyPrefixLength' => 7,      // 公司前缀长度 (6-12)，省略时从 CI 自动推断
    'tagSize' => 96,                  // 标签大小 (96 或 198)
    'filterValue' => 1,               // 过滤值 (0-7)
    'schemeParameters' => [
        'CI' => '01234567890128',     // 14位 GTIN（含校验位）
        'serial' => '123456'          // 96位标签序列号必须为数字
    ]
]);

// 执行编码（始终返回 $sgtin 自身，通过 hasError() 判断结果）
$sgtin->encode();

if (!$sgtin->hasError()) {
    // 获取编码结果
    echo "EPC URI: " . $sgtin->getEpcUri() . "\n";
    echo "Tag URI: " . $sgtin->getEpcTagURI() . "\n";
    echo "Raw URI: " . $sgtin->getEpcRawURI() . "\n";
    echo "Binary: " . $sgtin->getEpcBinary() . "\n";
    echo "Hex: " . $sgtin->getEpcHexaDecimal() . "\n";
} else {
    echo "编码失败: " . $sgtin->getErrorMsg() . "\n";
}
```

**输出示例：**
```
EPC URI: urn:epc:id:sgtin:1234567.089012.123456
Tag URI: urn:epc:tag:sgtin-96:1.1234567.089012.123456
Raw URI: urn:epc:raw:96.x30344B5A1C56ED000001E240
Binary: 001100000011010001001011010110100001110001010110111011010000000000000000000000011110001001000000
Hex: 30344B5A1C56ED000001E240
```

### SGTIN 解码示例

```php
<?php

use Mickeywaugh\Gs1\Epc\Sgtin;

// 从十六进制字符串解码（始终返回实例，通过 hasError() 判断结果）
$hexCode = "30344B5A1C56ED000001E240";
$decoded = Sgtin::decode($hexCode);

if (!$decoded->hasError()) {
    echo "GTIN: " . $decoded->getCI() . "\n";
    echo "序列号: " . $decoded->getSerial() . "\n";
    echo "公司前缀: " . $decoded->getCompanyPrefix() . "\n";
    echo "项目参考: " . $decoded->getItemReference() . "\n";
    echo "标签大小: " . $decoded->getTagSize() . " bits\n";
    echo "过滤值: " . $decoded->getFilterValue() . "\n";
} else {
    echo "解码失败: " . $decoded->getErrorMsg() . "\n";
}
```

### GDTI 编码示例

```php
<?php

use Mickeywaugh\Gs1\Gs1;

// 创建 GDTI 实例（R26.0 GDTI-174，支持字母数字序列号）
$gdti = Gs1::Gdti([
    'companyPrefixLength' => 7,       // 公司前缀长度 (6-12)
    'tagSize' => 174,                  // 标签大小 (96 数字、174 字母数字、113 旧版数字)
    'filterValue' => 0,                // 过滤值 (0-7)
    'schemeParameters' => [
        'CI' => '1234567123453',       // 13位 GDTI（公司前缀 + 文档类型 + 校验位）
        'serial' => 'DOC-A1'           // GDTI-174：1-17 位 GS3A3 字符（GDTI-96/113 需数字）
    ]
]);

// 执行编码
$gdti->encode();

if (!$gdti->hasError()) {
    echo "EPC URI: " . $gdti->getEpcUri() . "\n";
    echo "Tag URI: " . $gdti->getEpcTagURI() . "\n";
    echo "Hex: " . $gdti->getEpcHexaDecimal() . "\n";
} else {
    echo "编码失败: " . $gdti->getErrorMsg() . "\n";
}
```

### GDTI 解码示例

```php
<?php

use Mickeywaugh\Gs1\Epc\Gdti;

// 从十六进制字符串解码
$hexCode = "2C144B5A1C607200075BCD15";
$decoded = Gdti::decode($hexCode);

if (!$decoded->hasError()) {
    echo "公司前缀: " . $decoded->getCompanyPrefix() . "\n";
    echo "文档类型: " . $decoded->getItemReference() . "\n";
    echo "序列号: " . $decoded->getSerial() . "\n";
} else {
    echo "解码失败: " . $decoded->getErrorMsg() . "\n";
}
```

### 其它方案示例（SSCC / SGLN / GRAI / GIAI）

```php
use Mickeywaugh\Gs1\Gs1;

// SSCC-96：18 位 SSCC（扩展位 + GCP + 序列号 + 校验位）
$sscc = Gs1::encodeSscc(['companyPrefixLength' => 7, 'schemeParameters' => ['CI' => '001234567890123452']]);

// SGLN-96 / 195：13 位 GLN（含校验位）+ 扩展序列号
$sgln = Gs1::encodeSgln(['companyPrefixLength' => 7, 'schemeParameters' => ['CI' => '1234567123453', 'serial' => '123456789']]);

// GRAI-96 / 170：13 位 GRAI（含校验位，不含 AI 8003 前导 0）+ 序列号
$grai = Gs1::encodeGrai(['companyPrefixLength' => 7, 'schemeParameters' => ['CI' => '1234567123453', 'serial' => '123456789012']]);

// GIAI-96 / 202：GCP + 单个资产参考（无校验位、无独立序列号）
$giai = Gs1::encodeGiai(['companyPrefixLength' => 7, 'schemeParameters' => ['CI' => '123456712345678']]);

// 通用静态编解码
$epc = Gs1::encode('sscc', ['companyPrefixLength' => 7, 'schemeParameters' => ['CI' => '001234567890123452']]);
$decoded = Gs1::decode('sscc', $epc->getEpcHexaDecimal());
```

已实现方案与标签大小：

| 方案 | 标签大小 | 输入参数 | 校验位 |
|---|---|---|---|
| SGTIN | 96 / 198 | CI(14位 GTIN), serial | GTIN 校验位 |
| GDTI | 96 / 174（113 旧版） | CI(13位), serial(96/113 数字、174 GS3A3) | GDTI 校验位 |
| SSCC | 96 | CI(18位 SSCC) | SSCC 校验位 |
| SGLN | 96 / 195 | CI(13位 GLN), serial | GLN 校验位 |
| GRAI | 96 / 170 | CI(13位), serial | GRAI 校验位 |
| GIAI | 96 / 202 | CI(13-31字符) | 无 |

## 📚 详细文档

### 通用参数说明

#### 公司前缀长度 (companyPrefixLength)
- **范围**: 6-12
- **说明**: GS1 分配给公司的唯一前缀长度；省略时依据公司前缀索引从 CI 自动推断

#### 标签大小 (tagSize)
- 按方案而异，详见上方"已实现方案与标签大小"表

#### 过滤值 (filterValue)
| 值 | 含义（SGTIN） |
|----|------|
| 0 | 其他所有 |
| 1 | POS 零售商品 |
| 2 | 运输用整箱 |
| 3 | 保留 |
| 4 | 内包装贸易项目组 |
| 5 | 保留 |
| 6 | 单元负载 |
| 7 | 产品内部组件 |

### SGTIN 参数说明

#### 方案参数 (schemeParameters)

**CI**
- 14 位 GTIN 数字字符串，包含校验位
- 示例: `"01234567890128"`

**serial (序列号)**
- 96 位标签: 数字字符串（最大 38 位二进制，约 2740 亿）
- 198 位标签: 1-20 个字符的 GS3A3 字符集字符串

### GDTI 参数说明

#### 方案参数 (schemeParameters)

**CI (Company Identifier)**
- 13 位数字字符串，结构：公司前缀 (6-12位) + 文档类型 + 校验位
- EPC 编码中的 `doctype` 字段为 `12 - 公司前缀长度` 位，不含校验位
- 示例: `"1234567123453"` (7位公司前缀 + 5位文档类型 + 1位校验位)

**serial (序列号)**
- GDTI-96 / 113（旧版）：数字字符串（分别最多 13 / 17 位）
- GDTI-174（R26.0）：1-17 位 GS3A3 字符集字符

## 🔧 高级用法

### 获取完整输出数据

```php
$output = $sgtin->getOutput();
print_r($output);
```

输出包含：`scheme`、`tagSize`、`filterValue`、`companyPrefixLength`、`companyPrefix`、`itemReference`、`serial`、`CI`、`epcURI`、`epcTagURI`、`epcRawURI`、`epcBinary`、`epcHexaDecimal`、`error`。

### 错误处理

```php
$sgtin = Gs1::Sgtin([
    'companyPrefixLength' => 7,
    'tagSize' => 96,
    'filterValue' => 1,
    'schemeParameters' => [
        'CI' => 'INVALID_GTIN',  // 无效的 GTIN
        'serial' => '123'
    ]
]);

$sgtin->encode();

if ($sgtin->hasError()) {
    echo "错误代码: " . $sgtin->getErrorCode() . "\n";
    echo "错误消息: " . $sgtin->getErrorMsg() . "\n";
}
```

### 静态快捷调用与循环优化

`encode()` / `decode()` 始终返回实例自身，通过 `hasError()` 判断结果。批量处理时可使用静态快捷方法，或复用同一实例避免重复创建：

```php
use Mickeywaugh\Gs1\Gs1;
use Mickeywaugh\Gs1\Epc\Sgtin;

// 一次静态调用完成编码/解码
$epc = Gs1::encodeSgtin(['schemeParameters' => ['CI' => '01234567890128', 'serial' => '123456']]);
if (!$epc->hasError()) {
    echo $epc->getEpcHexaDecimal();
}
$decoded = Gs1::decodeSgtin($epc->getEpcHexaDecimal());
$decoded = Gs1::decode('gdti', $hexCode);      // 按方案名分发

// 纯静态解析：只取字段数据时避免对象创建
$parsed = Sgtin::parse($hexCode);              // ['success' => bool, 'data' => [...], 'error' => [...]]

// 循环中复用实例（setSchemeParameters 会自动清除上次错误）
$sgtin = Gs1::Sgtin(['schemeParameters' => ['CI' => '01234567890128', 'serial' => '1']]);
foreach ($serials as $serial) {
    $sgtin->setSchemeParameters(['CI' => '01234567890128', 'serial' => $serial])->encode();
    if (!$sgtin->hasError()) {
        // 使用 $sgtin->getEpcHexaDecimal()
    }
}
```

### 校验位计算

```php
use Mickeywaugh\Gs1\Epc\Sgtin;

$sgtin = new Sgtin();
$checkDigit = $sgtin->getCheckDigit("0123456789012");  // 返回 "8"
$fullGtin = "0123456789012" . $checkDigit;  // "01234567890128"
```

### 获取支持的选项

```php
$sgtin = new Sgtin();

// 获取支持的公司前缀长度
$prefixLengths = $sgtin->getCompanyPrefixLengthOptions();
// [6, 7, 8, 9, 10, 11, 12]

// 获取支持的标签大小
$tagSizes = $sgtin->getTagSizeOptions();
// [96 => "96 bits", 198 => "198 bits"]

// 获取支持的过滤值
$filters = $sgtin->getFilterValueOptions();
// [0 => "All Others", 1 => "Point of Sale...", ...]
```

## 📋 更多示例

查看 `examples/` 目录获取更多示例：

- [`examples/sgtin_example.php`](examples/sgtin_example.php) - SGTIN 完整示例
- [`examples/gdti_example.php`](examples/gdti_example.php) - GDTI 完整示例

运行示例：

```bash
php examples/sgtin_example.php
php examples/gdti_example.php
```

## 🏗️ 架构设计

```
src/
├── Gs1.php              # 主入口类（工厂 + 静态快捷调用）
├── Epc/
│   ├── EpcInterface.php # EPC 接口
│   ├── EpcBase.php      # 抽象基类（encode/decode 模板方法）
│   ├── EpcMesg.php      # 错误消息管理
│   ├── Sgtin.php        # SGTIN 实现
│   ├── Gdti.php         # GDTI 实现
│   ├── Sscc.php         # SSCC 实现
│   ├── Sgln.php         # SGLN 实现
│   ├── Grai.php         # GRAI 实现
│   └── Giai.php         # GIAI 实现
└── Spec/
    ├── EpcSpec.php      # EPC 规范工具类（含静态缓存）
    └── resData/         # 规范数据文件
        ├── header-values.json
        ├── gcp-prefix-map.php  # GS1 公司前缀索引（由 tools/build-gcp-map.php 生成）
        ├── gcpprefixformatlist.xml
        ├── sgtin-96.json
        ├── sgtin-198.json
        ├── gdti-96.json
        ├── gdti-174.json
        ├── gdti-113.json
        └── ...
tools/
└── build-gcp-map.php    # 从官方 XML 重新生成前缀索引
tests/
├── EpcCodecTest.php     # PHPUnit 测试用例
└── run.php              # 零依赖测试运行器
```

### 测试

```bash
composer test          # 零依赖运行器，无需安装 phpunit
composer test:phpunit  # 已安装 phpunit 时使用
```

GS1 官方更新 `gcpprefixformatlist.xml` 后，运行 `composer build:gcp-map` 重新生成前缀索引。生产环境建议开启 OPcache 以常驻索引与 JSON 缓存。

## 🤝 贡献

欢迎提交 Issue 和 Pull Request！

1. Fork 本仓库
2. 创建特性分支 (`git checkout -b feature/AmazingFeature`)
3. 提交更改 (`git commit -m 'Add some AmazingFeature'`)
4. 推送到分支 (`git push origin feature/AmazingFeature`)
5. 开启 Pull Request

## 📄 许可证

本项目采用 MIT 许可证 - 详见 [LICENSE](LICENSE) 文件

## 👤 作者

**Mickeywaugh**
- Email: mickeywaugh@163.com
- GitHub: [@mickeywaugh](https://github.com/mickeywaugh)

## 🙏 致谢

- [GS1](https://www.gs1.org/) - 提供 EPC 标准规范
- [GS1 General Specifications Release 26.0](https://ref.gs1.org/standards/genspecs/)
- [GS1 EPC Tag Data Standard](https://www.gs1.org/standards/epc-rfid-tag-data-standard)

## 📮 联系方式

如有问题或建议，请通过以下方式联系：
- 提交 GitHub Issue
- 发送邮件至 mickeywaugh@163.com

---

**⭐ 如果这个项目对你有帮助，请给我们一个 Star！**
