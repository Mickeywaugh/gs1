<?php

namespace Mickeywaugh\Gs1;

use Mickeywaugh\Gs1\Epc\EpcBase;
use Mickeywaugh\Gs1\Epc\EpcMesg;
use Mickeywaugh\Gs1\Epc\Sgtin;
use Mickeywaugh\Gs1\Epc\Gdti;
use Mickeywaugh\Gs1\Epc\Sscc;
use Mickeywaugh\Gs1\Epc\Sgln;
use Mickeywaugh\Gs1\Epc\Grai;
use Mickeywaugh\Gs1\Epc\Giai;
use InvalidArgumentException;

/**
 * GS1 EPC编码解码库主入口类
 * 提供工厂方法与静态快捷调用，适合循环中大量编解码场景
 * @package Mickeywaugh\Gs1
 * @author Mickeywaugh <mickeywaugh@163.com>
 * @license MIT
 */
class Gs1
{
    /** 方案名 -> 类名映射 */
    public const SCHEME_CLASS_MAP = [
        'sgtin' => Sgtin::class,
        'gdti' => Gdti::class,
        'sscc' => Sscc::class,
        'sgln' => Sgln::class,
        'grai' => Grai::class,
        'giai' => Giai::class,
    ];

    /**
     * 魔术方法，支持静态调用
     *
     * @param string $method 方法名
     * @param array $arguments 参数列表
     * @return mixed
     * @throws InvalidArgumentException 当方法不存在时抛出异常
     */
    public static function __callStatic(string $method, array $arguments): mixed
    {
        if (!method_exists(self::class, $method)) {
            throw new InvalidArgumentException("Method {$method} does not exist in Gs1 class");
        }
        return self::{$method}(...$arguments);
    }

    /**
     * 通用工厂：按方案名创建实例
     */
    public static function create(string $scheme, array $arguments): EpcBase
    {
        $method = ucfirst(strtolower($scheme));
        if (!isset(self::SCHEME_CLASS_MAP[strtolower($scheme)]) || !method_exists(self::class, $method)) {
            return (new Sgtin())->setError(EpcMesg::EPC_SCHEMA_UNSUPPORT, $scheme);
        }
        return self::{$method}($arguments);
    }

    /**
     * 创建 SGTIN 实例
     * @param array $arguments companyPrefixLength, tagSize, filterValue, schemeParameters(CI, serial)
     */
    public static function Sgtin(array $arguments): Sgtin
    {
        $instance = new Sgtin(
            $arguments['schemeParameters'] ?? ['CI' => '', 'serial' => ''],
            $arguments['tagSize'] ?? 96,
            $arguments['filterValue'] ?? 1
        );
        if (isset($arguments['companyPrefixLength']) && !$instance->hasError()) {
            $instance->setCompanyPrefixLength((int)$arguments['companyPrefixLength']);
        }
        return $instance;
    }

    public static function Sgtin198(array $arguments): Sgtin
    {
        $arguments['tagSize'] = 198;
        return self::Sgtin($arguments);
    }

    /**
     * 创建 GDTI 实例
     */
    public static function Gdti(array $arguments): Gdti
    {
        $instance = new Gdti(
            $arguments['schemeParameters'] ?? ['CI' => '', 'serial' => ''],
            $arguments['tagSize'] ?? 96,
            $arguments['filterValue'] ?? 0
        );
        if (isset($arguments['companyPrefixLength']) && !$instance->hasError()) {
            $instance->setCompanyPrefixLength((int)$arguments['companyPrefixLength']);
        }
        return $instance;
    }

    /**
     * 创建 SSCC 实例
     */
    public static function Sscc(array $arguments): Sscc
    {
        $instance = new Sscc(
            $arguments['schemeParameters'] ?? ['CI' => ''],
            $arguments['tagSize'] ?? 96,
            $arguments['filterValue'] ?? 1
        );
        if (isset($arguments['companyPrefixLength']) && !$instance->hasError()) {
            $instance->setCompanyPrefixLength((int)$arguments['companyPrefixLength']);
        }
        return $instance;
    }

