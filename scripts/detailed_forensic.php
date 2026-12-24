<?php
$acc = json_decode(file_get_contents(__DIR__ . '/access_29nov.json'), true);
$rw = json_decode(file_get_contents(__DIR__ . '/railway_29nov.json'), true);

echo "Total Access: " . count($acc) . " tx, Total: Rp " . number_format(array_sum(array_column($acc, 'TOTAL')), 0, ',', '.') . "\n";
echo "Total Railway: " . count($rw) . " tx, Total: Rp " . number_format(array_sum(array_column($rw, 'grand_total')), 0, ',', '.') . "\n";

echo "\n--- ACCESS FIRST 5 ---\n";
for ($i = 0; $i < min(5, count($acc)); $i++) {
    echo json_encode($acc[$i]) . "\n";
}

echo "\n--- RAILWAY FIRST 5 ---\n";
for ($i = 0; $i < min(5, count($rw)); $i++) {
    echo json_encode($rw[$i]) . "\n";
}
