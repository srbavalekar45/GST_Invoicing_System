<?php
require __DIR__.'/../lib/app.php'; require __DIR__.'/../lib/invoice_template.php';
$autoload = __DIR__.'/../vendor/autoload.php';
if (!is_file($autoload)) { http_response_code(500); exit('PDF library missing. Run: composer install'); }
require $autoload;
$inv = q('SELECT * FROM invoices WHERE id=?', [(int)($_GET['id'] ?? 0)])->fetch();
if (!$inv) { http_response_code(404); exit('Invoice not found'); }
$items = q('SELECT * FROM invoice_items WHERE invoice_id=? ORDER BY id', [$inv['id']])->fetchAll();
$css = 'body{font-family:"DejaVu Sans";font-size:10.5px}table{width:100%;border-collapse:collapse;margin-bottom:10px}
th,td{border:1px solid #999;padding:5px;text-align:left;vertical-align:top}.r{text-align:right}.plain td{border:0;padding:2px 0}
.totals{width:45%;margin-left:55%}h2{text-align:center}.stamp{color:#b00020;border:2px solid #b00020;text-align:center;font-weight:bold;padding:3px;margin-bottom:5px}';
$pdf = new Dompdf\Dompdf(['isRemoteEnabled' => false]);
$pdf->loadHtml('<meta charset="utf-8"><style>'.$css.'</style>'.render_invoice($inv, $items), 'UTF-8');
$pdf->setPaper('A4'); $pdf->render();
$pdf->stream(str_replace('/', '-', $inv['number']).'.pdf', ['Attachment' => true]);
