-- Invoxa — Data Demo Fiktif untuk Presentasi
-- Akun Demo:
--   Email    : demo@invoxa.local
--   Password : DemoInvoxa123!

USE `invoxa_db`;
SET NAMES utf8mb4;

-- Hapus data demo lama (hapus invoices dulu karena FK customer memakai ON DELETE RESTRICT)
DELETE i FROM `invoices` i
INNER JOIN `users` u ON u.`id` = i.`user_id`
WHERE u.`email` = 'demo@invoxa.local';
DELETE FROM `users` WHERE `email` = 'demo@invoxa.local';

-- 1. User demo
INSERT INTO `users` (`name`, `email`, `password`, `created_at`) VALUES (
    'Raka Pratama',
    'demo@invoxa.local',
    '$2y$10$GO2V7A7oEWdXJZkDuefHbOSEGLZr.WvxDexPfFJeuoYhdncrcfuDu',
    DATE_SUB(NOW(), INTERVAL 180 DAY)
);
SET @uid = LAST_INSERT_ID();

-- 2. Profil bisnis demo
INSERT INTO `business_profiles` (
    `user_id`, `business_name`, `owner_name`, `email`, `phone`, `address`, `logo`, `payment_info`
) VALUES (
    @uid,
    'Studio Karya Digital Nusantara',
    'Raka Pratama',
    'billing@karyadigital.example',
    '0812-0000-1234',
    'Jl. Braga Kreatif No. 42, Bandung, Jawa Barat',
    NULL,
    'Bank BCA (Dummy): 0000-1234-5678 a.n. Studio Karya Digital Nusantara\nBank Mandiri (Dummy): 0000-8765-4321 a.n. Raka Pratama'
);

-- 3. Pelanggan demo (5 aktif + 1 nonaktif yang punya riwayat invoice)
INSERT INTO `customers` (`user_id`, `name`, `email`, `phone`, `address`, `is_active`, `created_at`) VALUES
    (@uid, 'PT Kopi Nusantara Sejahtera', 'finance@kopinusantara.example', '0811-0000-2001', 'Jl. Kemang Contoh No. 10, Jakarta Selatan', 1, DATE_SUB(NOW(), INTERVAL 170 DAY)),
    (@uid, 'CV Batik Srikandi Solo', 'admin@batiksrikandi.example', '0812-0000-2002', 'Jl. Slamet Demo No. 88, Surakarta', 1, DATE_SUB(NOW(), INTERVAL 150 DAY)),
    (@uid, 'Toko Roti Harum Bakery', 'owner@rotiharum.example', '0813-0000-2003', 'Jl. Diponegoro Fiktif No. 15, Yogyakarta', 1, DATE_SUB(NOW(), INTERVAL 130 DAY)),
    (@uid, 'Klinik Sehat Sentosa', 'billing@sehatsentosa.example', '0815-0000-2004', 'Jl. Pasteur Demo No. 23, Bandung', 1, DATE_SUB(NOW(), INTERVAL 100 DAY)),
    (@uid, 'Agensi Kreatif Lintas Media', 'accounts@lintasmedia.example', '0816-0000-2005', 'Jl. Basuki Contoh No. 7, Surabaya', 1, DATE_SUB(NOW(), INTERVAL 70 DAY)),
    (@uid, 'Warung Teh Senja (Lama)', 'info@tehsenja.example', '0817-0000-2006', 'Jl. Setiabudi Fiktif No. 5, Semarang', 0, DATE_SUB(NOW(), INTERVAL 160 DAY));

SET @c1 = (SELECT `id` FROM `customers` WHERE `user_id` = @uid AND `name` = 'PT Kopi Nusantara Sejahtera' LIMIT 1);
SET @c2 = (SELECT `id` FROM `customers` WHERE `user_id` = @uid AND `name` = 'CV Batik Srikandi Solo' LIMIT 1);
SET @c3 = (SELECT `id` FROM `customers` WHERE `user_id` = @uid AND `name` = 'Toko Roti Harum Bakery' LIMIT 1);
SET @c4 = (SELECT `id` FROM `customers` WHERE `user_id` = @uid AND `name` = 'Klinik Sehat Sentosa' LIMIT 1);
SET @c5 = (SELECT `id` FROM `customers` WHERE `user_id` = @uid AND `name` = 'Agensi Kreatif Lintas Media' LIMIT 1);
SET @c6 = (SELECT `id` FROM `customers` WHERE `user_id` = @uid AND `name` = 'Warung Teh Senja (Lama)' LIMIT 1);

