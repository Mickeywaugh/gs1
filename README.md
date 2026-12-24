# GS1 EPC Encoder / Decoder Library

English | [简体中文](README_CN.md)

[![PHP Version](https://img.shields.io/badge/php-%5E8.1-blue.svg)](https://php.net)
[![License](https://img.shields.io/badge/license-MIT-green.svg)](LICENSE)
[![Composer](https://img.shields.io/badge/composer-mickeywaugh%2Fgs1-orange.svg)](https://packagist.org/packages/mickeywaugh/gs1)

## 📖 Introduction

A GS1 EPC (Electronic Product Code) encoding and decoding library for PHP 8.1+, aligned with **GS1 General Specifications Release 26.0 (R26.0)** and the **GS1 EPC Tag Data Standard** (with legacy TDS 1.13 tag layouts retained for backward compatibility).

### ✨ Features

- ✅ Multiple EPC schemes (SGTIN, GDTI, SSCC, SGLN, GRAI, GIAI)
- ✅ Complete encoding and decoding with GS1 Mod-10 check digit calculation and validation
- ✅ Multiple tag sizes (96, 113, 170, 174, 195, 198, 202 bits, etc.)
- ✅ Standard URI formats (Pure Identity URI, Tag URI, Raw URI)
- ✅ Binary and hexadecimal output
- ✅ Robust error handling (`encode()` / `decode()` return the instance; check with `hasError()`)
- ✅ Static shortcuts and instance reuse optimized for batch processing in loops
- ✅ Data-driven template-method architecture with a company-prefix index and static JSON spec caching
- ✅ Detailed PHPDoc and a PHPUnit test suite
- ✅ PSR-4 autoloading
- ✅ MIT licensed

### 🎯 Supported Schemes

| Scheme | Description | Tag Sizes |
|--------|-------------|-----------|
| **SGTIN** | Serialized Global Trade Item Number | 96, 198 bits |
| **GDTI** | Global Document Type Identifier | 96, 174 bits (113 legacy) |
| **SSCC** | Serial Shipping Container Code | 96 bits |
| **SGLN** | Serialised Global Location Number | 96, 195 bits |
| **GRAI** | Global Returnable Asset Identifier | 96, 170 bits |
| **GIAI** | Global Individual Asset Identifier | 96, 202 bits |

## 📦 Installation

Install via Composer:

```bash
composer require mickeywaugh/gs1
```

Or add to your `composer.json`:

```json
{
    "require": {
        "mickeywaugh/gs1": "^1.0"
    }
}
```

## 🚀 Quick Start

### SGTIN Encoding

```php
<?php

use Mickeywaugh\Gs1\Gs1;

// Create an SGTIN instance
$sgtin = Gs1::Sgtin([
    'companyPrefixLength' => 7,      // Company prefix length (6-12); auto-inferred from CI if omitted
    'tagSize' => 96,                  // Tag size (96 or 198)
    'filterValue' => 1,               // Filter value (0-7)
    'schemeParameters' => [
        'CI' => '01234567890128',     // 14-digit GTIN (including check digit)
        'serial' => '123456'          // 96-bit tag requires a numeric serial
    ]
]);

// Encode (always returns $sgtin itself; check the result with hasError())
$sgtin->encode();

if (!$sgtin->hasError()) {
    // Retrieve the encoding results
    echo "EPC URI: " . $sgtin->getEpcUri() . "\n";
    echo "Tag URI: " . $sgtin->getEpcTagURI() . "\n";
    echo "Raw URI: " . $sgtin->getEpcRawURI() . "\n";
    echo "Binary: " . $sgtin->getEpcBinary() . "\n";
    echo "Hex: " . $sgtin->getEpcHexaDecimal() . "\n";
} else {
    echo "Encoding failed: " . $sgtin->getErrorMsg() . "\n";
}
```

**Sample output:**
```
EPC URI: urn:epc:id:sgtin:1234567.089012.123456
Tag URI: urn:epc:tag:sgtin-96:1.1234567.089012.123456
Raw URI: urn:epc:raw:96.x30344B5A1C56ED000001E240
Binary: 001100000011010001001011010110100001110001010110111011010000000000000000000000011110001001000000
Hex: 30344B5A1C56ED000001E240
```

### SGTIN Decoding

```php
<?php

use Mickeywaugh\Gs1\Epc\Sgtin;

// Decode from a hexadecimal string (always returns an instance; check with hasError())
$hexCode = "30344B5A1C56ED000001E240";
$decoded = Sgtin::decode($hexCode);

if (!$decoded->hasError()) {
    echo "GTIN: " . $decoded->getCI() . "\n";
    echo "Serial: " . $decoded->getSerial() . "\n";
    echo "Company Prefix: " . $decoded->getCompanyPrefix() . "\n";
    echo "Item Reference: " . $decoded->getItemReference() . "\n";
    echo "Tag Size: " . $decoded->getTagSize() . " bits\n";
    echo "Filter Value: " . $decoded->getFilterValue() . "\n";
} else {
    echo "Decoding failed: " . $decoded->getErrorMsg() . "\n";
}
```

### GDTI Encoding

```php
<?php

use Mickeywaugh\Gs1\Gs1;

// Create a GDTI instance (R26.0 GDTI-174 with alphanumeric serial)
$gdti = Gs1::Gdti([
    'companyPrefixLength' => 7,       // Company prefix length (6-12)
    'tagSize' => 174,                  // Tag size (96 numeric, 174 alphanumeric, 113 legacy)
    'filterValue' => 0,                // Filter value (0-7)
    'schemeParameters' => [
        'CI' => '1234567123453',       // 13-digit GDTI (company prefix + document type + check digit)
        'serial' => 'DOC-A1'           // GDTI-174: 1-17 GS3A3 chars (GDTI-96/113: numeric)
    ]
]);

// Encode
$gdti->encode();

if (!$gdti->hasError()) {
    echo "EPC URI: " . $gdti->getEpcUri() . "\n";
    echo "Tag URI: " . $gdti->getEpcTagURI() . "\n";
    echo "Hex: " . $gdti->getEpcHexaDecimal() . "\n";
} else {
    echo "Encoding failed: " . $gdti->getErrorMsg() . "\n";
}
```

### GDTI Decoding

```php
<?php

use Mickeywaugh\Gs1\Epc\Gdti;

// Decode from a hexadecimal string
$hexCode = "2C144B5A1C607200075BCD15";
$decoded = Gdti::decode($hexCode);

if (!$decoded->hasError()) {
    echo "Company Prefix: " . $decoded->getCompanyPrefix() . "\n";
    echo "Document Type: " . $decoded->getItemReference() . "\n";
    echo "Serial: " . $decoded->getSerial() . "\n";
} else {
    echo "Decoding failed: " . $decoded->getErrorMsg() . "\n";
}
```

### Other Schemes (SSCC / SGLN / GRAI / GIAI)

```php
use Mickeywaugh\Gs1\Gs1;

// SSCC-96: 18-digit SSCC (extension digit + GCP + serial reference + check digit)
$sscc = Gs1::encodeSscc(['companyPrefixLength' => 7, 'schemeParameters' => ['CI' => '001234567890123452']]);

// SGLN-96 / 195: 13-digit GLN (with check digit) + extension serial
$sgln = Gs1::encodeSgln(['companyPrefixLength' => 7, 'schemeParameters' => ['CI' => '1234567123453', 'serial' => '123456789']]);

// GRAI-96 / 170: 13-digit GRAI (with check digit, without AI 8003 leading zero) + serial
$grai = Gs1::encodeGrai(['companyPrefixLength' => 7, 'schemeParameters' => ['CI' => '1234567123453', 'serial' => '123456789012']]);

// GIAI-96 / 202: GCP + individual asset reference (no check digit, no separate serial)
$giai = Gs1::encodeGiai(['companyPrefixLength' => 7, 'schemeParameters' => ['CI' => '123456712345678']]);

// Generic static encoding / decoding
$epc = Gs1::encode('sscc', ['companyPrefixLength' => 7, 'schemeParameters' => ['CI' => '001234567890123452']]);
$decoded = Gs1::decode('sscc', $epc->getEpcHexaDecimal());
```

Implemented schemes and tag sizes:

| Scheme | Tag Sizes | Input Parameters | Check Digit |
|--------|-----------|------------------|-------------|
| SGTIN | 96 / 198 | CI (14-digit GTIN), serial | GTIN check digit |
| GDTI | 96 / 174 (113 legacy) | CI (13 digits), serial (numeric for 96/113, GS3A3 for 174) | GDTI check digit |
| SSCC | 96 | CI (18-digit SSCC) | SSCC check digit |
| SGLN | 96 / 195 | CI (13-digit GLN), serial | GLN check digit |
| GRAI | 96 / 170 | CI (13 digits), serial | GRAI check digit |
| GIAI | 96 / 202 | CI (13-31 characters) | None |

## 📚 Detailed Documentation

### Common Parameters

#### Company Prefix Length (`companyPrefixLength`)
- **Range**: 6-12
- **Description**: Length of the GS1 company prefix; auto-inferred from the company-prefix index when omitted

#### Tag Size (`tagSize`)
- Varies by scheme; see the "Implemented schemes and tag sizes" table above

#### Filter Value (`filterValue`)
| Value | Meaning (SGTIN) |
|-------|-----------------|
| 0 | All Others |
| 1 | Point of Sale (POS) Trade Item |
| 2 | Full Case for Transport |
| 3 | Reserved |
| 4 | Inner Pack Trade Item Grouping |
| 5 | Reserved |
| 6 | Unit Load |
| 7 | Component inside a product not intended for individual sale |

### SGTIN Parameters

#### Scheme Parameters (`schemeParameters`)

**CI**
- 14-digit GTIN string, including the check digit
- Example: `"01234567890128"`

**serial**
- 96-bit tag: numeric string (up to 38 bits, ~274 billion)
- 198-bit tag: 1-20 characters from the GS3A3 character set

### GDTI Parameters

#### Scheme Parameters (`schemeParameters`)

**CI (Company Identifier)**
- 13-digit string: company prefix (6-12 digits) + document type + check digit
- The EPC `doctype` field is `12 - companyPrefixLength` digits and excludes the check digit
- Example: `"1234567123453"` (7-digit company prefix + 5-digit document type + 1 check digit)

**serial**
- GDTI-96 / 113 (legacy): numeric string (up to 13 / 17 digits)
- GDTI-174 (R26.0): 1-17 characters from the GS3A3 character set

## 🔧 Advanced Usage

### Retrieving Complete Output

```php
$output = $sgtin->getOutput();
print_r($output);
```

The output includes: `scheme`, `tagSize`, `filterValue`, `companyPrefixLength`, `companyPrefix`, `itemReference`, `serial`, `CI`, `epcURI`, `epcTagURI`, `epcRawURI`, `epcBinary`, `epcHexaDecimal`, and `error`.

### Error Handling

```php
$sgtin = Gs1::Sgtin([
    'companyPrefixLength' => 7,
    'tagSize' => 96,
    'filterValue' => 1,
    'schemeParameters' => [
        'CI' => 'INVALID_GTIN',  // Invalid GTIN
        'serial' => '123'
    ]
]);

$sgtin->encode();

if ($sgtin->hasError()) {
    echo "Error code: " . $sgtin->getErrorCode() . "\n";
    echo "Error message: " . $sgtin->getErrorMsg() . "\n";
}
```

### Static Shortcuts & Loop Optimization

`encode()` / `decode()` always return the instance itself; check the result with `hasError()`. For batch processing, use static shortcuts or reuse a single instance to avoid repeated object creation:

```php
use Mickeywaugh\Gs1\Gs1;
use Mickeywaugh\Gs1\Epc\Sgtin;

// One-call static encoding / decoding
$epc = Gs1::encodeSgtin(['schemeParameters' => ['CI' => '01234567890128', 'serial' => '123456']]);
if (!$epc->hasError()) {
    echo $epc->getEpcHexaDecimal();
}
$decoded = Gs1::decodeSgtin($epc->getEpcHexaDecimal());
$decoded = Gs1::decode('gdti', $hexCode);      // Dispatch by scheme name

// Pure static parsing: avoid object creation when you only need the fields
$parsed = Sgtin::parse($hexCode);              // ['success' => bool, 'data' => [...], 'error' => [...]]

// Reuse an instance inside a loop (setSchemeParameters clears the previous error)
$sgtin = Gs1::Sgtin(['schemeParameters' => ['CI' => '01234567890128', 'serial' => '1']]);
foreach ($serials as $serial) {
    $sgtin->setSchemeParameters(['CI' => '01234567890128', 'serial' => $serial])->encode();
    if (!$sgtin->hasError()) {
        // Use $sgtin->getEpcHexaDecimal()
    }
}
```

### Check Digit Calculation

```php
use Mickeywaugh\Gs1\Epc\Sgtin;

$sgtin = new Sgtin();
$checkDigit = $sgtin->getCheckDigit("0123456789012");  // Returns "8"
$fullGtin = "0123456789012" . $checkDigit;  // "01234567890128"
```

### Listing Supported Options

```php
$sgtin = new Sgtin();

// Supported company prefix lengths
$prefixLengths = $sgtin->getCompanyPrefixLengthOptions();
// [6, 7, 8, 9, 10, 11, 12]

// Supported tag sizes
$tagSizes = $sgtin->getTagSizeOptions();
// [96 => "96 bits", 198 => "198 bits"]

// Supported filter values
$filters = $sgtin->getFilterValueOptions();
// [0 => "All Others", 1 => "Point of Sale...", ...]
```

## 📋 More Examples

See the `examples/` directory for more examples:

- [`examples/sgtin_example.php`](examples/sgtin_example.php) - Full SGTIN example
- [`examples/gdti_example.php`](examples/gdti_example.php) - Full GDTI example

Run them with:

```bash
php examples/sgtin_example.php
php examples/gdti_example.php
```

## 🏗️ Architecture

```
src/
├── Gs1.php              # Main entry point (factory + static shortcuts)
├── Epc/
│   ├── EpcInterface.php # EPC interface
│   ├── EpcBase.php      # Abstract base class (encode/decode template methods)
│   ├── EpcMesg.php      # Error message management
│   ├── Sgtin.php        # SGTIN implementation
│   ├── Gdti.php         # GDTI implementation
│   ├── Sscc.php         # SSCC implementation
│   ├── Sgln.php         # SGLN implementation
│   ├── Grai.php         # GRAI implementation
│   └── Giai.php         # GIAI implementation
└── Spec/
    ├── EpcSpec.php      # EPC specification utilities (with static caching)
    └── resData/         # Specification data files
        ├── header-values.json
        ├── gcp-prefix-map.php  # GS1 company prefix index (generated by tools/build-gcp-map.php)
        ├── gcpprefixformatlist.xml
        ├── sgtin-96.json
        ├── sgtin-198.json
        ├── gdti-96.json
        ├── gdti-174.json
        ├── gdti-113.json
        └── ...
tools/
└── build-gcp-map.php    # Regenerate the prefix index from the official XML
tests/
├── EpcCodecTest.php     # PHPUnit test cases
└── run.php              # Zero-dependency test runner
```

### Running Tests

```bash
composer test          # Zero-dependency runner, no phpunit installation required
composer test:phpunit  # When phpunit is installed
```

After GS1 updates the official `gcpprefixformatlist.xml`, run `composer build:gcp-map` to regenerate the prefix index. Enable OPcache in production so the index and JSON spec caches stay resident in memory.

## 🤝 Contributing

Issues and Pull Requests are welcome!

1. Fork the repository
2. Create a feature branch (`git checkout -b feature/AmazingFeature`)
3. Commit your changes (`git commit -m 'Add some AmazingFeature'`)
4. Push to the branch (`git push origin feature/AmazingFeature`)
5. Open a Pull Request

## 📄 License

This project is licensed under the MIT License - see the [LICENSE](LICENSE) file for details.

## 👤 Author

**Mickeywaugh**
- Email: mickeywaugh@163.com
- GitHub: [@mickeywaugh](https://github.com/mickeywaugh)

## 🙏 Acknowledgements

- [GS1](https://www.gs1.org/) - For the EPC standards
- [GS1 General Specifications Release 26.0](https://ref.gs1.org/standards/genspecs/)
- [GS1 EPC Tag Data Standard](https://www.gs1.org/standards/epc-rfid-tag-data-standard)

## 📮 Contact

For questions or suggestions, please reach out via:
- GitHub Issues
- Email: mickeywaugh@163.com

---

**⭐ If this project helps you, please give it a Star!**
