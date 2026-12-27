-- Invoxa — Data Demo Fiktif untuk Presentasi & Pengujian
-- Seluruh nama, email, telepon, alamat, dan nomor rekening di bawah ini adalah DATA DUMMY.
-- Jalankan setelah database/invoxa_db.sql diimpor.
--
-- Akun Demo:
--   Email    : demo@invoxa.local
--   Password : DemoInvoxa123!

USE `invoxa_db`;
SET NAMES utf8mb4;

-- Hapus data demo lama jika skrip dijalankan ulang (urutan aman terhadap FK RESTRICT)
DELETE i FROM `invoices` i
INNER JOIN `users` u ON u.`id` = i.`user_id`
WHERE u.`email` = 'demo@invoxa.local';
DELETE FROM `users` WHERE `email` = 'demo@invoxa.local';

-- 1. User Demo
INSERT INTO `users` (`name`, `email`, `password`, `created_at`) VALUES (
    'Raka Pratama',
    'demo@invoxa.local',
    '$2y$10$GO2V7A7oEWdXJZkDuefHbOSEGLZr.WvxDexPfFJeuoYhdncrcfuDu',
    DATE_SUB(NOW(), INTERVAL 180 DAY)
);
SET @demo_uid = LAST_INSERT_ID();

-- 2. Profil Bisnis Demo
INSERT INTO `business_profiles` (
    `user_id`, `business_name`, `owner_name`, `email`, `phone`, `address`, `logo`, `payment_info`
) VALUES (
    @demo_uid,
    'Studio Karya Digital Nusantara',
    'Raka Pratama',
    'billing@karyadigital.example',
    '0812-0000-1234',
    'Jl. Braga Kreatif No. 42, Bandung, Jawa Barat 40111',
    NULL,
    'Bank BCA (Dummy): 0000-1234-5678 a.n. Studio Karya Digital Nusantara\nBank Mandiri (Dummy): 0000-8765-4321 a.n. Raka Pratama'
);

-- 3. Pelanggan Demo (5 aktif + 1 nonaktif dengan riwayat invoice)
INSERT INTO `customers` (`user_id`, `name`, `email`, `phone`, `address`, `is_active`, `created_at`) VALUES
    (@demo_uid, 'PT Kopi Nusantara Sejahtera', 'finance@kopinusantara.example', '0811-0000-2001', 'Jl. Kemang Contoh No. 10, Jakarta Selatan', 1, DATE_SUB(NOW(), INTERVAL 170 DAY)),
    (@demo_uid, 'CV Batik Srikandi Solo', 'admin@batiksrikandi.example', '0812-0000-2002', 'Jl. Slamet Demo No. 88, Surakarta', 1, DATE_SUB(NOW(), INTERVAL 150 DAY)),
    (@demo_uid, 'Toko Roti Harum Bakery', 'owner@rotiharum.example', '0813-0000-2003', 'Jl. Diponegoro Fiktif No. 15, Yogyakarta', 1, DATE_SUB(NOW(), INTERVAL 130 DAY)),
    (@demo_uid, 'Klinik Sehat Sentosa', 'billing@sehatsentosa.example', '0815-0000-2004', 'Jl. Pasteur Demo No. 23, Bandung', 1, DATE_SUB(NOW(), INTERVAL 100 DAY)),
    (@demo_uid, 'Agensi Kreatif Lintas Media', 'accounts@lintasmedia.example', '0816-0000-2005', 'Jl. Basuki Contoh No. 7, Surabaya', 1, DATE_SUB(NOW(), INTERVAL 70 DAY)),
    (@demo_uid, 'Warung Teh Senja (Lama)', 'info@tehsenja.example', '0817-0000-2006', 'Jl. Setiabudi Fiktif No. 5, Semarang', 0, DATE_SUB(NOW(), INTERVAL 160 DAY));

SET @c1 = (SELECT `id` FROM `customers` WHERE `user_id` = @demo_uid AND `name` = 'PT Kopi Nusantara Sejahtera' LIMIT 1);
SET @c2 = (SELECT `id` FROM `customers` WHERE `user_id` = @demo_uid AND `name` = 'CV Batik Srikandi Solo' LIMIT 1);
SET @c3 = (SELECT `id` FROM `customers` WHERE `user_id` = @demo_uid AND `name` = 'Toko Roti Harum Bakery' LIMIT 1);
SET @c4 = (SELECT `id` FROM `customers` WHERE `user_id` = @demo_uid AND `name` = 'Klinik Sehat Sentosa' LIMIT 1);
SET @c5 = (SELECT `id` FROM `customers` WHERE `user_id` = @demo_uid AND `name` = 'Agensi Kreatif Lintas Media' LIMIT 1);
SET @c6 = (SELECT `id` FROM `customers` WHERE `user_id` = @demo_uid AND `name` = 'Warung Teh Senja (Lama)' LIMIT 1);