-- 4. 10 Invoice lintas 6 bulan & seluruh status (paid, sent, partial, overdue, draft, cancelled)
INSERT INTO `invoices` (`user_id`, `customer_id`, `invoice_number`, `issue_date`, `due_date`, `subtotal`, `discount_percent`, `discount_amount`, `tax_percent`, `tax_amount`, `total`, `status`, `notes`) VALUES
    (@uid, @c1, CONCAT('INV-', DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 5 MONTH), '%Y%m'), '-0001'), DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 5 MONTH), '%Y-%m-05'), DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 5 MONTH), '%Y-%m-19'), 4500000.00, 0.00, 0.00, 0.00, 0.00, 4500000.00, 'paid', 'Paket desain identitas merek lengkap.');
SET @i1 = LAST_INSERT_ID();
INSERT INTO `invoice_items` (`invoice_id`, `item_name`, `description`, `quantity`, `unit_price`, `subtotal`) VALUES
    (@i1, 'Desain Logo & Brand Guideline', '3 konsep awal + revisi mayor', 1, 3000000.00, 3000000.00),
    (@i1, 'Desain Kemasan Kopi 250g', '3 varian rasa siap cetak', 3, 500000.00, 1500000.00);
INSERT INTO `payments` (`invoice_id`, `amount`, `payment_date`, `payment_method`, `notes`) VALUES
    (@i1, 4500000.00, DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 5 MONTH), '%Y-%m-14'), 'Transfer Bank', 'Pelunasan penuh via BCA');

INSERT INTO `invoices` (`user_id`, `customer_id`, `invoice_number`, `issue_date`, `due_date`, `subtotal`, `discount_percent`, `discount_amount`, `tax_percent`, `tax_amount`, `total`, `status`, `notes`) VALUES
    (@uid, @c6, CONCAT('INV-', DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 4 MONTH), '%Y%m'), '-0001'), DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 4 MONTH), '%Y-%m-08'), DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 4 MONTH), '%Y-%m-22'), 2200000.00, 10.00, 220000.00, 0.00, 0.00, 1980000.00, 'paid', 'Promo klien lama diskon 10%.');
SET @i2 = LAST_INSERT_ID();
INSERT INTO `invoice_items` (`invoice_id`, `item_name`, `description`, `quantity`, `unit_price`, `subtotal`) VALUES
    (@i2, 'Desain Menu & Poster Promosi', 'Layout digital dan cetak', 1, 1200000.00, 1200000.00),
    (@i2, 'Foto Produk Minuman', '20 item menu', 1, 1000000.00, 1000000.00);
INSERT INTO `payments` (`invoice_id`, `amount`, `payment_date`, `payment_method`, `notes`) VALUES
    (@i2, 1980000.00, DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 4 MONTH), '%Y-%m-18'), 'QRIS', 'Lunas via QRIS');

INSERT INTO `invoices` (`user_id`, `customer_id`, `invoice_number`, `issue_date`, `due_date`, `subtotal`, `discount_percent`, `discount_amount`, `tax_percent`, `tax_amount`, `total`, `status`, `notes`) VALUES
    (@uid, @c2, CONCAT('INV-', DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 3 MONTH), '%Y%m'), '-0001'), DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 3 MONTH), '%Y-%m-04'), DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 3 MONTH), '%Y-%m-18'), 8000000.00, 5.00, 400000.00, 11.00, 836000.00, 8436000.00, 'paid', 'Pembuatan website katalog batik.');
SET @i3 = LAST_INSERT_ID();
INSERT INTO `invoice_items` (`invoice_id`, `item_name`, `description`, `quantity`, `unit_price`, `subtotal`) VALUES
    (@i3, 'Pengembangan Website Katalog', 'Desain responsif + kelola produk', 1, 6500000.00, 6500000.00),
    (@i3, 'Integrasi Formulir Pemesanan WA', 'Tombol pesan cepat', 1, 1500000.00, 1500000.00);
