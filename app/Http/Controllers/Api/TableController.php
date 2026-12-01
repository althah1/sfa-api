<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class TableController extends Controller
{
    private array $allowedTables = [
        'users', 'reset_passwords', 'bank', 'perusahaan', 'area_kerja',
        'supervisors', 'sales', 'kategori_produk', 'satuan_produk', 'produk',
        'produk_satuan', 'gudang', 'produk_gudang', 'riwayat_mutasi_stok',
        'produk_harga_log', 'supplier', 'supplier_produk', 'outlet',
        'kategori_prospek', 'prospek', 'jenis_tugas', 'tugas',
        'rute_kunjungan', 'riwayat_gps_sales', 'quotations', 'quotation_details',
        'orders', 'order_details', 'audit_form_templates', 'audit_questions',
        'audit_survey', 'audit_answers', 'audit_stock_take', 'invoices',
        'invoice_bank', 'invoice_details', 'pembayaran_invoice',
        'riwayat_status_invoice', 'notifikasi',
    ];

    private array $tableAliases = [
        'outlets' => 'outlet',
        'areas' => 'area_kerja',
        'satuan' => 'satuan_produk',
        'supervisor' => 'supervisors',
        'tugas_sales' => 'tugas',
        'audit_templates' => 'audit_form_templates',
    ];

    private function resolveTable(string $table): ?string
    {
        $real = $this->tableAliases[$table] ?? $table;
        return in_array($real, $this->allowedTables, true) && Schema::hasTable($real) ? $real : null;
    }

    // Terjemahkan baris dari seed.js / React -> Kolom asli MySQL
    private function toSqlRow(string $table, array $data, bool $isUpdate = false): array
    {
        $commonMap = [
            'name' => 'nama',
            'telepon' => 'kontak',
            'phone' => 'kontak',
            'area_id' => 'area_kerja_id',
            'stok_aktual' => 'stok',
            'jumlah_dasar' => 'jumlah',
            'no_quotation' => 'nomor_quotation',
            'no_order' => 'nomor_order',
            'no_invoice' => 'nomor_invoice',
            'no_audit' => 'nomor_audit',
            'total_akhir' => 'grand_total',
            'total_tagihan' => 'grand_total',
            'qty' => 'kuantitas',
            'nominal' => 'jumlah_bayar',
            'survey_id' => 'audit_survey_id',
            'skor' => 'skor_diperoleh',
            'sku' => 'kode_produk',
            'atas_nama' => 'atas_nama_rekening',
            'target_penjualan' => 'target_sales',
            'tipe' => $table === 'jenis_tugas' ? 'tipe' : ($table === 'tugas' ? 'jenis_tugas' : 'tipe'),
            'metode_pembayaran' => $table === 'pembayaran_invoice' ? 'metode_bayar' : 'metode_pembayaran',
        ];

        // Pemetaan spesifik per tabel
        $tableSpecific = match ($table) {
            'area_kerja'      => ['kode' => 'kode_area', 'nama' => 'nama_wilayah', 'deskripsi' => 'deskripsi_area'],
            'outlet'          => [
                'kode' => 'kode_outlet',
                'nama' => 'nama_outlet',
                'pemilik' => 'nama_pemilik',
                'kategori_outlet' => 'kategori',
                'kategori' => 'kategori_outlet',
            ],
            'produk'          => ['kode' => 'kode_produk', 'nama' => 'nama_produk'],
            'kategori_produk' => ['kode' => 'kode_kategori', 'nama' => 'nama_kategori'],
            'satuan_produk'   => ['kode' => 'kode_satuan', 'nama' => 'nama_satuan'],
            'gudang'          => ['kode' => 'kode_gudang', 'nama' => 'nama_gudang'],
            'supplier'        => ['kode' => 'kode_supplier', 'nama_supplier' => 'nama'],
            'bank'            => ['nama' => 'nama_bank'],
            'perusahaan'      => ['nama' => 'nama_perusahaan'],
            'kategori_prospek'=> ['kode' => 'kode_kategori', 'nama' => 'nama_kategori', 'nama_kategori' => 'nama'],
            'prospek'         => ['nama' => 'nama_prospek', 'pemilik' => 'nama_pemilik'],
            'jenis_tugas'     => [
                'kode' => 'kode',
                'nama' => 'nama',
            ],
            'tugas'           => [
                'tipe' => 'jenis_tugas',
                'jenis_tugas' => 'jenis_tugas',
            ],
            'audit_form_templates' => ['nama' => 'judul_form'],
            'audit_questions' => ['skor_maksimal' => 'bobot_nilai', 'is_required' => 'is_mandatory'],
            'riwayat_mutasi_stok' => ['saldo_akhir' => 'stok_sesudah'],
            default           => [],
        };

        // Terapkan specific map dulu agar tidak tertimpa commonMap
        foreach ($tableSpecific as $from => $to) {
            if (array_key_exists($from, $data) && !array_key_exists($to, $data)) {
                $data[$to] = $data[$from];
            }
        }
        foreach ($commonMap as $from => $to) {
            if (array_key_exists($from, $data) && !array_key_exists($to, $data)) {
                $data[$to] = $data[$from];
            }
        }

        // Penyesuaian khusus tabel tugas & foreign key jenis_tugas_id yang aman
        if ($table === 'tugas') {
            $val = $data['tipe'] ?? ($data['jenis_tugas'] ?? 'order');
            $data['jenis_tugas'] = $val;

            if (Schema::hasColumn('tugas', 'jenis_tugas_id')) {
                $jtId = null;
                $cols = Schema::getColumnListing('jenis_tugas');

                if (is_numeric($val)) {
                    $jtId = DB::table('jenis_tugas')->where('id', (int) $val)->value('id');
                } else {
                    $query = DB::table('jenis_tugas');
                    $first = true;
                    foreach (['tipe', 'nama', 'kode'] as $c) {
                        if (in_array($c, $cols, true)) {
                            if ($first) {
                                $query->where($c, $val);
                                $first = false;
                            } else {
                                $query->orWhere($c, $val);
                            }
                        }
                    }
                    $jtId = $query->value('id');
                }

                // Fallback aman ambil ID pertama jika tidak ditemukan
                $data['jenis_tugas_id'] = $jtId ?: (DB::table('jenis_tugas')->value('id') ?? 1);
            }
        }

        // Penyesuaian nilai sesuai CHECK constraint & tipe kolom MySQL
        if ($table === 'users') {
            if (isset($data['role'])) $data['role'] = ucfirst(strtolower($data['role']));
            if (isset($data['password']) && !str_starts_with($data['password'], '$2y$')) {
                $data['password'] = Hash::make($data['password']);
            }
        }
        if ($table === 'orders' && isset($data['status']) && !isset($data['status_order'])) {
            $data['status_order'] = $data['status'];
        }
        if ($table === 'bank') {
            $data['kategori'] = $data['kategori'] ?? 'Perusahaan';
            if (isset($data['status'])) $data['is_active'] = ($data['status'] === 'active');
        }
        if (in_array($table, ['kategori_produk', 'satuan_produk', 'kategori_prospek', 'jenis_tugas'], true) && isset($data['status'])) {
            $data['is_active'] = ($data['status'] === 'active' || $data['status'] === 1 || $data['status'] === true);
        }
        if (in_array($table, ['supervisors', 'sales'], true) && !isset($data['user_id']) && isset($data['email'])) {
            $data['user_id'] = DB::table('users')->where('email', $data['email'])->value('id');
        }
        if ($table === 'supervisors') {
            $areaId = $data['area_id'] ?? ($data['area_kerja_id'] ?? null);
            if ($areaId && empty($data['penanggung_jawab_area'])) {
                $areaName = DB::table('area_kerja')->where('id', $areaId)->value('nama_wilayah');
                $data['penanggung_jawab_area'] = $areaName ?: (string) $areaId;
            }
        }
        if ($table === 'supplier') {
            if (empty($data['bank_id'])) {
                $data['bank_id'] = null;
            }

            $rawPic = $data['supervisor_id']
                ?? $data['pic_id']
                ?? $data['spv_id']
                ?? $data['pic']
                ?? $data['nama_pic']
                ?? null;

            $resolvedSpvId = null;

            if (!empty($rawPic)) {
                if (is_numeric($rawPic)) {
                    $numId = (int) $rawPic;
                    $resolvedSpvId = DB::table('supervisors')->where('id', $numId)->value('id')
                        ?? DB::table('supervisors')->where('user_id', $numId)->value('id');
                } elseif (is_string($rawPic)) {
                    $resolvedSpvId = DB::table('supervisors')
                        ->where('nama', 'like', '%' . trim($rawPic) . '%')
                        ->value('id');
                }
            }

            $data['supervisor_id'] = $resolvedSpvId ?: DB::table('supervisors')->value('id');
        }

        // Bersihkan format timestamp ISO jika ada
        foreach ($data as $k => $v) {
            if (is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}/', $v)) {
                $data[$k] = str_replace('T', ' ', substr($v, 0, 19));
            }
        }

        // Filter kolom sesuai struktur MySQL & cegah nilai NULL masuk ke kolom NOT NULL
        $columnsInfo = DB::select("SHOW COLUMNS FROM `{$table}`");
        $filtered = [];

        foreach ($columnsInfo as $col) {
            $field = $col->Field;
            $hasKey = array_key_exists($field, $data);
            $val = $hasKey ? $data[$field] : null;

            if ($hasKey && ($val !== null || $col->Null === 'YES')) {
                $filtered[$field] = $val;
            } elseif (($hasKey && $val === null && $col->Null === 'NO') || (!$isUpdate && $col->Null === 'NO' && $col->Default === null && !str_contains($col->Extra, 'auto_increment'))) {
                $type = strtolower($col->Type);
                if (preg_match('/int|decimal|float|double/', $type)) {
                    $filtered[$field] = 0;
                } elseif (preg_match('/datetime|timestamp/', $type)) {
                    $filtered[$field] = now()->format('Y-m-d H:i:s');
                } elseif (str_contains($type, 'date')) {
                    $filtered[$field] = now()->format('Y-m-d');
                } elseif ($col->Key === 'UNI') {
                    $rowId = $data['id'] ?? uniqid();
                    $filtered[$field] = strtoupper(substr($table, 0, 3)) . '-' . date('Ymd') . '-' . str_pad((string) $rowId, 4, '0', STR_PAD_LEFT);
                } else {
                    $filtered[$field] = '';
                }
            }
        }

        return $filtered;
    }

    // Lengkapi baris MySQL dengan alias field legacy agar semua halaman React berjalan mulus
    private function toFrontendRow(string $table, array $row): array
    {
        if ($table === 'users') {
            unset($row['password']);
            $row['role'] = strtolower($row['role'] ?? '');
            $row['name'] = $row['nama'] ?? '';
        }
        if ($table === 'area_kerja') {
            $row['kode'] = $row['kode_area'] ?? '';
            $row['nama'] = $row['nama_wilayah'] ?? '';
            $row['deskripsi'] = $row['deskripsi_area'] ?? '';
        }
        if ($table === 'outlet') {
            $kat = $row['kategori_outlet'] ?? ($row['kategori'] ?? '');
            $row['kode'] = $row['kode_outlet'] ?? '';
            $row['nama'] = $row['nama_outlet'] ?? '';
            $row['pemilik'] = $row['nama_pemilik'] ?? '';
            $row['telepon'] = $row['kontak'] ?? '';
            $row['area_id'] = $row['area_kerja_id'] ?? null;
            $row['kategori_outlet'] = $kat;
            $row['kategori'] = $kat;
        }
        if ($table === 'produk') {
            $row['sku'] = $row['kode_produk'] ?? '';
            $row['kode'] = $row['kode_produk'] ?? '';
            $row['nama'] = $row['nama_produk'] ?? '';

            // Ambil gudang_id dari tabel produk_gudang jika tidak ada di tabel produk
            if (empty($row['gudang_id']) && !empty($row['id']) && Schema::hasTable('produk_gudang')) {
                $pg = DB::table('produk_gudang')->where('produk_id', $row['id'])->first();
                if ($pg) {
                    $row['gudang_id'] = (int) $pg->gudang_id;
                }
            }
        }
        if ($table === 'produk_gudang') {
            $row['stok_aktual'] = $row['stok'] ?? 0;
        }
        if ($table === 'riwayat_mutasi_stok') {
            $row['jumlah_dasar'] = $row['jumlah'] ?? 0;
            $row['saldo_akhir'] = $row['stok_sesudah'] ?? ($row['saldo_akhir'] ?? 0);
        }
        if ($table === 'kategori_produk') {
            $row['kode'] = $row['kode_kategori'] ?? '';
            $row['nama'] = $row['nama_kategori'] ?? '';
        }
        if ($table === 'kategori_prospek') {
            $namaKategori = $row['nama_kategori'] ?? ($row['nama'] ?? '');
            $row['kode'] = $row['kode_kategori'] ?? ($row['kode'] ?? '');
            $row['nama'] = $namaKategori;
            $row['nama_kategori'] = $namaKategori;
            if (!isset($row['status']) && isset($row['is_active'])) {
                $row['status'] = $row['is_active'] ? 'active' : 'inactive';
            }
        }
        if ($table === 'satuan_produk') {
            $row['kode'] = $row['kode_satuan'] ?? '';
            $row['nama'] = $row['nama_satuan'] ?? '';
        }
        if ($table === 'gudang') {
            $row['kode'] = $row['kode_gudang'] ?? '';
            $row['nama'] = $row['nama_gudang'] ?? '';
        }
        if ($table === 'supplier') {
            $row['kode'] = $row['kode_supplier'] ?? ($row['kode'] ?? '');
            $row['nama'] = $row['nama'] ?? ($row['nama_supplier'] ?? '');
            $row['nama_supplier'] = $row['nama'];

            $digits = preg_replace('/\D+/', '', $row['kontak'] ?? ($row['telepon'] ?? ''));
            $row['telepon'] = strlen($digits) > 0 && strlen($digits) < 10
                ? str_pad($digits, 10, '0')
                : $digits;

            if (!empty($row['supervisor_id'])) {
                $spv = DB::table('supervisors')->where('id', $row['supervisor_id'])->first();
                $row['supervisor_id'] = (int) $row['supervisor_id'];
                $row['pic_id'] = (int) $row['supervisor_id'];
                $row['spv_id'] = (int) $row['supervisor_id'];
                $row['pic'] = $spv->nama ?? '';
                $row['nama_pic'] = $spv->nama ?? '';
            }
        }
        if ($table === 'bank') {
            $row['nama'] = $row['nama_bank'] ?? '';
            $row['atas_nama'] = $row['atas_nama_rekening'] ?? '';
        }
        if ($table === 'perusahaan') {
            $row['nama'] = $row['nama_perusahaan'] ?? '';
            $row['telepon'] = $row['kontak'] ?? '';
        }
        if ($table === 'sales') {
            $row['area_id'] = $row['area_kerja_id'] ?? null;
            $row['telepon'] = $row['kontak'] ?? '';
            $row['target_penjualan'] = $row['target_sales'] ?? 0;
        }
        if ($table === 'supervisors') {
            $row['telepon'] = $row['kontak'] ?? '';
            if (!empty($row['penanggung_jawab_area'])) {
                $areaId = is_numeric($row['penanggung_jawab_area'])
                    ? (int) $row['penanggung_jawab_area']
                    : DB::table('area_kerja')->where('nama_wilayah', $row['penanggung_jawab_area'])->value('id');
                $row['area_id'] = $areaId;
                $row['area_kerja_id'] = $areaId;
            }
        }
        if ($table === 'quotations') {
            $row['no_quotation'] = $row['nomor_quotation'] ?? '';
            $row['total_akhir'] = $row['grand_total'] ?? 0;
        }
        if ($table === 'orders') {
            $row['no_order'] = $row['nomor_order'] ?? '';
            $row['total_akhir'] = $row['grand_total'] ?? 0;
            $row['status'] = $row['status_order'] ?? ($row['status'] ?? '');
        }
        if ($table === 'invoices') {
            $row['no_invoice'] = $row['nomor_invoice'] ?? '';
            $row['total_tagihan'] = $row['grand_total'] ?? 0;
        }
        if (in_array($table, ['quotation_details', 'order_details', 'invoice_details'], true)) {
            $row['qty'] = $row['kuantitas'] ?? 0;
        }
        if ($table === 'pembayaran_invoice') {
            $row['nominal'] = $row['jumlah_bayar'] ?? 0;
            $row['metode_pembayaran'] = $row['metode_bayar'] ?? '';
        }
        if ($table === 'prospek') {
            $row['nama'] = $row['nama_prospek'] ?? '';
            $row['pemilik'] = $row['nama_pemilik'] ?? '';
            $row['telepon'] = $row['kontak'] ?? '';
            $row['area_id'] = $row['area_kerja_id'] ?? null;
        }
        if ($table === 'jenis_tugas') {
            $namaTugas = $row['nama'] ?? ($row['nama_tugas'] ?? '');
            $tipeAktivitas = $row['tipe'] ?? ($row['tipe_aktivitas'] ?? '');
            $row['kode'] = $row['kode'] ?? ($row['kode_tugas'] ?? '');
            $row['nama'] = $namaTugas;
            $row['nama_tugas'] = $namaTugas;
            $row['tipe'] = $tipeAktivitas;
            $row['tipe_aktivitas'] = $tipeAktivitas;
            if (!isset($row['status']) && isset($row['is_active'])) {
                $row['status'] = $row['is_active'] ? 'active' : 'inactive';
            }
        }
        if ($table === 'tugas') {
            $val = $row['jenis_tugas'] ?? ($row['tipe'] ?? '');
            $row['tipe'] = $val;
            $row['jenis_tugas'] = $val;
            $row['tanggal'] = $row['tanggal_tugas'] ?? ($row['tanggal'] ?? '');
        }
        if ($table === 'audit_survey') {
            $row['no_audit'] = $row['nomor_audit'] ?? '';
        }
        if ($table === 'audit_answers') {
            $row['survey_id'] = $row['audit_survey_id'] ?? null;
            $row['skor'] = $row['skor_diperoleh'] ?? 0;
        }
        if ($table === 'audit_stock_take') {
            $row['survey_id'] = $row['audit_survey_id'] ?? null;
        }

        return $row;
    }

    public function bootstrap()
    {
        $result = [];
        foreach ($this->allowedTables as $table) {
            if (Schema::hasTable($table)) {
                $result[$table] = DB::table($table)->get()
                    ->map(fn($r) => $this->toFrontendRow($table, (array) $r))
                    ->values();
            }
        }
        $result['supervisor'] = $result['supervisors'] ?? [];
        $result['tugas_sales'] = $result['tugas'] ?? [];
        $result['outlets'] = $result['outlet'] ?? [];
        $result['areas'] = $result['area_kerja'] ?? [];
        $result['satuan'] = $result['satuan_produk'] ?? [];
        $result['audit_templates'] = $result['audit_form_templates'] ?? [];

        return response()->json($result);
    }

    public function importSeed(Request $request)
    {
        $seed = $request->all();
        $orderedTables = [
            'users', 'perusahaan', 'bank', 'area_kerja', 'supervisors', 'sales',
            'gudang', 'kategori_produk', 'satuan_produk', 'produk', 'produk_satuan',
            'produk_gudang', 'riwayat_mutasi_stok', 'supplier', 'supplier_produk',
            'outlet', 'kategori_prospek', 'prospek', 'jenis_tugas', 'tugas',
            'rute_kunjungan', 'riwayat_gps_sales', 'quotations', 'quotation_details',
            'orders', 'order_details', 'invoices', 'invoice_details', 'invoice_bank',
            'pembayaran_invoice', 'audit_form_templates', 'audit_questions',
            'audit_survey', 'audit_answers', 'audit_stock_take', 'notifikasi',
        ];

        $reverseAlias = [
            'supervisors' => 'supervisor',
            'tugas' => 'tugas_sales',
        ];

        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        $imported = [];

        try {
            foreach ($orderedTables as $table) {
                $sourceKey = isset($seed[$table]) ? $table : ($reverseAlias[$table] ?? null);
                if (!$sourceKey || !is_array($seed[$sourceKey]) || !Schema::hasTable($table)) {
                    continue;
                }

                DB::table($table)->truncate();
                $rows = [];
                foreach ($seed[$sourceKey] as $rawRow) {
                    $rows[] = $this->toSqlRow($table, $rawRow);
                }
                if (!empty($rows)) {
                    DB::table($table)->insert($rows);
                }
                $imported[$table] = count($rows);
            }
        } finally {
            DB::statement('SET FOREIGN_KEY_CHECKS=1;');
        }

        return response()->json(['ok' => true, 'imported' => $imported]);
    }

    public function store(Request $request, string $table)
    {
        $realTable = $this->resolveTable($table);
        if (!$realTable) return response()->json(['error' => "Tabel $table tidak ditemukan"], 404);

        $raw = $request->all();
        $payload = $this->toSqlRow($realTable, $raw, false);
        unset($payload['id']);

        $id = DB::table($realTable)->insertGetId($payload);

        if ($realTable === 'produk') {
            $this->syncProdukGudang($id, $raw);
        }

        $created = (array) DB::table($realTable)->where('id', $id)->first();
        return response()->json($this->toFrontendRow($realTable, $created), 201);
    }

    public function update(Request $request, string $table, int $id)
    {
        $realTable = $this->resolveTable($table);
        if (!$realTable) return response()->json(['error' => "Tabel $table tidak ditemukan"], 404);

        $raw = $request->all();
        $payload = $this->toSqlRow($realTable, $raw, true);
        unset($payload['id']);

        if (!empty($payload)) {
            DB::table($realTable)->where('id', $id)->update($payload);
        }

        if ($realTable === 'produk') {
            $this->syncProdukGudang($id, $raw);
        }

        $updated = (array) DB::table($realTable)->where('id', $id)->first();
        return response()->json($this->toFrontendRow($realTable, $updated));
    }

    private function syncProdukGudang(int $produkId, array $raw): void
    {
        $gudangId = $raw['gudang_id'] ?? ($raw['warehouse_id'] ?? null);
        if (!$gudangId || !Schema::hasTable('produk_gudang')) {
            return;
        }

        $existing = DB::table('produk_gudang')->where('produk_id', $produkId)->first();
        if ($existing) {
            DB::table('produk_gudang')
                ->where('id', $existing->id)
                ->update(['gudang_id' => (int) $gudangId]);
        } else {
            DB::table('produk_gudang')->insert([
                'produk_id' => $produkId,
                'gudang_id' => (int) $gudangId,
                'stok' => (int) ($raw['stok'] ?? ($raw['stok_aktual'] ?? 0)),
            ]);
        }
    }

    public function destroy(string $table, int $id)
    {
        $realTable = $this->resolveTable($table);
        if (!$realTable) return response()->json(['error' => "Tabel $table tidak ditemukan"], 404);

        DB::table($realTable)->where('id', $id)->delete();
        return response()->json(['ok' => true]);
    }
}