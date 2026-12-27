<?php
function page_start(string $title): void { ?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= h($title) ?> | GST Invoicing</title><link rel="stylesheet" href="style.css"></head><body>
<nav><b>GST Invoicing</b><a href="index.php">Invoices</a><a href="invoice_new.php">New invoice</a><a href="customers.php">Customers</a><a href="products.php">Products</a><a href="reports.php">GST report</a></nav>
<main><h1><?= h($title) ?></h1>
<?php }
function page_end(): void { echo '</main></body></html>'; }
function state_options(string $sel = ''): string {
    $o = '';
    foreach (STATES as $c => $n) $o .= '<option value="'.$c.'"'.((string)$c === $sel ? ' selected' : '').'>'.h("$c - $n").'</option>';
    return $o;
}
