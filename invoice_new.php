<?php
require __DIR__.'/../lib/app.php'; require __DIR__.'/../lib/layout.php';
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    try {
        $id = create_invoice((int)($_POST['customer_id'] ?? 0), (string)($_POST['inv_date'] ?? ''), (array)($_POST['items'] ?? []));
        header("Location: invoice_view.php?id=$id"); exit;
    } catch (InvalidArgumentException $e) { $err = $e->getMessage(); }
}
$customers = q('SELECT * FROM customers ORDER BY name')->fetchAll();
$products = q('SELECT * FROM products ORDER BY name')->fetchAll();
page_start('New invoice');
if ($err) echo '<div class="error">'.h($err).'</div>'; ?>
<form method="post" class="box"><?= csrf_field() ?>
<label>Customer <select name="customer_id" required><option value="">Choose</option>
<?php foreach ($customers as $c): ?><option value="<?= $c['id'] ?>"><?= h($c['name'].' ('.STATES[$c['state_code']].')') ?></option><?php endforeach ?></select></label>
<label>Date <input type="date" name="inv_date" value="<?= date('Y-m-d') ?>" required></label>
<table><tr><th>Item</th><th>Quantity</th><th>Discount %</th></tr>
<?php for ($i = 0; $i < 8; $i++): ?>
<tr><td><select name="items[<?= $i ?>][product_id]"><option value="">-</option>
<?php foreach ($products as $p): ?><option value="<?= $p['id'] ?>"><?= h($p['name'].' | ₹'.inr($p['price']).' | '.(float)$p['rate'].'%') ?></option><?php endforeach ?></select></td>
<td><input type="number" step="0.001" min="0.001" name="items[<?= $i ?>][qty]"></td>
<td><input type="number" step="0.01" min="0" max="100" value="0" name="items[<?= $i ?>][discount]"></td></tr>
<?php endfor ?></table>
<button>Create invoice</button></form>
<?php page_end();