SET @biz_name  = 'Studio Karya Digital Nusantara';
SET @biz_owner = 'Raka Pratama';
SET @biz_email = 'billing@karyadigital.example';
SET @biz_phone = '0812-0000-1234';
SET @biz_addr  = 'Jl. Braga Kreatif No. 42, Bandung, Jawa Barat 40111';
SET @pay_info  = 'Bank BCA (Dummy): 0000-1234-5678 a.n. Studio Karya Digital Nusantara\nBank Mandiri (Dummy): 0000-8765-4321 a.n. Raka Pratama';

-- INV-DEMO-0001 (5 bulan lalu, PAID, pajak 0%)
INSERT INTO `invoices` (
    `user_id`, `customer_id`, `invoice_number`, `issue_date`, `due_date`,
    `subtotal`, `discount_percent`, `discount_amount`, `tax_percent`, `tax_amount`, `total`,
    `status`, `notes`,
    `business_name_snapshot`, `business_owner_snapshot`, `business_email_snapshot`, `business_phone_snapshot`, `business_address_snapshot`, `payment_info_snapshot`,
    `customer_name_snapshot`, `customer_email_snapshot`, `customer_phone_snapshot`, `customer_address_snapshot`, `created_at`
) VALUES (
    @demo_uid, @c1, CONCAT('INV-', DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 5 MONTH), '%Y%m'), '-0001'),
    DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 5 MONTH), '%Y-%m-05'),
    DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 5 MONTH), '%Y-%m-19'),
    4500000.00, 0.00, 0.00, 0.00, 0.00, 4500000.00,
    'paid', 'Paket desain identitas merek lengkap.',
    @biz_name, @biz_owner, @biz_email, @biz_phone, @biz_addr, @pay_info,
    'PT Kopi Nusantara Sejahtera', 'finance@kopinusantara.example', '0811-0000-2001', 'Jl. Kemang Contoh No. 10, Jakarta Selatan',
    DATE_SUB(NOW(), INTERVAL 150 DAY)
);
SET @inv1 = LAST_INSERT_ID();
INSERT INTO `invoice_items` (`invoice_id`, `item_name`, `description`, `quantity`, `unit_price`, `subtotal`) VALUES
    (@inv1, 'Desain Logo & Brand Guideline', 'Termasuk 3 konsep awal dan revisi mayor', 1.00, 3000000.00, 3000000.00),
    (@inv1, 'Desain Kemasan Kopi 250g', '3 varian rasa siap cetak', 3.00, 500000.00, 1500000.00);
INSERT INTO `payments` (`invoice_id`, `amount`, `payment_date`, `payment_method`, `notes`) VALUES
    (@inv1, 4500000.00, DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 5 MONTH), '%Y-%m-14'), 'Transfer Bank', 'Pelunasan penuh via BCA');

-- INV-DEMO-0002 (4 bulan lalu, PAID, pelanggan nonaktif c6, pajak 0%)
INSERT INTO `invoices` (
    `user_id`, `customer_id`, `invoice_number`, `issue_date`, `due_date`,
    `subtotal`, `discount_percent`, `discount_amount`, `tax_percent`, `tax_amount`, `total`,
    `status`, `notes`,
    `business_name_snapshot`, `business_owner_snapshot`, `business_email_snapshot`, `business_phone_snapshot`, `business_address_snapshot`, `payment_info_snapshot`,
    `customer_name_snapshot`, `customer_email_snapshot`, `customer_phone_snapshot`, `customer_address_snapshot`, `created_at`
) VALUES (
    @demo_uid, @c6, CONCAT('INV-', DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 4 MONTH), '%Y%m'), '-0001'),
    DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 4 MONTH), '%Y-%m-08'),
    DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 4 MONTH), '%Y-%m-22'),
    2200000.00, 10.00, 220000.00, 0.00, 0.00, 1980000.00,
    'paid', 'Promo klien lama diskon 10%.',
    @biz_name, @biz_owner, @biz_email, @biz_phone, @biz_addr, @pay_info,
    'Warung Teh Senja (Lama)', 'info@tehsenja.example', '0817-0000-2006', 'Jl. Setiabudi Fiktif No. 5, Semarang',
    DATE_SUB(NOW(), INTERVAL 120 DAY)
);
SET @inv2 = LAST_INSERT_ID();
INSERT INTO `invoice_items` (`invoice_id`, `item_name`, `description`, `quantity`, `unit_price`, `subtotal`) VALUES
    (@inv2, 'Desain Menu & Poster Promosi', 'Layout digital dan siap cetak', 1.00, 1200000.00, 1200000.00),
    (@inv2, 'Foto Produk Minuman', 'Sesi foto 20 item menu', 1.00, 1000000.00, 1000000.00);
