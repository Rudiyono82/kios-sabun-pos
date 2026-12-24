<?php
$html = file_get_contents('https://kios-sabun-parfum.up.railway.app/pos/cetak-struk/J2611290051');
preg_match('/<title>(.*?)<\/title>/i', $html, $m);
echo "Title: " . ($m[1] ?? 'None') . "\n";
echo substr($html, 0, 500) . "\n";