    /**
     * 创建 SGLN 实例
     */
    public static function Sgln(array $arguments): Sgln
    {
        $instance = new Sgln(
            $arguments['schemeParameters'] ?? ['CI' => '', 'serial' => ''],
            $arguments['tagSize'] ?? 96,
            $arguments['filterValue'] ?? 1
        );
        if (isset($arguments['companyPrefixLength']) && !$instance->hasError()) {
            $instance->setCompanyPrefixLength((int)$arguments['companyPrefixLength']);
        }
        return $instance;
    }

    /**
     * 创建 GRAI 实例
     */
    public static function Grai(array $arguments): Grai
    {
        $instance = new Grai(
            $arguments['schemeParameters'] ?? ['CI' => '', 'serial' => ''],
            $arguments['tagSize'] ?? 96,
            $arguments['filterValue'] ?? 1
        );
        if (isset($arguments['companyPrefixLength']) && !$instance->hasError()) {
            $instance->setCompanyPrefixLength((int)$arguments['companyPrefixLength']);
        }
        return $instance;
    }

    /**
     * 创建 GIAI 实例
     */
    public static function Giai(array $arguments): Giai
    {
        $instance = new Giai(
            $arguments['schemeParameters'] ?? ['CI' => ''],
            $arguments['tagSize'] ?? 96,
            $arguments['filterValue'] ?? 1
        );
        if (isset($arguments['companyPrefixLength']) && !$instance->hasError()) {
            $instance->setCompanyPrefixLength((int)$arguments['companyPrefixLength']);
        }
        return $instance;
    }

    /**
     * 静态快捷编码：一次调用完成实例创建与编码，通过 hasError() 判断结果
     */
    public static function encode(string $scheme, array $arguments): EpcBase
    {
        $method = ucfirst(strtolower($scheme));
        if (!method_exists(self::class, $method)) {
            return (new Sgtin())->setError(EpcMesg::EPC_SCHEMA_UNSUPPORT, $scheme);
        }
        return self::{$method}($arguments)->encode();
    }

    /**
     * 静态快捷解码：一次调用完成实例创建与解码，通过 hasError() 判断结果
     */
    public static function decode(string $scheme, string $epcHex): EpcBase
    {
        $class = self::SCHEME_CLASS_MAP[strtolower($scheme)] ?? null;
        if ($class === null) {
            return (new Sgtin())->setError(EpcMesg::EPC_SCHEMA_UNSUPPORT, $scheme);
        }
        return $class::decode($epcHex);
    }

    public static function encodeSgtin(array $arguments): Sgtin
    {
        return self::Sgtin($arguments)->encode();
    }

    public static function decodeSgtin(string $epcHex): Sgtin
    {
        return Sgtin::decode($epcHex);
    }

    public static function encodeGdti(array $arguments): Gdti
    {
        return self::Gdti($arguments)->encode();
    }

    public static function decodeGdti(string $epcHex): Gdti
    {
        return Gdti::decode($epcHex);
    }

    public static function encodeSscc(array $arguments): Sscc
    {
        return self::Sscc($arguments)->encode();
    }

    public static function decodeSscc(string $epcHex): Sscc
    {
        return Sscc::decode($epcHex);
    }

    public static function encodeSgln(array $arguments): Sgln
    {
        return self::Sgln($arguments)->encode();
    }

    public static function decodeSgln(string $epcHex): Sgln
    {
        return Sgln::decode($epcHex);
    }

    public static function encodeGrai(array $arguments): Grai
    {
        return self::Grai($arguments)->encode();
    }

    public static function decodeGrai(string $epcHex): Grai
    {
        return Grai::decode($epcHex);
    }

    public static function encodeGiai(array $arguments): Giai
    {
        return self::Giai($arguments)->encode();
    }

    public static function decodeGiai(string $epcHex): Giai
    {
        return Giai::decode($epcHex);
    }
}