INSERT INTO `payments` (`invoice_id`, `amount`, `payment_date`, `payment_method`, `notes`) VALUES
    (@inv2, 1980000.00, DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 4 MONTH), '%Y-%m-18'), 'QRIS', 'Lunas via QRIS');

-- INV-DEMO-0003 (3 bulan lalu, PAID, diskon 5%, pajak 11%)
INSERT INTO `invoices` (
    `user_id`, `customer_id`, `invoice_number`, `issue_date`, `due_date`,
    `subtotal`, `discount_percent`, `discount_amount`, `tax_percent`, `tax_amount`, `total`,
    `status`, `notes`,
    `business_name_snapshot`, `business_owner_snapshot`, `business_email_snapshot`, `business_phone_snapshot`, `business_address_snapshot`, `payment_info_snapshot`,
    `customer_name_snapshot`, `customer_email_snapshot`, `customer_phone_snapshot`, `customer_address_snapshot`, `created_at`
) VALUES (
    @demo_uid, @c2, CONCAT('INV-', DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 3 MONTH), '%Y%m'), '-0001'),
    DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 3 MONTH), '%Y-%m-04'),
    DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 3 MONTH), '%Y-%m-18'),
    8000000.00, 5.00, 400000.00, 11.00, 836000.00, 8436000.00,
    'paid', 'Pembuatan website katalog batik.',
    @biz_name, @biz_owner, @biz_email, @biz_phone, @biz_addr, @pay_info,
    'CV Batik Srikandi Solo', 'admin@batiksrikandi.example', '0812-0000-2002', 'Jl. Slamet Demo No. 88, Surakarta',
    DATE_SUB(NOW(), INTERVAL 90 DAY)
);
SET @inv3 = LAST_INSERT_ID();
INSERT INTO `invoice_items` (`invoice_id`, `item_name`, `description`, `quantity`, `unit_price`, `subtotal`) VALUES
    (@inv3, 'Pengembangan Website Katalog', 'Desain responsif + manajemen produk', 1.00, 6500000.00, 6500000.00),
    (@inv3, 'Integrasi Formulir Pemesanan WA', 'Tombol pesan cepat per produk', 1.00, 1500000.00, 1500000.00);
INSERT INTO `payments` (`invoice_id`, `amount`, `payment_date`, `payment_method`, `notes`) VALUES
    (@inv3, 4000000.00, DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 3 MONTH), '%Y-%m-07'), 'Transfer Bank', 'Termin 1 (DP)'),
    (@inv3, 4436000.00, DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 3 MONTH), '%Y-%m-19'), 'Transfer Bank', 'Termin 2 (Pelunasan)');

