<?php

/**
 * 从 GS1 官方 gcpprefixformatlist.xml 生成前缀索引 PHP 数组
 *
 * 用法: php tools/build-gcp-map.php
 * 当 GS1 更新官方 XML 后，重新运行本脚本即可同步索引。
 */

$xmlFile = __DIR__ . '/../src/Spec/resData/gcpprefixformatlist.xml';
$outFile = __DIR__ . '/../src/Spec/resData/gcp-prefix-map.php';

$xml = simplexml_load_file($xmlFile, 'SimpleXMLElement', LIBXML_NOCDATA);
if ($xml === false) {
    fwrite(STDERR, "Failed to load {$xmlFile}\n");
    exit(1);
}

$map = [];
foreach ($xml as $node) {
    $prefix = (string)$node->attributes()->prefix[0];
    $gcpLength = (int)$node->attributes()->gcpLength[0];
    if ($prefix === '' || $gcpLength <= 0) {
        continue;
    }
    // 键加 'p' 前缀，避免纯数字字符串键被 PHP 转为整数而丢失前导零
    $map['p' . $prefix] = $gcpLength;
}
ksort($map, SORT_STRING);

$lines = [
    '<?php',
    '',
    '/**',
    ' * GS1 公司前缀索引，由 tools/build-gcp-map.php 从 gcpprefixformatlist.xml 自动生成，请勿手工修改。',
    ' * 键为 "p" . prefix（避免纯数字键丢失前导零），值为对应的 gcpLength。',
    ' * 查询时按前缀长度从长到短依次匹配，实现最长前缀匹配。',
    ' */',
    'return [',
];
foreach ($map as $key => $gcpLength) {
    $lines[] = "    '{$key}' => {$gcpLength},";
}
$lines[] = '];';
$lines[] = '';

file_put_contents($outFile, implode("\n", $lines));
echo "Generated " . count($map) . " entries -> {$outFile}\n";
