<?php
$rwItm = json_decode(file_get_contents(__DIR__ . '/railway_details_29nov.json'), true);
foreach ($rwItm as $it) {
    if ($it['no_faktur'] === 'J2611290069') {
        echo json_encode($it) . "\n";
    }
}
