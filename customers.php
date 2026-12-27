<?php
require __DIR__.'/../lib/app.php'; require __DIR__.'/../lib/layout.php';
$err = ''; $edit = q('SELECT * FROM customers WHERE id=?', [(int)($_GET['edit'] ?? 0)])->fetch() ?: ['id'=>0,'name'=>'','gstin'=>'','address'=>'','state_code'=>seller()['state']];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $name = trim($_POST['name'] ?? ''); $gstin = strtoupper(trim($_POST['gstin'] ?? '')); $addr = trim($_POST['address'] ?? ''); $state = $_POST['state_code'] ?? '';
    if ($name === '' || $addr === '' || !isset(STATES[$state])) $err = 'Name, address and state are required.';
    elseif ($gstin !== '' && !gstin_valid($gstin)) $err = 'That GSTIN fails the format or checksum test.';
    elseif ($gstin !== '' && substr($gstin, 0, 2) !== $state) $err = 'The first two digits of the GSTIN must match the state.';
    else {
        $args = [$name, $gstin ?: null, $addr, $state];
        if ($edit['id']) q('UPDATE customers SET name=?,gstin=?,address=?,state_code=? WHERE id=?', [...$args, $edit['id']]);
        else q('INSERT INTO customers (name,gstin,address,state_code) VALUES (?,?,?,?)', $args);
        header('Location: customers.php'); exit;
    }
    $edit = ['id'=>$edit['id'], 'name'=>$name, 'gstin'=>$gstin, 'address'=>$addr, 'state_code'=>$state];
}
page_start('Customer master');
if ($err) echo '<div class="error">'.h($err).'</div>'; ?>
<form method="post" class="box"><?= csrf_field() ?>
<input name="name" placeholder="Name" required maxlength="120" value="<?= h($edit['name']) ?>">
<input name="gstin" placeholder="GSTIN (blank if unregistered)" maxlength="15" size="28" value="<?= h($edit['gstin']) ?>">
<input name="address" placeholder="Address" required maxlength="255" size="40" value="<?= h($edit['address']) ?>">
<select name="state_code"><?= state_options($edit['state_code']) ?></select>
<button><?= $edit['id'] ? 'Update' : 'Add customer' ?></button></form>
<table><tr><th>Name</th><th>GSTIN</th><th>Address</th><th>State</th><th></th></tr>
<?php foreach (q('SELECT * FROM customers ORDER BY name') as $c): ?>
<tr><td><?= h($c['name']) ?></td><td><?= h($c['gstin'] ?: 'Unregistered') ?></td><td><?= h($c['address']) ?></td><td><?= h(STATES[$c['state_code']]) ?></td><td><a href="?edit=<?= $c['id'] ?>">Edit</a></td></tr>
<?php endforeach ?></table>
<?php page_end();
