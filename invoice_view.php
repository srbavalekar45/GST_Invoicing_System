<?php
require __DIR__.'/../lib/app.php'; require __DIR__.'/../lib/layout.php'; require __DIR__.'/../lib/invoice_template.php';
date_default_timezone_set('Asia/Kolkata');
$id = (int)($_GET['id'] ?? 0);
if ($_SERVER['REQUEST_METHOD'] === 'POST') { check_csrf(); q('UPDATE invoices SET cancelled=1 WHERE id=?', [$id]); header("Location: invoice_view.php?id=$id"); exit; }
$inv = q('SELECT * FROM invoices WHERE id=?', [$id])->fetch();
if (!$inv) { http_response_code(404); exit('Invoice not found'); }
page_start('Invoice '.$inv['number']);
echo render_invoice($inv, q('SELECT * FROM invoice_items WHERE invoice_id=? ORDER BY id', [$id])->fetchAll()); ?>
<p><a class="btn" href="invoice_pdf.php?id=<?= $id ?>">Download PDF</a></p>
<?php if (!$inv['cancelled']): ?><form method="post" onsubmit="return confirm('Cancel this invoice? Its number stays used.')"><?= csrf_field() ?><button>Cancel invoice</button></form><?php endif ?>
<?php page_end();