INSERT INTO `payments` (`invoice_id`, `amount`, `payment_date`, `payment_method`, `notes`) VALUES
    (@i3, 4000000.00, DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 3 MONTH), '%Y-%m-07'), 'Transfer Bank', 'Termin 1 (DP)'),
    (@i3, 4436000.00, DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 3 MONTH), '%Y-%m-19'), 'Transfer Bank', 'Termin 2 (Pelunasan)');

INSERT INTO `invoices` (`user_id`, `customer_id`, `invoice_number`, `issue_date`, `due_date`, `subtotal`, `discount_percent`, `discount_amount`, `tax_percent`, `tax_amount`, `total`, `status`, `notes`) VALUES
    (@uid, @c4, CONCAT('INV-', DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 2 MONTH), '%Y%m'), '-0001'), DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 2 MONTH), '%Y-%m-06'), DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 2 MONTH), '%Y-%m-20'), 5500000.00, 0.00, 0.00, 11.00, 605000.00, 6105000.00, 'paid', 'Maintenance sistem jadwal klinik.');
SET @i4 = LAST_INSERT_ID();
INSERT INTO `invoice_items` (`invoice_id`, `item_name`, `description`, `quantity`, `unit_price`, `subtotal`) VALUES
    (@i4, 'Pemeliharaan & Backup Server', 'Bulan ke-1', 1, 2500000.00, 2500000.00),
    (@i4, 'Modul Antrian Pasien', 'Pengembangan & pengujian', 1, 3000000.00, 3000000.00);
INSERT INTO `payments` (`invoice_id`, `amount`, `payment_date`, `payment_method`, `notes`) VALUES
    (@i4, 6105000.00, DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 2 MONTH), '%Y-%m-15'), 'Transfer Bank', 'Lunas sesuai PO');

INSERT INTO `invoices` (`user_id`, `customer_id`, `invoice_number`, `issue_date`, `due_date`, `subtotal`, `discount_percent`, `discount_amount`, `tax_percent`, `tax_amount`, `total`, `status`, `notes`) VALUES
    (@uid, @c3, CONCAT('INV-', DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 1 MONTH), '%Y%m'), '-0001'), DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 1 MONTH), '%Y-%m-03'), DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 1 MONTH), '%Y-%m-17'), 3200000.00, 0.00, 0.00, 0.00, 0.00, 3200000.00, 'paid', 'Konten media sosial paket bulanan.');
SET @i5 = LAST_INSERT_ID();
INSERT INTO `invoice_items` (`invoice_id`, `item_name`, `description`, `quantity`, `unit_price`, `subtotal`) VALUES
    (@i5, 'Desain Feed Instagram', '16 desain konten promo', 16, 150000.00, 2400000.00),
    (@i5, 'Editing Video Reels', '4 video vertikal', 4, 200000.00, 800000.00);
INSERT INTO `payments` (`invoice_id`, `amount`, `payment_date`, `payment_method`, `notes`) VALUES
    (@i5, 3200000.00, DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 1 MONTH), '%Y-%m-12'), 'E-Wallet', 'Dibayar lunas');

INSERT INTO `invoices` (`user_id`, `customer_id`, `invoice_number`, `issue_date`, `due_date`, `subtotal`, `discount_percent`, `discount_amount`, `tax_percent`, `tax_amount`, `total`, `status`, `notes`) VALUES
    (@uid, @c5, CONCAT('INV-', DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 1 MONTH), '%Y%m'), '-0002'), DATE_SUB(CURDATE(), INTERVAL 32 DAY), DATE_SUB(CURDATE(), INTERVAL 12 DAY), 4200000.00, 0.00, 0.00, 11.00, 462000.00, 4662000.00, 'overdue', 'Harap konfirmasi setelah transfer dilakukan.');
SET @i6 = LAST_INSERT_ID();
INSERT INTO `invoice_items` (`invoice_id`, `item_name`, `description`, `quantity`, `unit_price`, `subtotal`) VALUES
    (@i6, 'Slicing UI/UX Landing Page', 'HTML5 + CSS responsif', 2, 2100000.00, 4200000.00);

