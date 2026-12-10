<?php

/**
 * Kiểm tra độ bao phủ test từ file Clover (đặc tả mục 8.4: app/Services từ 70%).
 *
 *   php scripts/coverage-check.php build/coverage.xml 70 [thư mục=app/Services]
 *
 * In tỷ lệ dòng được chạy qua của từng file trong thư mục và tổng; thoát mã 1 nếu dưới ngưỡng.
 */
[$script, $file, $min, $dir] = $argv + [null, 'build/coverage.xml', '70', 'app/Services'];

if (! is_file($file)) {
    fwrite(STDERR, "Không thấy file coverage: {$file}\n");
    exit(2);
}

$xml = simplexml_load_file($file);
$needle = '/'.trim(str_replace('\\', '/', $dir), '/').'/';
$total = $covered = 0;
$rows = [];

foreach ($xml->xpath('//file') as $node) {
    $path = str_replace('\\', '/', (string) $node['name']);
    if (! str_contains($path, $needle)) {
        continue;
    }
    $metrics = $node->metrics;
    $statements = (int) $metrics['statements'];
    $hit = (int) $metrics['coveredstatements'];
    $total += $statements;
    $covered += $hit;
    $rows[] = sprintf('  %-40s %6.1f%%  (%d/%d)', basename($path), $statements ? $hit / $statements * 100 : 100, $hit, $statements);
}

$percent = $total ? $covered / $total * 100 : 0;
echo "Độ bao phủ {$dir}:\n".implode("\n", $rows)."\n";
printf("Tổng: %.1f%% (%d/%d dòng lệnh), ngưỡng %s%%\n", $percent, $covered, $total, $min);

exit($percent + 1e-9 >= (float) $min ? 0 : 1);
