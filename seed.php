<?php
// Run once after schema.sql:  php sql/seed.php   (sample data only)
require __DIR__.'/../lib/app.php';
if (q('SELECT COUNT(*) FROM customers')->fetchColumn() > 0) exit("Already seeded.\n");
$g = fn(string $f) => $f . gstin_check_char($f);
foreach ([
  ['Demo Retail (Pune)', $g('27BBBBB1111B1Z'), '2 Sample Street, Pune 411001', '27'],
  ['Demo Distributors (Bengaluru)', $g('29CCCCC2222C1Z'), '3 Test Layout, Bengaluru 560001', '29'],
  ['Walk-in Customer', null, 'Mumbai 400001', '27'],
] as $c) q('INSERT INTO customers (name,gstin,address,state_code) VALUES (?,?,?,?)', $c);
foreach ([
  ['Laptop','8471','NOS',45000,18], ['Accounting service','998222','NOS',5000,18], ['Butter 500 g','0405','PAC',280,5],
  ['Fresh milk 1 L','0401','LTR',60,0], ['Aerated drink 750 ml','2202','BTL',40,40],
] as $p) q('INSERT INTO products (name,hsn,unit,price,rate) VALUES (?,?,?,?,?)', $p);
create_invoice(1, '2026-12-05', [['product_id'=>1,'qty'=>2,'discount'=>5], ['product_id'=>2,'qty'=>1]]);
create_invoice(2, '2026-12-12', [['product_id'=>1,'qty'=>1], ['product_id'=>3,'qty'=>50]]);
create_invoice(3, '2026-12-20', [['product_id'=>3,'qty'=>2], ['product_id'=>4,'qty'=>5], ['product_id'=>5,'qty'=>6]]);
echo "Seeded 3 customers, 5 items, 3 invoices.\n";