INSERT INTO `invoices` (`user_id`, `customer_id`, `invoice_number`, `issue_date`, `due_date`, `subtotal`, `discount_percent`, `discount_amount`, `tax_percent`, `tax_amount`, `total`, `status`, `notes`) VALUES
    (@uid, @c1, CONCAT('INV-', DATE_FORMAT(CURDATE(), '%Y%m'), '-0001'), DATE_SUB(CURDATE(), INTERVAL 5 DAY), DATE_ADD(CURDATE(), INTERVAL 10 DAY), 10000000.00, 10.00, 1000000.00, 11.00, 990000.00, 9990000.00, 'sent', 'DP 50% diterima, sisa tagihan setelah serah terima.');
SET @i7 = LAST_INSERT_ID();
INSERT INTO `invoice_items` (`invoice_id`, `item_name`, `description`, `quantity`, `unit_price`, `subtotal`) VALUES
    (@i7, 'Sistem Pemesanan Wholesale B2B', 'Backend PHP + dashboard admin', 1, 8000000.00, 8000000.00),
    (@i7, 'Pelatihan Tim Operasional', '2 sesi workshop online', 2, 1000000.00, 2000000.00);
INSERT INTO `payments` (`invoice_id`, `amount`, `payment_date`, `payment_method`, `notes`) VALUES
    (@i7, 5000000.00, DATE_SUB(CURDATE(), INTERVAL 3 DAY), 'Transfer Bank', 'DP awal proyek B2B');

INSERT INTO `invoices` (`user_id`, `customer_id`, `invoice_number`, `issue_date`, `due_date`, `subtotal`, `discount_percent`, `discount_amount`, `tax_percent`, `tax_amount`, `total`, `status`, `notes`) VALUES
    (@uid, @c2, CONCAT('INV-', DATE_FORMAT(CURDATE(), '%Y%m'), '-0002'), DATE_SUB(CURDATE(), INTERVAL 2 DAY), DATE_ADD(CURDATE(), INTERVAL 14 DAY), 2750000.00, 0.00, 0.00, 0.00, 0.00, 2750000.00, 'sent', 'Pembayaran maksimal 14 hari kalender.');
SET @i8 = LAST_INSERT_ID();
INSERT INTO `invoice_items` (`invoice_id`, `item_name`, `description`, `quantity`, `unit_price`, `subtotal`) VALUES
    (@i8, 'Pemotretan Katalog Koleksi Baru', 'Setengah hari + editing 25 foto', 1, 2000000.00, 2000000.00),
    (@i8, 'Retouch Tambahan', '5 foto detail motif', 5, 150000.00, 750000.00);

INSERT INTO `invoices` (`user_id`, `customer_id`, `invoice_number`, `issue_date`, `due_date`, `subtotal`, `discount_percent`, `discount_amount`, `tax_percent`, `tax_amount`, `total`, `status`, `notes`) VALUES
    (@uid, @c4, CONCAT('INV-', DATE_FORMAT(CURDATE(), '%Y%m'), '-0003'), CURDATE(), DATE_ADD(CURDATE(), INTERVAL 14 DAY), 1800000.00, 0.00, 0.00, 11.00, 198000.00, 1998000.00, 'draft', 'Draft tagihan pembaruan brosur layanan.');
SET @i9 = LAST_INSERT_ID();
INSERT INTO `invoice_items` (`invoice_id`, `item_name`, `description`, `quantity`, `unit_price`, `subtotal`) VALUES
    (@i9, 'Desain Brosur Lipat 3', 'Termasuk copywriting singkat', 1.5, 1200000.00, 1800000.00);

INSERT INTO `invoices` (`user_id`, `customer_id`, `invoice_number`, `issue_date`, `due_date`, `subtotal`, `discount_percent`, `discount_amount`, `tax_percent`, `tax_amount`, `total`, `status`, `notes`) VALUES
    (@uid, @c3, CONCAT('INV-', DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 1 MONTH), '%Y%m'), '-0003'), DATE_SUB(CURDATE(), INTERVAL 25 DAY), DATE_SUB(CURDATE(), INTERVAL 11 DAY), 1500000.00, 0.00, 0.00, 0.00, 0.00, 1500000.00, 'cancelled', 'Dibatalkan karena revisi ruang lingkup proyek.');
SET @i10 = LAST_INSERT_ID();
INSERT INTO `invoice_items` (`invoice_id`, `item_name`, `description`, `quantity`, `unit_price`, `subtotal`) VALUES
    (@i10, 'Paket Banner Ramadhan (Batal)', 'Dibatalkan sebelum produksi', 1, 1500000.00, 1500000.00);
