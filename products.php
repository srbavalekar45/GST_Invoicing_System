<?php
require __DIR__.'/../lib/app.php'; require __DIR__.'/../lib/layout.php';
$slabs = q('SELECT * FROM tax_slabs ORDER BY rate')->fetchAll();
$err = ''; $edit = q('SELECT * FROM products WHERE id=?', [(int)($_GET['edit'] ?? 0)])->fetch() ?: ['id'=>0,'name'=>'','hsn'=>'','unit'=>'NOS','price'=>'','rate'=>'18.00'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $f = array_map(fn($k) => trim($_POST[$k] ?? ''), ['name'=>'name','hsn'=>'hsn','unit'=>'unit','price'=>'price','rate'=>'rate']);
    $validRate = in_array((float)$f['rate'], array_map(fn($s) => (float)$s['rate'], $slabs), true);
    if ($f['name'] === '' || !preg_match('/^\d{4,8}$/', $f['hsn']) || !is_numeric($f['price']) || $f['price'] <= 0 || !$validRate)
        $err = 'Enter a name, a 4 to 8 digit HSN/SAC, a price above zero and a listed GST slab.';
    else {
        $args = [$f['name'], $f['hsn'], $f['unit'] ?: 'NOS', $f['price'], $f['rate']];
        if ($edit['id']) q('UPDATE products SET name=?,hsn=?,unit=?,price=?,rate=? WHERE id=?', [...$args, $edit['id']]);
        else q('INSERT INTO products (name,hsn,unit,price,rate) VALUES (?,?,?,?,?)', $args);
        header('Location: products.php'); exit;
    }
    $edit = ['id'=>$edit['id']] + $f;
}
page_start('Products and services');
if ($err) echo '<div class="error">'.h($err).'</div>'; ?>
<form method="post" class="box"><?= csrf_field() ?>
<input name="name" placeholder="Name" required maxlength="120" value="<?= h($edit['name']) ?>">
<input name="hsn" placeholder="HSN/SAC" required size="10" value="<?= h($edit['hsn']) ?>">
<input name="unit" placeholder="Unit" size="6" maxlength="10" value="<?= h($edit['unit']) ?>">
<input name="price" type="number" step="0.01" min="0.01" placeholder="Price excl. GST" required value="<?= h($edit['price']) ?>">
<select name="rate"><?php foreach ($slabs as $s): ?><option value="<?= $s['rate'] ?>" <?= (float)$s['rate']===(float)$edit['rate']?'selected':'' ?>><?= h((float)$s['rate'].'% - '.$s['label']) ?></option><?php endforeach ?></select>
<button><?= $edit['id'] ? 'Update' : 'Add item' ?></button></form>
<table><tr><th>Name</th><th>HSN/SAC</th><th>Unit</th><th class="r">Price (₹)</th><th class="r">GST</th><th></th></tr>
<?php foreach (q('SELECT * FROM products ORDER BY name') as $p): ?>
<tr><td><?= h($p['name']) ?></td><td><?= h($p['hsn']) ?></td><td><?= h($p['unit']) ?></td><td class="r"><?= inr($p['price']) ?></td><td class="r"><?= (float)$p['rate'] ?>%</td><td><a href="?edit=<?= $p['id'] ?>">Edit</a></td></tr>
<?php endforeach ?></table>
<?php page_end();
