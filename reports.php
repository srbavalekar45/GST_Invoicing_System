<?php
require __DIR__.'/../lib/app.php'; require __DIR__.'/../lib/layout.php';
date_default_timezone_set('Asia/Kolkata');
$month = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/D', $_GET['month'] ?? '') ? $_GET['month'] : date('Y-m');
$w = "i.cancelled=0 AND DATE_FORMAT(i.inv_date,'%Y-%m')=?";
$slab = q("SELECT it.rate, SUM(it.taxable) taxable, SUM(it.cgst) cgst, SUM(it.sgst) sgst, SUM(it.igst) igst FROM invoice_items it JOIN invoices i ON i.id=it.invoice_id WHERE $w GROUP BY it.rate ORDER BY it.rate", [$month])->fetchAll();
$hsn  = q("SELECT it.hsn, it.unit, it.rate, SUM(it.qty) qty, SUM(it.taxable) taxable, SUM(it.cgst+it.sgst+it.igst) tax FROM invoice_items it JOIN invoices i ON i.id=it.invoice_id WHERE $w GROUP BY it.hsn,it.unit,it.rate ORDER BY it.hsn", [$month])->fetchAll();
$type = q("SELECT IF(cust_gstin IS NULL,'B2C','B2B') kind, COUNT(*) n, SUM(taxable) taxable, SUM(cgst+sgst+igst) tax FROM invoices i WHERE $w GROUP BY kind", [$month])->fetchAll();
if (($_GET['export'] ?? '') === 'csv') {
    header('Content-Type: text/csv'); header("Content-Disposition: attachment; filename=gst-$month.csv");
    $out = fopen('php://output', 'w'); fputcsv($out, ['GST rate','Taxable','CGST','SGST/UTGST','IGST'], ',', '"', '');
    foreach ($slab as $r) fputcsv($out, $r, ',', '"', '');
    exit;
}
$taxable = array_sum(array_column($slab,'taxable'));
$tax = array_sum(array_column($slab,'cgst')) + array_sum(array_column($slab,'sgst')) + array_sum(array_column($slab,'igst'));
page_start('GST report'); ?>
<form class="box"><input type="month" name="month" value="<?= h($month) ?>"><button>Show</button> <a class="btn" href="?month=<?= h($month) ?>&export=csv">Export CSV</a></form>
<div class="cards"><div>Taxable sales<b>₹<?= inr($taxable) ?></b></div><div>Output GST<b>₹<?= inr($tax) ?></b></div><div>Effective GST rate<b><?= $taxable ? number_format($tax/$taxable*100, 2) : '0.00' ?>%</b></div></div>
<h3>By slab</h3><table><tr><th>Rate</th><th class="r">Taxable</th><th class="r">CGST</th><th class="r">SGST/UTGST</th><th class="r">IGST</th></tr>
<?php foreach ($slab as $r): ?><tr><td><?= (float)$r['rate'] ?>%</td><td class="r"><?= inr($r['taxable']) ?></td><td class="r"><?= inr($r['cgst']) ?></td><td class="r"><?= inr($r['sgst']) ?></td><td class="r"><?= inr($r['igst']) ?></td></tr><?php endforeach ?></table>
<h3>HSN/SAC summary</h3><table><tr><th>HSN/SAC</th><th>Unit</th><th class="r">Rate</th><th class="r">Qty</th><th class="r">Taxable</th><th class="r">Tax</th></tr>
<?php foreach ($hsn as $r): ?><tr><td><?= h($r['hsn']) ?></td><td><?= h($r['unit']) ?></td><td class="r"><?= (float)$r['rate'] ?>%</td><td class="r"><?= (float)$r['qty'] ?></td><td class="r"><?= inr($r['taxable']) ?></td><td class="r"><?= inr($r['tax']) ?></td></tr><?php endforeach ?></table>
<h3>B2B and B2C</h3><table><tr><th>Type</th><th class="r">Invoices</th><th class="r">Taxable</th><th class="r">Tax</th></tr>
<?php foreach ($type as $r): ?><tr><td><?= h($r['kind']) ?></td><td class="r"><?= $r['n'] ?></td><td class="r"><?= inr($r['taxable']) ?></td><td class="r"><?= inr($r['tax']) ?></td></tr><?php endforeach ?></table>
<?php page_end();
