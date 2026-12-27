<?php
/** Invoice body shared by the screen view and the PDF, so the two cannot disagree. */
function render_invoice(array $inv, array $items): string {
    $s = seller(); $inter = (bool) $inv['inter_state']; $sg = sgst_label($inv['place_of_supply']);
    $pct = fn($r) => rtrim(rtrim(number_format((float) $r, 3), '0'), '.') . '%';
    ob_start(); ?>
<div class="invoice">
<?php if (config()['demo_mode']): ?><div class="stamp">SAMPLE DATA - NOT A VALID TAX INVOICE</div><?php endif ?>
<?php if ($inv['cancelled']): ?><div class="stamp">CANCELLED</div><?php endif ?>
<h2>TAX INVOICE</h2>
<table class="plain"><tr>
<td><b><?= h($s['name']) ?></b><br><?= h($s['address']) ?><br>GSTIN: <?= h($s['gstin']) ?><br>State: <?= h($s['state'].' - '.STATES[$s['state']]) ?></td>
<td class="r">Invoice no: <b><?= h($inv['number']) ?></b><br>Date: <?= h(date('d-m-Y', strtotime($inv['inv_date']))) ?><br>Reverse charge: No</td>
</tr></table>
<p><b>Bill to / Ship to:</b> <?= h($inv['cust_name']) ?><br><?= h($inv['cust_address']) ?><br>GSTIN: <?= h($inv['cust_gstin'] ?: 'Unregistered') ?><br>
Place of supply: <?= h($inv['place_of_supply'].' - '.STATES[$inv['place_of_supply']]) ?> (<?= $inter ? 'inter-state' : 'intra-state' ?>)</p>
<table class="grid"><tr><th>#</th><th>Description</th><th>HSN/SAC</th><th>Qty</th><th>Rate</th><th>Disc.</th><th>Taxable</th>
<?= $inter ? '<th>IGST</th>' : "<th>CGST</th><th>$sg</th>" ?></tr>
<?php foreach ($items as $i => $l): ?>
<tr><td><?= $i+1 ?></td><td><?= h($l['name']) ?></td><td><?= h($l['hsn']) ?></td><td class="r"><?= h((float)$l['qty'].' '.$l['unit']) ?></td>
<td class="r"><?= inr($l['price']) ?></td><td class="r"><?= $pct($l['discount']) ?></td><td class="r"><?= inr($l['taxable']) ?></td>
<?php if ($inter): ?><td class="r"><?= inr($l['igst']) ?><br><small>@<?= $pct($l['rate']) ?></small></td>
<?php else: foreach (['cgst','sgst'] as $k): ?><td class="r"><?= inr($l[$k]) ?><br><small>@<?= $pct($l['rate']/2) ?></small></td><?php endforeach; endif ?></tr>
<?php endforeach ?>
</table>
<table class="totals">
<tr><td>Taxable value</td><td class="r"><?= inr($inv['taxable']) ?></td></tr>
<?php if ($inter): ?><tr><td>IGST</td><td class="r"><?= inr($inv['igst']) ?></td></tr>
<?php else: ?><tr><td>CGST</td><td class="r"><?= inr($inv['cgst']) ?></td></tr><tr><td><?= $sg ?></td><td class="r"><?= inr($inv['sgst']) ?></td></tr><?php endif ?>
<tr><td>Round off</td><td class="r"><?= inr($inv['round_off']) ?></td></tr>
<tr><th>Total (₹)</th><th class="r"><?= inr($inv['total']) ?></th></tr>
</table>
<p><b>Amount in words:</b> <?= h(amount_in_words((float) $inv['total'])) ?></p>
<p class="r sign">For <?= h($s['name']) ?><br><br><br>Authorised signatory</p>
</div>
<?php return ob_get_clean();
}
