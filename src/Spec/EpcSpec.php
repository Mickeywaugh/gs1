<?php

namespace Mickeywaugh\Gs1\Spec;

/**
 * Description:
 * 获取指定规则的EPC编码属性相关的约束
 * class for get the range of specified scheme EPC coding options 
 *
 * According to specification Gs1 EPC Tag Data Standard release 1.13.
 * 
 * Author: Mickey Wu <Mickey dot Wu at boingtech dot com>
 * Copyright (c) 2024- Boing Technologies Ltd.  All rights reserved.
 */


class EpcSpec
{
    public static string $nonZeroDigit = "123456789";
    public static string $digit = "0123456789";
    public static string $upperAlpha = "ABCDEFGHIJKLMNOPQRSTUVWXYZ";
    public static string $lowerAlpha = "abcdefghijklmnopqrstuvwxyz";
    public static string $otherAlpha = "!'()*+,-.:;=_";
    public static string $hexChar = "0123456789ABCDEFabcdef";
    public static string $upperHexChar = "0123456789ABCDEF";
    public static string $escape = "%FF";
    public static string $gs3A3Char = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz!\'()*+,-.:;=_';
    public static string $cpRefChar = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ-%2F%23';

    // 将正则表达式存储为静态属性以避免每次调用时重新编译
    public static string $regUpperAlpha = '/^[A-Z]*$/';
    public static string $regLowerAlpha = '/^[a-z]*$/';
    public static string $regOtherAlpha = "/^[!'\(\)\*\+,-\.:=_\x5C]*$/";
    public static string $regHexChar = '/^[0-9A-Fa-f]*$/';
    public static string $regUpperHexChar = '/^[0-9A-F]*$/';
    public static string $regEscape = '/^%[0-9A-Fa-f]{2}*$/';
    public static string $regZeroComponent = "0";
    public static string $regNumericComponent = '/^[0-9]*$/';
    public static string $regNonZeroComponent = '/^[1-9]*$/';
    public static string $regPaddedNumericComponent = '/^[0-9]+$/';
    public static string $regPaddedNumericComponentOrEmpty = '/^[0-9]*$/';
    public static string $regHexComponent = "/^[0-9A-F]*$/";
    public static string $regHexComponentOrEmpty = "/^[0-9A-F*]*$/";
    public static string $regGS3A3Component = '/^[0-9A-Za-z!%-?]*$/';
    public static string $regCPRefComponent = '/^[0-9A-Za-z!%-?\%2F\%23]*$/';


    public static array $mapHexChar = [
        '21' => '!',
        '22' => '"',
        '25' => '%',
        '26' => '&',
        '27' => '\'',
        '28' => '(',
        '29' => ')',
        '2A' => '*',
        '2B' => '+',
        '2C' => ',',
        '2D' => '-',
        '2E' => '.',
        '2F' => '/',
        '30' => '0',
        '31' => '1',
        '32' => '2',
        '33' => '3',
        '34' => '4',
        '35' => '5',
        '36' => '6',
        '37' => '7',
        '38' => '8',
        '39' => '9',
        '3A' => ':',
        '3B' => ';',
        '3C' => '<',
        '3D' => '=',
        '3E' => '>',
        '3F' => '?',
        '41' => 'A',
        '42' => 'B',
        '43' => 'C',
        '44' => 'D',
        '45' => 'E',
        '46' => 'F',
        '47' => 'G',
        '48' => 'H',
        '49' => 'I',
        '4A' => 'J',
        '4B' => 'K',
        '4C' => 'L',
        '4D' => 'M',
        '4E' => 'N',
        '4F' => 'O',
        '50' => 'P',
        '51' => 'Q',
        '52' => 'R',
        '53' => 'S',
        '54' => 'T',
        '55' => 'U',
        '56' => 'V',
        '57' => 'W',
        '58' => 'X',
        '59' => 'Y',
        '5A' => 'Z',
        '5F' => '_',
        '61' => 'a',
        '62' => 'b',
        '63' => 'c',
        '64' => 'd',
        '65' => 'e',
        '66' => 'f',
        '67' => 'g',
        '68' => 'h',
        '69' => 'i',
        '6A' => 'j',
        '6B' => 'k',
        '6C' => 'l',
        '6D' => 'm',
        '6E' => 'n',
        '6F' => 'o',
        '70' => 'p',
        '71' => 'q',
        '72' => 'r',
        '73' => 's',
        '74' => 't',
        '75' => 'u',
        '76' => 'v',
        '77' => 'w',
        '78' => 'x',
        '79' => 'y',
        '7A' => 'z',
    ];

