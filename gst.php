<?php
// Pure GST logic: no database, no HTML. Money is handled in integer paise.

const STATES = [
 '01'=>'Jammu and Kashmir','02'=>'Himachal Pradesh','03'=>'Punjab','04'=>'Chandigarh','05'=>'Uttarakhand',
 '06'=>'Haryana','07'=>'Delhi','08'=>'Rajasthan','09'=>'Uttar Pradesh','10'=>'Bihar','11'=>'Sikkim',
 '12'=>'Arunachal Pradesh','13'=>'Nagaland','14'=>'Manipur','15'=>'Mizoram','16'=>'Tripura','17'=>'Meghalaya',
 '18'=>'Assam','19'=>'West Bengal','20'=>'Jharkhand','21'=>'Odisha','22'=>'Chhattisgarh','23'=>'Madhya Pradesh',
 '24'=>'Gujarat','26'=>'Dadra and Nagar Haveli and Daman and Diu','27'=>'Maharashtra','29'=>'Karnataka',
 '30'=>'Goa','31'=>'Lakshadweep','32'=>'Kerala','33'=>'Tamil Nadu','34'=>'Puducherry',
 '35'=>'Andaman and Nicobar Islands','36'=>'Telangana','37'=>'Andhra Pradesh','38'=>'Ladakh',
];
// Union territories without a legislature levy UTGST in place of SGST.
const UTGST_STATES = ['04','26','31','35','38'];

function sgst_label(string $state): string { return in_array($state, UTGST_STATES, true) ? 'UTGST' : 'SGST'; }

function gstin_check_char(string $first14): string {
    $set = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $sum = 0;
    for ($i = 0; $i < 14; $i++) {
        $p = strpos($set, $first14[$i]) * ($i % 2 ? 2 : 1);
        $sum += intdiv($p, 36) + $p % 36;
    }
    return $set[(36 - $sum % 36) % 36];
}

function gstin_valid(string $g): bool {
    return preg_match('/^\d{2}[A-Z]{5}\d{4}[A-Z][1-9A-Z]Z[0-9A-Z]$/D', $g) === 1
        && isset(STATES[substr($g, 0, 2)])
        && gstin_check_char(substr($g, 0, 14)) === $g[14];
}

/** One invoice line. All money in and out is in paise. */
function calc_line(float $qty, int $pricePaise, float $discountPct, float $rate, bool $interState): array {
    $gross   = (int) round($qty * $pricePaise);
    $taxable = $gross - (int) round($gross * $discountPct / 100);
    $cgst = $sgst = $igst = 0;
    if ($interState) {
        $igst = (int) round($taxable * $rate / 100);
    } else {
        $cgst = $sgst = (int) round($taxable * $rate / 200);
    }
    return compact('taxable', 'cgst', 'sgst', 'igst');
}

/** Add up lines and round the payable amount to the nearest rupee. */
function calc_totals(array $lines): array {
    $t = ['taxable'=>0, 'cgst'=>0, 'sgst'=>0, 'igst'=>0];
    foreach ($lines as $l) foreach ($t as $k => $_) $t[$k] += $l[$k];
    $exact = array_sum($t);
    $t['total'] = (int) round($exact / 100) * 100;
    $t['round_off'] = $t['total'] - $exact;
    return $t;
}

/** Indian financial year, e.g. 2026-12-27 => "26-27". */
function financial_year(string $date): string {
    [$y, $m] = array_map('intval', explode('-', $date));
    $start = $m >= 4 ? $y : $y - 1;
    return sprintf('%02d-%02d', $start % 100, ($start + 1) % 100);
}

/** 12345678.5 => "1,23,45,678.50" */
function inr($amount): string {
    $neg = $amount < 0 ? '-' : '';
    [$int, $dec] = explode('.', number_format(abs((float) $amount), 2, '.', ''));
    if (strlen($int) > 3) {
        $head = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', substr($int, 0, -3));
        $int = $head . ',' . substr($int, -3);
    }
    return "$neg$int.$dec";
}

function number_words(int $n): string {
    static $a = ['', 'One','Two','Three','Four','Five','Six','Seven','Eight','Nine','Ten','Eleven','Twelve',
        'Thirteen','Fourteen','Fifteen','Sixteen','Seventeen','Eighteen','Nineteen'];
    static $b = ['', '', 'Twenty','Thirty','Forty','Fifty','Sixty','Seventy','Eighty','Ninety'];
    if ($n < 20) return $a[$n];
    if ($n < 100) return trim($b[intdiv($n, 10)] . ' ' . $a[$n % 10]);
    foreach ([10000000=>'Crore', 100000=>'Lakh', 1000=>'Thousand', 100=>'Hundred'] as $v => $w) {
        if ($n >= $v) return trim(number_words(intdiv($n, $v)) . " $w " . number_words($n % $v));
    }
    return '';
}

function amount_in_words(float $amount): string {
    $p = (int) round($amount * 100);
    $words = 'Rupees ' . (number_words(intdiv($p, 100)) ?: 'Zero');
    if ($p % 100) $words .= ' and ' . number_words($p % 100) . ' Paise';
    return $words . ' Only';
}