-- INV-DEMO-0004 (2 bulan lalu, PAID, pajak 11%)
INSERT INTO `invoices` (
    `user_id`, `customer_id`, `invoice_number`, `issue_date`, `due_date`,
    `subtotal`, `discount_percent`, `discount_amount`, `tax_percent`, `tax_amount`, `total`,
    `status`, `notes`,
    `business_name_snapshot`, `business_owner_snapshot`, `business_email_snapshot`, `business_phone_snapshot`, `business_address_snapshot`, `payment_info_snapshot`,
    `customer_name_snapshot`, `customer_email_snapshot`, `customer_phone_snapshot`, `customer_address_snapshot`, `created_at`
) VALUES (
    @demo_uid, @c4, CONCAT('INV-', DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 2 MONTH), '%Y%m'), '-0001'),
    DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 2 MONTH), '%Y-%m-06'),
    DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 2 MONTH), '%Y-%m-20'),
    5500000.00, 0.00, 0.00, 11.00, 605000.00, 6105000.00,
    'paid', 'Maintenance sistem jadwal klinik.',
    @biz_name, @biz_owner, @biz_email, @biz_phone, @biz_addr, @pay_info,
    'Klinik Sehat Sentosa', 'billing@sehatsentosa.example', '0815-0000-2004', 'Jl. Pasteur Demo No. 23, Bandung',
    DATE_SUB(NOW(), INTERVAL 60 DAY)
);
SET @inv4 = LAST_INSERT_ID();
INSERT INTO `invoice_items` (`invoice_id`, `item_name`, `description`, `quantity`, `unit_price`, `subtotal`) VALUES
    (@inv4, 'Pemeliharaan & Backup Server', 'Bulan ke-1', 1.00, 2500000.00, 2500000.00),
    (@inv4, 'Penambahan Modul Antrian Pasien', 'Pengembangan & pengujian', 1.00, 3000000.00, 3000000.00);
INSERT INTO `payments` (`invoice_id`, `amount`, `payment_date`, `payment_method`, `notes`) VALUES
    (@inv4, 6105000.00, DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 2 MONTH), '%Y-%m-15'), 'Transfer Bank', 'Lunas sesuai PO');

-- INV-DEMO-0005 (1 bulan lalu, PAID, pajak 0%)
INSERT INTO `invoices` (
    `user_id`, `customer_id`, `invoice_number`, `issue_date`, `due_date`,
    `subtotal`, `discount_percent`, `discount_amount`, `tax_percent`, `tax_amount`, `total`,
    `status`, `notes`,
    `business_name_snapshot`, `business_owner_snapshot`, `business_email_snapshot`, `business_phone_snapshot`, `business_address_snapshot`, `payment_info_snapshot`,
    `customer_name_snapshot`, `customer_email_snapshot`, `customer_phone_snapshot`, `customer_address_snapshot`, `created_at`
) VALUES (
    @demo_uid, @c3, CONCAT('INV-', DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 1 MONTH), '%Y%m'), '-0001'),
    DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 1 MONTH), '%Y-%m-03'),
    DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 1 MONTH), '%Y-%m-17'),
    3200000.00, 0.00, 0.00, 0.00, 0.00, 3200000.00,
    'paid', 'Konten media sosial paket bulanan.',
    @biz_name, @biz_owner, @biz_email, @biz_phone, @biz_addr, @pay_info,
    'Toko Roti Harum Bakery', 'owner@rotiharum.example', '0813-0000-2003', 'Jl. Diponegoro Fiktif No. 15, Yogyakarta',
    DATE_SUB(NOW(), INTERVAL 35 DAY)
);
SET @inv5 = LAST_INSERT_ID();
INSERT INTO `invoice_items` (`invoice_id`, `item_name`, `description`, `quantity`, `unit_price`, `subtotal`) VALUES
    (@inv5, 'Desain Feed Instagram', '16 desain konten promo', 16.00, 150000.00, 2400000.00),
    (@inv5, 'Editing Video Reels', '4 video pendek vertikal', 4.00, 200000.00, 800000.00);
INSERT INTO `payments` (`invoice_id`, `amount`, `payment_date`, `payment_method`, `notes`) VALUES
    (@inv5, 3200000.00, DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 1 MONTH), '%Y-%m-12'), 'E-Wallet', 'Dibayar lunas');