    public static array $LEGACYAI = [
        'sgtin' => '01',
        'sscc' => '00',
        'sgln' => '414',
        'grai' => '8003',
        'giai' => '8004',
        'gsrn' => '8018',
        'gsrnp' => '8017',
        'gdti' => '253',
        'cpi' => '8010',
        'sgcn' => '255',
        'itip' => '8006',
    ];

    // 通用辅助方法，用于简化布尔返回的正则匹配
    private static function matchRegex(string $string, string $regex): bool
    {
        if ($string === '') return false;
        return preg_match($regex, $string) > 0;
    }

    public static function isPaddedNumericComponent(string $string, bool $allowEmpty = false): bool
    {
        if ($string === '') {
            return $allowEmpty;
        }
        $regex = $allowEmpty ? self::$regPaddedNumericComponentOrEmpty : self::$regPaddedNumericComponent;
        return self::matchRegex($string, $regex);
    }

    public static function isNumericComponent(string $string, bool $nonZero = false): bool
    {
        $regex = $nonZero ? self::$regNonZeroComponent : self::$regNumericComponent;
        return self::matchRegex($string, $regex);
    }


    public static function isHexChars(string $string): bool
    {
        return self::matchRegex($string, self::$regHexChar);
    }

    public static function isHexComponent(string $string, bool $allowEmpty = false): bool
    {
        if ($string === '') {
            return $allowEmpty;
        }
        $regex = $allowEmpty ? self::$regHexComponentOrEmpty : self::$regHexComponent;
        return self::matchRegex($string, $regex);
    }

    public static function isGS3A3Component(string $string): bool
    {
        return self::matchRegex($string, self::$regGS3A3Component);
    }

    public static function isCPRefComponent(string $string): bool
    {
        return self::matchRegex($string, self::$regCPRefComponent);
    }


    /*
     * @param binary The binary number to be transfer;
     * @return string The ascii character string;
     */
    public static function bin2Char(string $binString): string
    {
        $retChars = "";
        $len = strlen($binString);
        // split the binary string into 7-bit binary strings
        for ($i = 0; $i < $len; $i += 7) {
            $strBin = substr($binString, $i, 7);
            $retChars .= chr(bindec($strBin));
        }
        return $retChars;
    }

    // encode char string to binary string
    public static function char2Bin(string $chars): string
    {
        $binString = "";
        $len = strlen($chars);
        for ($i = 0; $i < $len; $i++) {
            // convert hexadecimal value to 7-bit binary string
            $binString .= str_pad(decbin(ord($chars[$i])), 7, '0', STR_PAD_LEFT);
        }
        return $binString;
    }

    public static function char2hex(string $char): string
    {
        if ($char === '') return $char;
        return strtoupper(dechex(ord($char)));
    }

    public static function hex2char(string $hex): ?string
    {
        return self::$mapHexChar[$hex] ?? null;
    }

