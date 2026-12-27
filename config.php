<?php
// Seller details and database settings. All values below are SAMPLE DATA.
return [
    'db' => [
        'dsn'  => getenv('GST_DB_DSN')  ?: 'mysql:host=127.0.0.1;dbname=gst_invoicing;charset=utf8mb4',
        'user' => getenv('GST_DB_USER') ?: 'root',
        'pass' => getenv('GST_DB_PASS') ?: '',
    ],
    'seller' => [
        'name'    => 'Sample Traders (Demo)',
        'address' => '1 Example Road, Fort, Mumbai 400001',
        'gstin'   => '27AAAAA0000A1Z5',   // replaced with a checksum-valid value by the seeder
        'state'   => '27',
    ],
    // Keep true for coursework: every invoice is stamped "SAMPLE".
    'demo_mode' => true,
];