-- INV-DEMO-0006 (1 bulan lalu, OVERDUE)
INSERT INTO `invoices` (
    `user_id`, `customer_id`, `invoice_number`, `issue_date`, `due_date`,
    `subtotal`, `discount_percent`, `discount_amount`, `tax_percent`, `tax_amount`, `total`,
    `status`, `notes`,
    `business_name_snapshot`, `business_owner_snapshot`, `business_email_snapshot`, `business_phone_snapshot`, `business_address_snapshot`, `payment_info_snapshot`,
    `customer_name_snapshot`, `customer_email_snapshot`, `customer_phone_snapshot`, `customer_address_snapshot`, `created_at`
) VALUES (
    @demo_uid, @c5, CONCAT('INV-', DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 1 MONTH), '%Y%m'), '-0002'),
    DATE_SUB(CURDATE(), INTERVAL 32 DAY),
    DATE_SUB(CURDATE(), INTERVAL 12 DAY),
    4200000.00, 0.00, 0.00, 11.00, 462000.00, 4662000.00,
    'overdue', 'Harap konfirmasi setelah transfer dilakukan.',
    @biz_name, @biz_owner, @biz_email, @biz_phone, @biz_addr, @pay_info,
    'Agensi Kreatif Lintas Media', 'accounts@lintasmedia.example', '0816-0000-2005', 'Jl. Basuki Contoh No. 7, Surabaya',
    DATE_SUB(NOW(), INTERVAL 32 DAY)
);
SET @inv6 = LAST_INSERT_ID();
INSERT INTO `invoice_items` (`invoice_id`, `item_name`, `description`, `quantity`, `unit_price`, `subtotal`) VALUES
    (@inv6, 'Slicing UI/UX Landing Page', 'HTML5 + Bootstrap 5 responsif', 2.00, 2100000.00, 4200000.00);

-- INV-DEMO-0007 (bulan ini, SENT dengan pembayaran sebagian / DP)
INSERT INTO `invoices` (
    `user_id`, `customer_id`, `invoice_number`, `issue_date`, `due_date`,
    `subtotal`, `discount_percent`, `discount_amount`, `tax_percent`, `tax_amount`, `total`,
    `status`, `notes`,
    `business_name_snapshot`, `business_owner_snapshot`, `business_email_snapshot`, `business_phone_snapshot`, `business_address_snapshot`, `payment_info_snapshot`,
    `customer_name_snapshot`, `customer_email_snapshot`, `customer_phone_snapshot`, `customer_address_snapshot`, `created_at`
) VALUES (
    @demo_uid, @c1, CONCAT('INV-', DATE_FORMAT(CURDATE(), '%Y%m'), '-0001'),
    DATE_SUB(CURDATE(), INTERVAL 5 DAY),
    DATE_ADD(CURDATE(), INTERVAL 10 DAY),
    10000000.00, 10.00, 1000000.00, 11.00, 990000.00, 9990000.00,
    'sent', 'DP 50% diterima, sisa tagihan setelah serah terima.',
    @biz_name, @biz_owner, @biz_email, @biz_phone, @biz_addr, @pay_info,
    'PT Kopi Nusantara Sejahtera', 'finance@kopinusantara.example', '0811-0000-2001', 'Jl. Kemang Contoh No. 10, Jakarta Selatan',
    DATE_SUB(NOW(), INTERVAL 5 DAY)
);
SET @inv7 = LAST_INSERT_ID();
INSERT INTO `invoice_items` (`invoice_id`, `item_name`, `description`, `quantity`, `unit_price`, `subtotal`) VALUES
    (@inv7, 'Sistem Pemesanan Wholesale B2B', 'Pengembangan backend & dashboard admin', 1.00, 8000000.00, 8000000.00),
    (@inv7, 'Pelatihan Tim Operasional', '2 sesi workshop online', 2.00, 1000000.00, 2000000.00);
INSERT INTO `payments` (`invoice_id`, `amount`, `payment_date`, `payment_method`, `notes`) VALUES
    (@inv7, 5000000.00, DATE_SUB(CURDATE(), INTERVAL 3 DAY), 'Transfer Bank', 'DP awal proyek B2B');

-- INV-DEMO-0008 (bulan ini, SENT belum ada pembayaran)
INSERT INTO `invoices` (
    `user_id`, `customer_id`, `invoice_number`, `issue_date`, `due_date`,
    `subtotal`, `discount_percent`, `discount_amount`, `tax_percent`, `tax_amount`, `total`,
    `status`, `notes`,
    `business_name_snapshot`, `business_owner_snapshot`, `business_email_snapshot`, `business_phone_snapshot`, `business_address_snapshot`, `payment_info_snapshot`,
    `customer_name_snapshot`, `customer_email_snapshot`, `customer_phone_snapshot`, `customer_address_snapshot`, `created_at`
) VALUES (
    @demo_uid, @c2, CONCAT('INV-', DATE_FORMAT(CURDATE(), '%Y%m'), '-0002'),
    DATE_SUB(CURDATE(), INTERVAL 2 DAY),
    DATE_ADD(CURDATE(), INTERVAL 14 DAY),
    2750000.00, 0.00, 0.00, 0.00, 0.00, 2750000.00,
    'sent', 'Pembayaran maksimal 14 hari kalender.',
    @biz_name, @biz_owner, @biz_email, @biz_phone, @biz_addr, @pay_info,
    'CV Batik Srikandi Solo', 'admin@batiksrikandi.example', '0812-0000-2002', 'Jl. Slamet Demo No. 88, Surakarta',
    DATE_SUB(NOW(), INTERVAL 2 DAY)
);
SET @inv8 = LAST_INSERT_ID();
INSERT INTO `invoice_items` (`invoice_id`, `item_name`, `description`, `quantity`, `unit_price`, `subtotal`) VALUES
    (@inv8, 'Pemotretan Katalog Koleksi Baru', 'Setengah hari + editing 25 foto', 1.00, 2000000.00, 2000000.00),
    (@inv8, 'Retouch Tambahan', '5 foto detail motif', 5.00, 150000.00, 750000.00);

