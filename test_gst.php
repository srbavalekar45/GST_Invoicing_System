<?php
require __DIR__.'/../lib/gst.php';
$fail = 0; $n = 0;
function check($name, $got, $want) { global $fail, $n; $n++; if ($got !== $want) { $fail++; echo "FAIL $name: got ".var_export($got,true)." want ".var_export($want,true)."\n"; } }
// 2 laptops at 45,000, 5% discount, 18%, same state: taxable 85,500; CGST = SGST = 7,695
check('intra', calc_line(2, 4500000, 5, 18, false), ['taxable'=>8550000,'cgst'=>769500,'sgst'=>769500,'igst'=>0]);
check('inter', calc_line(2, 4500000, 5, 18, true), ['taxable'=>8550000,'cgst'=>0,'sgst'=>0,'igst'=>1539000]);
$t = calc_totals([calc_line(1, 10010, 0, 5, false)]);   // 100.10 + 2.50 + 2.50 = 105.10
check('total', $t['total'], 10500); check('round off', $t['round_off'], -10);
check('fy march', financial_year('2026-03-31'), '25-26'); check('fy april', financial_year('2026-04-01'), '26-27');
check('indian commas', inr(12345678.5), '1,23,45,678.50');
check('words', amount_in_words(123456.50), 'Rupees One Lakh Twenty Three Thousand Four Hundred Fifty Six and Fifty Paise Only');
$g = '27BBBBB1111B1Z'; $full = $g . gstin_check_char($g);
check('gstin ok', gstin_valid($full), true);
check('gstin bad checksum', gstin_valid($g . ($full[14] === 'A' ? 'B' : 'A')), false);
check('gstin published example', gstin_valid('27AAPFU0939F1ZV'), true);
check('utgst', sgst_label('04'), 'UTGST');
echo ($n - $fail) . "/$n passed\n"; exit($fail ? 1 : 0);