    //string
    public static function hex2symbol(): array
    {

        $hexArr = [
            '21' => '!',
            '22' => '"',
            '25' => '%',
            '26' => '&',
            '27' => '\'',
            '28' => '(',
            '29' => ')',
            '2A' => '*',
            '2B' => '+',
            '2C' => ',',
            '2D' => '-',
            '2E' => '.',
            '2F' => '/',
            '30' => '0',
            '31' => '1',
            '32' => '2',
            '33' => '3',
            '34' => '4',
            '35' => '5',
            '36' => '6',
            '37' => '7',
            '38' => '8',
            '39' => '9',
            '3A' => ':',
            '3B' => ';',
            '3C' => '<',
            '3D' => '=',
            '3E' => '>',
            '3F' => '?',
            '41' => 'A',
            '42' => 'B',
            '43' => 'C',
            '44' => 'D',
            '45' => 'E',
            '46' => 'F',
            '47' => 'G',
            '48' => 'H',
            '49' => 'I',
            '4A' => 'J',
            '4B' => 'K',
            '4C' => 'L',
            '4D' => 'M',
            '4E' => 'N',
            '4F' => 'O',
            '50' => 'P',
            '51' => 'Q',
            '52' => 'R',
            '53' => 'S',
            '54' => 'T',
            '55' => 'U',
            '56' => 'V',
            '57' => 'W',
            '58' => 'X',
            '59' => 'Y',
            '5A' => 'Z',
            '5F' => '_',
            '61' => 'a',
            '62' => 'b',
            '63' => 'c',
            '64' => 'd',
            '65' => 'e',
            '66' => 'f',
            '67' => 'g',
            '68' => 'h',
            '69' => 'i',
            '6A' => 'j',
            '6B' => 'k',
            '6C' => 'l',
            '6D' => 'm',
            '6E' => 'n',
            '6F' => 'o',
            '70' => 'p',
            '71' => 'q',
            '72' => 'r',
            '73' => 's',
            '74' => 't',
            '75' => 'u',
            '76' => 'v',
            '77' => 'w',
            '78' => 'x',
            '79' => 'y',
            '7A' => 'z',
        ];
        return $hexArr;
    }

    /**
     * 编码 transfer character string to binary string
     * @param string $string The source string to be transfer;
     * @return string The binary string;
     */
    public static function encodingString(string $string): string
    {
        return self::char2Bin($string);
    }

    /**
     *解码, transfer binary string to character string
     * @param string $binString The binary string to be transfer;
     * @return string The character string;
     */
    public static function decodingString(string $binString): string
    {
        $retString = '';
        $len = strlen($binString);
        for ($i = 0; $i < $len; $i += 7) {
            $bin = substr($binString, $i, 7);
            $hex = strtoupper(str_pad(dechex(bindec($bin)), 2, '0', STR_PAD_LEFT));
            $char = self::$mapHexChar[$hex] ?? null;
            if ($char !== null) {
                $retString .= $char;
            }
        }
        return $retString;
    }


    /**
     * @param string $number The source number to be transfer;
     * @param int $fromBase Source number system;
     * @param int $toBase Target number system;
     */
    public static function numberBaseConvert(string $number, int $fromBase, int $toBase): string
    {
        $number = strtolower($number);
        $digits = '0123456789abcdefghijklmnopqrstuvwxyz';
        $length = strlen($number);
        $result = '';

        $nibbles = array();
        for ($i = 0; $i < $length; ++$i) {
            $nibbles[$i] = strpos($digits, $number[$i]);
        }
        do {
            $value = 0;
            $newlen = 0;
            for ($i = 0; $i < $length; ++$i) {
                $value = $value * $fromBase + $nibbles[$i];
                if ($value >= $toBase) {
                    $nibbles[$newlen++] = (int)($value / $toBase);
                    $value %= $toBase;
                } else if ($newlen > 0) {
                    $nibbles[$newlen++] = 0;
                }
            }
            $length = $newlen;
            $result = $digits[$value] . $result;
        } while ($newlen != 0);
        return strtoupper($result);
    }

    /**
     * @param string $string The string to be transfer;
     * @return string The ascii character string;
     */
    public static function uri2Char(string $string): string
    {
        return urldecode($string);
    }

    public static function dod2Bin(string $dodString): string
    {
        $binString = decbin(ord($dodString));
        return substr($binString, -6);
    }

