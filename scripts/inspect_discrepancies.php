<?php
$accItm = json_decode(file_get_contents(__DIR__ . '/access_items_29nov.json'), true);
$rwItm  = json_decode(file_get_contents(__DIR__ . '/railway_details_29nov.json'), true);
$accHdr = json_decode(file_get_contents(__DIR__ . '/access_29nov.json'), true);
$rwHdr  = json_decode(file_get_contents(__DIR__ . '/railway_29nov.json'), true);

echo "=== ITEMS IN J00141032 ===\n";
foreach ($accItm as $it) {
    if ($it['ID_JUAL'] === 'J00141032') {
        echo json_encode($it) . "\n";
    }
}

echo "\n=== ITEMS IN J00141080 ===\n";
foreach ($accItm as $it) {
    if ($it['ID_JUAL'] === 'J00141080') {
        echo json_encode($it) . "\n";
    }
}

echo "\n=== ITEMS IN RAILWAY J2611290079 ===\n";
foreach ($rwItm as $it) {
    if ($it['no_faktur'] === 'J2611290079') {
        echo json_encode($it) . "\n";
    }
}

echo "\n=== RAILWAY J2611290022 HEADER & ITEMS ===\n";
foreach ($rwHdr as $r) {
    if ($r['no_faktur'] === 'J2611290022') echo json_encode($r) . "\n";
}
foreach ($rwItm as $it) {
    if ($it['no_faktur'] === 'J2611290022') echo json_encode($it) . "\n";
}

echo "\n=== ACCESS J00141032 HEADER ===\n";
foreach ($accHdr as $a) {
    if ($a['NoFaktur'] === 'J00141032') echo json_encode($a) . "\n";
}

echo "\n=== ACCESS J00141080 HEADER ===\n";
foreach ($accHdr as $a) {
    if ($a['NoFaktur'] === 'J00141080') echo json_encode($a) . "\n";
}
