<?php
require __DIR__.'/../lib/app.php'; require __DIR__.'/../lib/layout.php';
$rows = q('SELECT * FROM invoices ORDER BY id DESC')->fetchAll();
page_start('Invoices'); ?>
<p><a class="btn" href="invoice_new.php">New invoice</a></p>
<table><tr><th>Number</th><th>Date</th><th>Customer</th><th class="r">Total (₹)</th><th>Status</th><th>PDF</th></tr>
<?php foreach ($rows as $r): ?>
<tr><td><a href="invoice_view.php?id=<?= $r['id'] ?>"><?= h($r['number']) ?></a></td><td><?= h($r['inv_date']) ?></td><td><?= h($r['cust_name']) ?></td>
<td class="r"><?= inr($r['total']) ?></td><td><?= $r['cancelled'] ? 'Cancelled' : 'Issued' ?></td><td><a href="invoice_pdf.php?id=<?= $r['id'] ?>">Download</a></td></tr>
<?php endforeach ?>
<?php if (!$rows): ?><tr><td colspan="6">No invoices yet.</td></tr><?php endif ?>
</table>
<?php page_end();