    public static function stringElement2Uri(string $string): string
    {
        $i = 0;
        $uri = '';
        while ($i < strlen($string)) {
            $str = substr($string, $i, 1);
            $uri .= self::uri2symbol($str);
            $i += 1;
        }
        return $uri;
    }

    public static function getLEGACYAI(): array
    {
        return self::$LEGACYAI;
    }

    //6-bit
    public static function uri2symbol(string $string): string
    {
        $regStr = "/^[0-9a-fA-F-]$/";
        $regHex = "/^[\#\"\%\&\/\<\>\?]$/";
        if (preg_match($regStr, $string)) {
            return $string;
        }
        if (preg_match($regHex, $string)) {
            return "%" . dechex(ord($string));
        }
        return "";
    }

    /**
     * @param string $epcScheme The EPC scheme full name;
     */
    public static function getDataStandard(string $epcScheme): array
    {
        static $cache = [];
        $key = strtolower($epcScheme);
        if (array_key_exists($key, $cache)) {
            return $cache[$key];
        }

        $jsonFile = __DIR__ . "/resData/{$key}.json";
        $data = [];
        if (is_file($jsonFile)) {
            $decoded = json_decode((string)file_get_contents($jsonFile), true);
            if (is_array($decoded)) {
                $data = $decoded;
            }
        }
        return $cache[$key] = $data;
    }

    /**
     * @param string $header epc header value in Hexadecimal string;
     * @return array
     */
    public static function getHeaderValues(string $header): ?array
    {
        static $cache = null;
        if ($cache === null) {
            $jsonFile = __DIR__ . '/resData/header-values.json';
            $decoded = is_file($jsonFile) ? json_decode((string)file_get_contents($jsonFile), true) : [];
            $cache = is_array($decoded) ? $decoded : [];
        }
        return $cache[$header] ?? [];
    }

    /**
     * @param string $CI The GTIN/UPC value;
     * @return int The company prefix length, default value is 7;
     */
    public static function getCompanyPrefixLength(string $ci): int
    {
        static $prefixMap = null;
        $defaultLength = 7;
        if ($ci === '') {
            return $defaultLength;
        }

        if ($prefixMap === null) {
            $mapFile = __DIR__ . '/resData/gcp-prefix-map.php';
            $prefixMap = is_file($mapFile) ? require $mapFile : [];
        }

        // 按前缀长度从长到短做哈希查找（最长前缀匹配，O(1)）
        if ($prefixMap !== []) {
            $maxLen = min(strlen($ci), 12);
            for ($len = $maxLen; $len >= 3; $len--) {
                $key = 'p' . substr($ci, 0, $len);
                if (isset($prefixMap[$key])) {
                    return $prefixMap[$key];
                }
            }
            return $defaultLength;
        }

        // 索引缺失时回退到直接解析 XML
        return self::getCompanyPrefixLengthFromXml($ci, $defaultLength);
    }

    private static function getCompanyPrefixLengthFromXml(string $ci, int $defaultLength): int
    {
        $GCPFile = __DIR__ . '/resData/gcpprefixformatlist.xml';
        if (!is_file($GCPFile)) {
            return $defaultLength;
        }
        $xml = simplexml_load_file($GCPFile, 'SimpleXMLElement', LIBXML_NOCDATA);
        if ($xml === false) {
            return $defaultLength;
        }

        $bestPrefixLen = -1;
        $bestGcpLength = $defaultLength;
        foreach ($xml as $node) {
            $prefix = (string)$node->attributes()->prefix[0];
            if ($prefix === '' || strpos($ci, $prefix) !== 0) {
                continue;
            }
            $prefixLen = strlen($prefix);
            if ($prefixLen > $bestPrefixLen) {
                $bestPrefixLen = $prefixLen;
                $bestGcpLength = (int)$node->attributes()->gcpLength[0];
            }
        }
        return $bestGcpLength;
    }
}
