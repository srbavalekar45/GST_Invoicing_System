# GST Invoicing System (PHP + MySQL)

Task 3. Customer master, item master with GST slabs, tax invoices, PDF export and a monthly GST report.
All data in this repository is **sample data**; every invoice is stamped SAMPLE.

## Run it (XAMPP or any LAMP stack, PHP 8.1+)
1. Enable the `mbstring`, `pdo_mysql` and `gd` extensions.
2. Import `sql/schema.sql` (phpMyAdmin > Import, or `mysql -u root < sql/schema.sql`).
3. Set the database user and password in `config.php` if they are not `root` / empty.
4. Run `composer install` (downloads the dompdf PDF library), then `php sql/seed.php`
5. `php -S localhost:8000 -t public` and open http://localhost:8000
6. Tests: `php tests/test_gst.php` (12 checks)

On Apache, point the document root at `public/`. Get Composer from https://getcomposer.org if you do not have it.

## Research: the rules built in
| Rule | How the app applies it |
|---|---|
| Since 22 Sept 2025 the main slabs are 5% and 18%, plus 40% for luxury/sin goods, with nil and special rates | Slabs live in the `tax_slabs` table |
| Same state: CGST + SGST (half the rate each). Other state: IGST | Customer state compared with seller state |
| Union territories without a legislature charge UTGST | Label switches automatically |
| Rule 46, CGST Rules: supplier and buyer details, serial number up to 16 characters unique per financial year, HSN/SAC, taxable value, tax by head, place of supply, reverse charge, signature | Printed on every invoice |
| HSN digits: 4 up to Rs 5 crore turnover, 6 above | Item master accepts 4 to 8 |

Sources: [Rule 46](https://taxinformation.cbic.gov.in/content/html/tax_repository/gst/rules/cgst_rules/active/chapter6/rule46_v1.00.html),
[GST rates](https://www.cleartax.com/in/gst-rates), [HSN digits](https://www.aaptaxlaw.com/gst-online/gst-invoice-format-mandatory-fields-rule-46.html).
Confirm the rate for a real product against the current CBIC notification.

## Worked example (invoice INV/26-27/0001)
| Line | Calculation | Rs |
|---|---|---|
| 2 laptops less 5% | 2 x 45,000 = 90,000 - 4,500 | 85,500 |
| Accounting service | 1 x 5,000 | 5,000 |
| Taxable value | | 90,500 |
| CGST 9% | | 8,145 |
| SGST 9% | | 8,145 |
| Total | | 1,06,790 |

## Design choices
- Money is calculated in whole paise, so there are no floating point drifts.
- The invoice total is rounded to the nearest rupee and the difference is shown.
- Numbers are issued inside a locked transaction; dates cannot run backwards within a year.
- Invoices are cancelled, never deleted. Customer and item details are copied into each invoice.
- Prepared statements, output escaping and form tokens throughout.

## Insights from the sample month (December 2026)
Taxable sales Rs 1,50,600; output GST Rs 25,214; effective rate 16.74%.
1. The 18% slab is 90% of sales and about 97% of GST. Classification of those items matters most; check their HSN and rate first.
2. B2B is 99% of sales. Buyers claim input tax credit from these invoices, so validate GSTINs before issuing (the app tests format and checksum, not registration status).
3. The inter-state invoice carries Rs 8,800 IGST. A wrong state code would put tax under the wrong head, so keep the customer master clean.

## Screenshots
![Invoices](docs/screenshots/1-invoices.png)
![New invoice](docs/screenshots/4-new-invoice.png)
![Invoice](docs/screenshots/5-invoice.png)
![GST report](docs/screenshots/6-gst-report.png)
![PDF](docs/screenshots/7-pdf.png)

## Limitations
No login, single seller, 8 lines per invoice, no credit/debit notes, no e-invoice (IRN/QR) integration,
no reverse charge, cess, exports or SEZ supplies. Run it locally; do not put it on a public server as it is.
