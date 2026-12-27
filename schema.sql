CREATE DATABASE IF NOT EXISTS gst_invoicing CHARACTER SET utf8mb4;
USE gst_invoicing;

CREATE TABLE tax_slabs (
  rate DECIMAL(5,2) PRIMARY KEY,
  label VARCHAR(60) NOT NULL
);

CREATE TABLE customers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  gstin CHAR(15) NULL,
  address VARCHAR(255) NOT NULL,
  state_code CHAR(2) NOT NULL
);

CREATE TABLE products (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  hsn VARCHAR(8) NOT NULL,
  unit VARCHAR(10) NOT NULL DEFAULT 'NOS',
  price DECIMAL(12,2) NOT NULL,
  rate DECIMAL(5,2) NOT NULL,
  FOREIGN KEY (rate) REFERENCES tax_slabs(rate)
);

-- One row per financial year, locked while a number is being issued.
CREATE TABLE invoice_counters (
  fy CHAR(5) PRIMARY KEY,
  last_no INT NOT NULL
);

-- Customer and item details are copied in, so editing a master never changes an old invoice.
CREATE TABLE invoices (
  id INT AUTO_INCREMENT PRIMARY KEY,
  number VARCHAR(16) NOT NULL UNIQUE,
  inv_date DATE NOT NULL,
  customer_id INT NOT NULL,
  cust_name VARCHAR(120) NOT NULL,
  cust_gstin CHAR(15) NULL,
  cust_address VARCHAR(255) NOT NULL,
  place_of_supply CHAR(2) NOT NULL,
  inter_state TINYINT(1) NOT NULL,
  taxable DECIMAL(14,2) NOT NULL,
  cgst DECIMAL(14,2) NOT NULL,
  sgst DECIMAL(14,2) NOT NULL,
  igst DECIMAL(14,2) NOT NULL,
  round_off DECIMAL(5,2) NOT NULL,
  total DECIMAL(14,2) NOT NULL,
  cancelled TINYINT(1) NOT NULL DEFAULT 0,
  FOREIGN KEY (customer_id) REFERENCES customers(id)
);

CREATE TABLE invoice_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  invoice_id INT NOT NULL,
  name VARCHAR(120) NOT NULL,
  hsn VARCHAR(8) NOT NULL,
  unit VARCHAR(10) NOT NULL,
  qty DECIMAL(10,3) NOT NULL,
  price DECIMAL(12,2) NOT NULL,
  discount DECIMAL(5,2) NOT NULL DEFAULT 0,
  rate DECIMAL(5,2) NOT NULL,
  taxable DECIMAL(14,2) NOT NULL,
  cgst DECIMAL(14,2) NOT NULL,
  sgst DECIMAL(14,2) NOT NULL,
  igst DECIMAL(14,2) NOT NULL,
  FOREIGN KEY (invoice_id) REFERENCES invoices(id)
);

INSERT INTO tax_slabs VALUES
 (0,'Nil rated'), (0.25,'Special: rough precious stones'), (3,'Special: gold, silver, jewellery'),
 (5,'Merit rate'), (18,'Standard rate'), (40,'Luxury and sin goods');
