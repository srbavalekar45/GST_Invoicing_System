<?php
require_once __DIR__ . '/gst.php';
session_start();

function config(): array { static $c; return $c ??= require __DIR__ . '/../config.php'; }

function db(): PDO {
    static $db;
    if (!$db) {
        $c = config()['db'];
        $db = new PDO($c['dsn'], $c['user'], $c['pass'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    }
    return $db;
}

function q(string $sql, array $args = []): PDOStatement { $s = db()->prepare($sql); $s->execute($args); return $s; }
function seller(): array {
    $s = config()['seller'];
    $first14 = substr($s['gstin'], 0, 14);
    if (config()['demo_mode']) $s['gstin'] = $first14 . gstin_check_char($first14);
    return $s;
}
function h($v): string { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); }

function csrf_field(): string {
    $_SESSION['csrf'] ??= bin2hex(random_bytes(16));
    return '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">';
}
function check_csrf(): void {
    if (!hash_equals($_SESSION['csrf'] ?? '', (string) ($_POST['csrf'] ?? ''))) { http_response_code(400); exit('Invalid form token. Reload and try again.'); }
}

/** Creates an invoice inside one transaction and returns its id. */
function create_invoice(int $customerId, string $date, array $items): int {
    $d = DateTime::createFromFormat('!Y-m-d', $date);
    if (!$d || $d->format('Y-m-d') !== $date) throw new InvalidArgumentException('Enter a valid invoice date.');
    $cust = q('SELECT * FROM customers WHERE id=?', [$customerId])->fetch();
    if (!$cust) throw new InvalidArgumentException('Choose a customer.');
    $inter = $cust['state_code'] !== seller()['state'];

    $lines = [];
    foreach ($items as $it) {
        if (empty($it['product_id'])) continue;
        $p = q('SELECT * FROM products WHERE id=?', [$it['product_id']])->fetch();
        $qty = (float) ($it['qty'] ?? 0);
        $disc = (float) ($it['discount'] ?? 0);
        if (!$p || $qty <= 0 || $qty > 1000000) throw new InvalidArgumentException('Quantity must be above zero.');
        if ($disc < 0 || $disc > 100) throw new InvalidArgumentException('Discount must be between 0 and 100.');
        $qty = round($qty, 3); $disc = round($disc, 2);
        $calc = calc_line($qty, (int) round($p['price'] * 100), $disc, (float) $p['rate'], $inter);
        $lines[] = ['p'=>$p, 'qty'=>$qty, 'discount'=>$disc] + $calc;
    }
    if (!$lines) throw new InvalidArgumentException('Add at least one item.');
    $t = calc_totals($lines);
    $rs = fn(int $paise) => number_format($paise / 100, 2, '.', '');

    $db = db();
    $db->beginTransaction();
    try {
        $fy = financial_year($date);
        q('INSERT IGNORE INTO invoice_counters VALUES (?,0)', [$fy]);
        $last = (int) q('SELECT last_no FROM invoice_counters WHERE fy=? FOR UPDATE', [$fy])->fetchColumn();
        // Serial numbers and dates must move forward together within a year.
        $latest = q('SELECT MAX(inv_date) FROM invoices WHERE number LIKE ?', ["INV/$fy/%"])->fetchColumn();
        if ($latest && $date < $latest) throw new InvalidArgumentException("Date cannot be earlier than the last invoice ($latest).");
        $no = $last + 1;
        q('UPDATE invoice_counters SET last_no=? WHERE fy=?', [$no, $fy]);
        q('INSERT INTO invoices (number,inv_date,customer_id,cust_name,cust_gstin,cust_address,place_of_supply,inter_state,taxable,cgst,sgst,igst,round_off,total)
           VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)', [
            sprintf('INV/%s/%04d', $fy, $no), $date, $cust['id'], $cust['name'], $cust['gstin'], $cust['address'],
            $cust['state_code'], (int) $inter, $rs($t['taxable']), $rs($t['cgst']), $rs($t['sgst']), $rs($t['igst']),
            $rs($t['round_off']), $rs($t['total'])]);
        $id = (int) $db->lastInsertId();
        foreach ($lines as $l) {
            q('INSERT INTO invoice_items (invoice_id,name,hsn,unit,qty,price,discount,rate,taxable,cgst,sgst,igst) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)', [
                $id, $l['p']['name'], $l['p']['hsn'], $l['p']['unit'], $l['qty'], $l['p']['price'], $l['discount'], $l['p']['rate'],
                $rs($l['taxable']), $rs($l['cgst']), $rs($l['sgst']), $rs($l['igst'])]);
        }
        $db->commit();
        return $id;
    } catch (Throwable $e) { $db->rollBack(); throw $e; }
}
