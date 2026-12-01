<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class SfaMasterSeeder extends Seeder
{
    public function run(): void
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');

        // 1. USERS (Role disesuaikan dengan CHECK constraint & password di-hash)
        DB::table('users')->truncate();
        DB::table('users')->insert([
            ['id' => 1,  'nama' => 'Raka Pratama (Admin)',    'email' => 'admin@sfa.co.id',      'password' => Hash::make('Admin123'),   'role' => 'Admin',      'status' => 'active'],
            ['id' => 2,  'nama' => 'Budi Santoso (SPV 1)',    'email' => 'supervisor@sfa.co.id', 'password' => Hash::make('Super123'),   'role' => 'Supervisor', 'status' => 'active'],
            ['id' => 3,  'nama' => 'Andi Wijaya',             'email' => 'sales1@sfa.co.id',     'password' => Hash::make('Sales123'),   'role' => 'Sales',      'status' => 'active'],
            ['id' => 4,  'nama' => 'Cindy Claudia (Finance)', 'email' => 'finance@sfa.co.id',    'password' => Hash::make('Finance123'), 'role' => 'Finance',    'status' => 'active'],
            ['id' => 5,  'nama' => 'Sari Wulandari (SPV 2)',  'email' => 'sari.spv@sfa.co.id',   'password' => Hash::make('Super123'),   'role' => 'Supervisor', 'status' => 'active'],
            ['id' => 6,  'nama' => 'Rina Kusuma',             'email' => 'sales2@sfa.co.id',     'password' => Hash::make('Sales123'),   'role' => 'Sales',      'status' => 'active'],
            ['id' => 7,  'nama' => 'Dimas Prakoso',           'email' => 'sales3@sfa.co.id',     'password' => Hash::make('Sales123'),   'role' => 'Sales',      'status' => 'active'],
            ['id' => 8,  'nama' => 'Eko Prasetyo',            'email' => 'sales4@sfa.co.id',     'password' => Hash::make('Sales123'),   'role' => 'Sales',      'status' => 'active'],
            ['id' => 9,  'nama' => 'Maya Sari Dewi',          'email' => 'sales5@sfa.co.id',     'password' => Hash::make('Sales123'),   'role' => 'Sales',      'status' => 'active'],
            ['id' => 10, 'nama' => 'Fajar Hidayat',           'email' => 'sales6@sfa.co.id',     'password' => Hash::make('Sales123'),   'role' => 'Sales',      'status' => 'active'],
            ['id' => 11, 'nama' => 'Linda Kurniawan',         'email' => 'sales7@sfa.co.id',     'password' => Hash::make('Sales123'),   'role' => 'Sales',      'status' => 'active'],
            ['id' => 12, 'nama' => 'Hendra Setiawan',         'email' => 'finance2@sfa.co.id',   'password' => Hash::make('Finance123'), 'role' => 'Finance',    'status' => 'active'],
            ['id' => 13, 'nama' => 'Aulia Rahma',             'email' => 'spv3@sfa.co.id',       'password' => Hash::make('Super123'),   'role' => 'Supervisor', 'status' => 'active'],
            ['id' => 14, 'nama' => 'Sales Umum',              'email' => 'sales@sfa.co.id',      'password' => Hash::make('Sales123'),   'role' => 'Sales',      'status' => 'active'],
        ]);

        // 2. AREA KERJA
        DB::table('area_kerja')->truncate();
        DB::table('area_kerja')->insert([
            ['id' => 1, 'kode_area' => 'AR-YK1', 'nama_wilayah' => 'Area Jogja Pusat & Malioboro',    'kategori_area' => 'Urban',     'deskripsi_area' => 'Danurejan, Gondokusuman, Kraton, Malioboro', 'latitude' => -7.7956, 'longitude' => 110.3695, 'radius_km' => 5, 'status' => 'active'],
            ['id' => 2, 'kode_area' => 'AR-YK2', 'nama_wilayah' => 'Area Sleman Timur & Kampus',      'kategori_area' => 'Urban',     'deskripsi_area' => 'Gejayan, Seturan, Condongcatur, Kaliurang',  'latitude' => -7.7681, 'longitude' => 110.3789, 'radius_km' => 6, 'status' => 'active'],
            ['id' => 3, 'kode_area' => 'AR-YK3', 'nama_wilayah' => 'Area Bantul & Wisata Selatan',    'kategori_area' => 'Sub-urban', 'deskripsi_area' => 'Bantul Kota, Sewon, Imogiri, Parangtritis',  'latitude' => -7.8680, 'longitude' => 110.3380, 'radius_km' => 7, 'status' => 'active'],
            ['id' => 4, 'kode_area' => 'AR-YK4', 'nama_wilayah' => 'Area Sleman Barat & Kulon Progo', 'kategori_area' => 'Sub-urban', 'deskripsi_area' => 'Godean, Mlati Barat, Wates, Sentolo',        'latitude' => -7.7850, 'longitude' => 110.2850, 'radius_km' => 8, 'status' => 'active'],
            ['id' => 5, 'kode_area' => 'AR-YK5', 'nama_wilayah' => 'Area Gunungkidul & Wonosari',     'kategori_area' => 'Rural',     'deskripsi_area' => 'Wonosari, Panggang, Tanjungsari, Playen',    'latitude' => -7.8050, 'longitude' => 110.5980, 'radius_km' => 9, 'status' => 'active'],
            ['id' => 6, 'kode_area' => 'AR-YK6', 'nama_wilayah' => 'Area Sleman Utara & Klaten',      'kategori_area' => 'Sub-urban', 'deskripsi_area' => 'Klidon, Ngaglik, Sleman Utara, Prambanan',   'latitude' => -7.7180, 'longitude' => 110.4180, 'radius_km' => 7, 'status' => 'active'],
        ]);

        // 3. SUPERVISORS & SALES (Relasi user_id terhubung)
        DB::table('supervisors')->truncate();
        DB::table('supervisors')->insert([
            ['id' => 1, 'user_id' => 2,  'nik' => '3201012307850001', 'nama' => 'Budi Santoso',   'email' => 'supervisor@sfa.co.id', 'kontak' => '081200000002', 'penanggung_jawab_area' => 'Area Jogja Pusat & Sleman Timur', 'status' => 'active'],
            ['id' => 2, 'user_id' => 5,  'nik' => '3201024808900002', 'nama' => 'Sari Wulandari', 'email' => 'sari.spv@sfa.co.id',   'kontak' => '081200000005', 'penanggung_jawab_area' => 'Area Bantul & Kulon Progo',       'status' => 'active'],
            ['id' => 3, 'user_id' => 13, 'nik' => '3201031109850003', 'nama' => 'Aulia Rahma',    'email' => 'spv3@sfa.co.id',       'kontak' => '081200000013', 'penanggung_jawab_area' => 'Area Gunungkidul & Klaten',       'status' => 'active'],
        ]);

        DB::table('sales')->truncate();
        DB::table('sales')->insert([
            ['id' => 1, 'user_id' => 3,  'supervisor_id' => 1, 'area_kerja_id' => 1, 'nik' => '3201012509980001', 'nama' => 'Andi Wijaya',     'email' => 'sales1@sfa.co.id', 'kontak' => '081200000003', 'target_sales' => 60000000, 'status' => 'active'],
            ['id' => 2, 'user_id' => 6,  'supervisor_id' => 1, 'area_kerja_id' => 2, 'nik' => '3201024509950002', 'nama' => 'Rina Kusuma',     'email' => 'sales2@sfa.co.id', 'kontak' => '081200000006', 'target_sales' => 55000000, 'status' => 'active'],
            ['id' => 3, 'user_id' => 7,  'supervisor_id' => 2, 'area_kerja_id' => 3, 'nik' => '3201031709970003', 'nama' => 'Dimas Prakoso',   'email' => 'sales3@sfa.co.id', 'kontak' => '081200000007', 'target_sales' => 50000000, 'status' => 'active'],
            ['id' => 4, 'user_id' => 8,  'supervisor_id' => 2, 'area_kerja_id' => 4, 'nik' => '3201041108960004', 'nama' => 'Eko Prasetyo',    'email' => 'sales4@sfa.co.id', 'kontak' => '081200000008', 'target_sales' => 45000000, 'status' => 'active'],
            ['id' => 5, 'user_id' => 9,  'supervisor_id' => 3, 'area_kerja_id' => 5, 'nik' => '3201052109990005', 'nama' => 'Maya Sari Dewi',  'email' => 'sales5@sfa.co.id', 'kontak' => '081200000009', 'target_sales' => 40000000, 'status' => 'active'],
            ['id' => 6, 'user_id' => 10, 'supervisor_id' => 3, 'area_kerja_id' => 6, 'nik' => '3201061409960006', 'nama' => 'Fajar Hidayat',   'email' => 'sales6@sfa.co.id', 'kontak' => '081200000010', 'target_sales' => 38000000, 'status' => 'active'],
            ['id' => 7, 'user_id' => 11, 'supervisor_id' => 1, 'area_kerja_id' => 2, 'nik' => '3201070909940007', 'nama' => 'Linda Kurniawan', 'email' => 'sales7@sfa.co.id', 'kontak' => '081200000011', 'target_sales' => 42000000, 'status' => 'active'],
        ]);

        // 4. PERUSAHAAN & BANK
        DB::table('perusahaan')->truncate();
        DB::table('perusahaan')->insert([
            [
                'id' => 1,
                'nama_perusahaan' => 'PT Distribusi Nusantara Mandiri',
                'npwp' => '01.234.567.8-901.000',
                'nama_npwp' => 'PT Distribusi Nusantara Mandiri',
                'alamat_npwp' => 'Kawasan Industri Sleman, Jl. Magelang KM 9.5, Mlati, Sleman, D.I. Yogyakarta 55285',
                'alamat' => 'Kawasan Industri Sleman, Jl. Magelang KM 9.5, Mlati, Sleman, D.I. Yogyakarta 55285',
                'kontak' => '0274-885912',
                'email' => 'corporate@distribusinusantara.co.id',
            ],
        ]);

        DB::table('bank')->truncate();
        DB::table('bank')->insert([
            ['id' => 1, 'kategori' => 'Perusahaan', 'nama_bank' => 'Bank Central Asia (BCA)',      'no_rekening' => '8465019283',      'atas_nama_rekening' => 'PT Distribusi Nusantara Mandiri', 'is_active' => true],
            ['id' => 2, 'kategori' => 'Perusahaan', 'nama_bank' => 'Bank Rakyat Indonesia (BRI)',  'no_rekening' => '012301002345508', 'atas_nama_rekening' => 'PT Distribusi Nusantara Mandiri', 'is_active' => true],
            ['id' => 3, 'kategori' => 'Perusahaan', 'nama_bank' => 'Bank Mandiri',                 'no_rekening' => '1370019827364',   'atas_nama_rekening' => 'PT Distribusi Nusantara Mandiri', 'is_active' => true],
            ['id' => 4, 'kategori' => 'Perusahaan', 'nama_bank' => 'Bank Negara Indonesia (BNI)',  'no_rekening' => '0981726354',      'atas_nama_rekening' => 'PT Distribusi Nusantara Mandiri', 'is_active' => true],
            ['id' => 5, 'kategori' => 'Perusahaan', 'nama_bank' => 'Bank Syariah Indonesia (BSI)', 'no_rekening' => '7100829182',      'atas_nama_rekening' => 'PT Distribusi Nusantara Mandiri', 'is_active' => true],
        ]);

        // 5. GUDANG, KATEGORI & SATUAN PRODUK
        DB::table('gudang')->truncate();
        DB::table('gudang')->insert([
            ['id' => 1, 'kode_gudang' => 'GDG-SLM', 'nama_gudang' => 'Gudang Pusat Logistik Sleman',  'alamat' => 'Jl. Magelang KM 9.5, Mlati, Sleman',         'is_utama' => true,  'status' => 'active'],
            ['id' => 2, 'kode_gudang' => 'GDG-YK1', 'nama_gudang' => 'Gudang Hub Yogyakarta Kota',    'alamat' => 'Jl. Solo KM 4.5, Gondokusuman, Yogyakarta', 'is_utama' => false, 'status' => 'active'],
            ['id' => 3, 'kode_gudang' => 'GDG-BTL', 'nama_gudang' => 'Gudang Distribusi Bantul Hub',  'alamat' => 'Kawasan Industri Piyungan, Bantul',         'is_utama' => false, 'status' => 'active'],
        ]);

        DB::table('kategori_produk')->truncate();
        DB::table('kategori_produk')->insert([
            ['id' => 1, 'kode_kategori' => 'KAT-01', 'nama_kategori' => 'Minuman',             'deskripsi' => 'Produk minuman kemasan & sachet',      'is_active' => true],
            ['id' => 2, 'kode_kategori' => 'KAT-02', 'nama_kategori' => 'Snack',               'deskripsi' => 'Makanan ringan, biskuit, wafer',       'is_active' => true],
            ['id' => 3, 'kode_kategori' => 'KAT-03', 'nama_kategori' => 'Sembako',             'deskripsi' => 'Kebutuhan pokok harian',               'is_active' => true],
            ['id' => 4, 'kode_kategori' => 'KAT-04', 'nama_kategori' => 'Perawatan Diri',      'deskripsi' => 'Sabun, sampo, pasta gigi, kebersihan', 'is_active' => true],
            ['id' => 5, 'kode_kategori' => 'KAT-05', 'nama_kategori' => 'Bumbu Dapur',         'deskripsi' => 'Kecap, saus, penyedap',                'is_active' => true],
            ['id' => 6, 'kode_kategori' => 'KAT-06', 'nama_kategori' => 'Rokok',               'deskripsi' => 'Produk tembakau',                      'is_active' => true],
            ['id' => 7, 'kode_kategori' => 'KAT-07', 'nama_kategori' => 'Susu & Makanan Bayi', 'deskripsi' => 'Susu bubuk & nutrisi',                 'is_active' => true],
        ]);

        DB::table('satuan_produk')->truncate();
        DB::table('satuan_produk')->insert([
            ['id' => 1, 'kode_satuan' => 'PCS', 'nama_satuan' => 'Pcs',     'deskripsi' => 'Satuan eceran terkecil', 'is_active' => true],
            ['id' => 2, 'kode_satuan' => 'KTN', 'nama_satuan' => 'Karton',  'deskripsi' => 'Kemasan dus besar',      'is_active' => true],
            ['id' => 3, 'kode_satuan' => 'RCG', 'nama_satuan' => 'Renceng', 'deskripsi' => 'Kemasan renteng sachet', 'is_active' => true],
            ['id' => 4, 'kode_satuan' => 'BOX', 'nama_satuan' => 'Box',     'deskripsi' => 'Kemasan kotak kecil',    'is_active' => true],
            ['id' => 5, 'kode_satuan' => 'SAK', 'nama_satuan' => 'Sak',     'deskripsi' => 'Kemasan karung',         'is_active' => true],
            ['id' => 6, 'kode_satuan' => 'BKS', 'nama_satuan' => 'Bungkus', 'deskripsi' => 'Kemasan bungkus rokok',  'is_active' => true],
        ]);

        // 6. KATEGORI PROSPEK, JENIS TUGAS & TEMPLATE AUDIT
        DB::table('kategori_prospek')->truncate();
        DB::table('kategori_prospek')->insert([
            ['id' => 1, 'nama_kategori' => 'Hot Lead (Prioritas Tinggi)',  'deskripsi' => 'Potensi omzet > Rp 25 Juta/bulan, closing <= 3 hari',             'prioritas' => 'Tinggi', 'status' => 'active'],
            ['id' => 2, 'nama_kategori' => 'Warm Lead (Prioritas Sedang)', 'deskripsi' => 'Potensi omzet Rp 10-25 Juta/bulan, butuh presentasi & negosiasi', 'prioritas' => 'Sedang', 'status' => 'active'],
            ['id' => 3, 'nama_kategori' => 'Cold Lead (Prospek Awal)',     'deskripsi' => 'Toko baru buka atau baru terdata oleh tim survey',                'prioritas' => 'Rendah', 'status' => 'active'],
        ]);

        DB::table('jenis_tugas')->truncate();
        DB::table('jenis_tugas')->insert([
            ['id' => 1, 'nama_tugas' => 'Penjualan / Entry Order',  'tipe_aktivitas' => 'order',   'deskripsi' => 'Pencatatan pesanan produk dan restock toko',        'estimasi_menit' => 20, 'status' => 'active'],
            ['id' => 2, 'nama_tugas' => 'Audit Fisik & Stok Toko',  'tipe_aktivitas' => 'audit',   'deskripsi' => 'Verifikasi kondisi toko fisik dan stok fisik',      'estimasi_menit' => 25, 'status' => 'active'],
            ['id' => 3, 'nama_tugas' => 'Dokumentasi Foto Display', 'tipe_aktivitas' => 'display', 'deskripsi' => 'Pemotretan pajangan produk & materi promosi POSM',  'estimasi_menit' => 10, 'status' => 'active'],
            ['id' => 4, 'nama_tugas' => 'Penagihan Piutang Toko',   'tipe_aktivitas' => 'billing', 'deskripsi' => 'Penagihan invoice tempo & tanda terima pembayaran', 'estimasi_menit' => 15, 'status' => 'active'],
        ]);

        DB::table('audit_form_templates')->truncate();
        DB::table('audit_form_templates')->insert([
            ['id' => 1, 'judul_form' => 'Formulir Audit Fisik & Display Outlet', 'deskripsi' => 'Standar penilaian kebersihan, kondisi toko, pencahayaan, penataan, dan POSM', 'versi' => 'v1.0', 'is_active' => true],
        ]);

        DB::table('audit_questions')->truncate();
        DB::table('audit_questions')->insert([
            ['id' => 1, 'template_id' => 1, 'pertanyaan' => 'Kebersihan area pajangan produk',    'tipe_jawaban' => 'Skala 1-3', 'bobot_nilai' => 3, 'is_mandatory' => true, 'version_number' => 1, 'is_active' => true],
            ['id' => 2, 'template_id' => 1, 'pertanyaan' => 'Kondisi fisik toko',                'tipe_jawaban' => 'Skala 1-3', 'bobot_nilai' => 3, 'is_mandatory' => true, 'version_number' => 1, 'is_active' => true],
            ['id' => 3, 'template_id' => 1, 'pertanyaan' => 'Pencahayaan & sirkulasi udara',      'tipe_jawaban' => 'Skala 1-3', 'bobot_nilai' => 3, 'is_mandatory' => true, 'version_number' => 1, 'is_active' => true],
            ['id' => 4, 'template_id' => 1, 'pertanyaan' => 'Kerapian penataan produk',           'tipe_jawaban' => 'Skala 1-3', 'bobot_nilai' => 3, 'is_mandatory' => true, 'version_number' => 1, 'is_active' => true],
            ['id' => 5, 'template_id' => 1, 'pertanyaan' => 'Ketersediaan materi promosi (POSM)', 'tipe_jawaban' => 'Skala 1-3', 'bobot_nilai' => 3, 'is_mandatory' => true, 'version_number' => 1, 'is_active' => true],
        ]);

        DB::statement('SET FOREIGN_KEY_CHECKS=1;');
    }
}