-- INV-DEMO-0009 (bulan ini, DRAFT)
INSERT INTO `invoices` (
    `user_id`, `customer_id`, `invoice_number`, `issue_date`, `due_date`,
    `subtotal`, `discount_percent`, `discount_amount`, `tax_percent`, `tax_amount`, `total`,
    `status`, `notes`,
    `business_name_snapshot`, `business_owner_snapshot`, `business_email_snapshot`, `business_phone_snapshot`, `business_address_snapshot`, `payment_info_snapshot`,
    `customer_name_snapshot`, `customer_email_snapshot`, `customer_phone_snapshot`, `customer_address_snapshot`, `created_at`
) VALUES (
    @demo_uid, @c4, CONCAT('INV-', DATE_FORMAT(CURDATE(), '%Y%m'), '-0003'),
    CURDATE(),
    DATE_ADD(CURDATE(), INTERVAL 14 DAY),
    1800000.00, 0.00, 0.00, 11.00, 198000.00, 1998000.00,
    'draft', 'Draft tagihan pembaruan brosur layanan.',
    @biz_name, @biz_owner, @biz_email, @biz_phone, @biz_addr, @pay_info,
    'Klinik Sehat Sentosa', 'billing@sehatsentosa.example', '0815-0000-2004', 'Jl. Pasteur Demo No. 23, Bandung',
    NOW()
);
SET @inv9 = LAST_INSERT_ID();
INSERT INTO `invoice_items` (`invoice_id`, `item_name`, `description`, `quantity`, `unit_price`, `subtotal`) VALUES
    (@inv9, 'Desain Brosur Lipat 3', 'Termasuk copywriting singkat', 1.50, 1200000.00, 1800000.00);

-- INV-DEMO-0010 (1 bulan lalu, CANCELLED)
INSERT INTO `invoices` (
    `user_id`, `customer_id`, `invoice_number`, `issue_date`, `due_date`,
    `subtotal`, `discount_percent`, `discount_amount`, `tax_percent`, `tax_amount`, `total`,
    `status`, `notes`,
    `business_name_snapshot`, `business_owner_snapshot`, `business_email_snapshot`, `business_phone_snapshot`, `business_address_snapshot`, `payment_info_snapshot`,
    `customer_name_snapshot`, `customer_email_snapshot`, `customer_phone_snapshot`, `customer_address_snapshot`, `created_at`
) VALUES (
    @demo_uid, @c3, CONCAT('INV-', DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 1 MONTH), '%Y%m'), '-0003'),
    DATE_SUB(CURDATE(), INTERVAL 25 DAY),
    DATE_SUB(CURDATE(), INTERVAL 11 DAY),
    1500000.00, 0.00, 0.00, 0.00, 0.00, 1500000.00,
    'cancelled', 'Dibatalkan karena revisi ruang lingkup proyek.',
    @biz_name, @biz_owner, @biz_email, @biz_phone, @biz_addr, @pay_info,
    'Toko Roti Harum Bakery', 'owner@rotiharum.example', '0813-0000-2003', 'Jl. Diponegoro Fiktif No. 15, Yogyakarta',
    DATE_SUB(NOW(), INTERVAL 25 DAY)
);
SET @inv10 = LAST_INSERT_ID();
INSERT INTO `invoice_items` (`invoice_id`, `item_name`, `description`, `quantity`, `unit_price`, `subtotal`) VALUES
    (@inv10, 'Paket Banner Ramadhan (Batal)', 'Dibatalkan sebelum produksi', 1.00, 1500000.00, 1500000.00);
