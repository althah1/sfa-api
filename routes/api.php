<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\TableController;
use App\Http\Controllers\Api\V1\AreaKerjaController;
use App\Http\Controllers\Api\V1\AuditFormTemplateController;
use App\Http\Controllers\Api\V1\AuditSurveyController;
use App\Http\Controllers\Api\V1\BankController;
use App\Http\Controllers\Api\V1\GudangController;
use App\Http\Controllers\Api\V1\InvoiceController;
use App\Http\Controllers\Api\V1\JenisTugasController;
use App\Http\Controllers\Api\V1\KategoriProdukController;
use App\Http\Controllers\Api\V1\KategoriProspekController;
use App\Http\Controllers\Api\V1\OrderController;
use App\Http\Controllers\Api\V1\OutletController;
use App\Http\Controllers\Api\V1\PembayaranInvoiceController;
use App\Http\Controllers\Api\V1\PerusahaanController;
use App\Http\Controllers\Api\V1\ProdukController;
use App\Http\Controllers\Api\V1\ProspekController;
use App\Http\Controllers\Api\V1\QuotationController;
use App\Http\Controllers\Api\V1\RiwayatGpsSalesController;
use App\Http\Controllers\Api\V1\RuteKunjunganController;
use App\Http\Controllers\Api\V1\SalesController;
use App\Http\Controllers\Api\V1\SatuanProdukController;
use App\Http\Controllers\Api\V1\SupervisorController;
use App\Http\Controllers\Api\V1\SupplierController;
use App\Http\Controllers\Api\V1\TugasController;
use App\Http\Controllers\Api\V1\UploadController;
use Illuminate\Support\Facades\Route;

// 1. Rute Publik (Tanpa Token)
Route::post('/v1/login', [AuthController::class, 'login']);
Route::post('/login', [AuthController::class, 'login']);

// 2. Rute Terproteksi Bearer Token (Laravel Sanctum)
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::prefix('v1')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);

        // Upload File ke storage/app/public/uploads/ (Semua role terautentikasi)
        Route::post('/upload', [UploadController::class, 'store']);

        // A. Read-Only / Referensi Bersama Seluruh Role (Admin, Supervisor, Finance, Sales)
        Route::get('perusahaan', [PerusahaanController::class, 'index']);
        Route::get('bank', [BankController::class, 'index']);
        Route::get('area-kerja', [AreaKerjaController::class, 'index']);
        Route::get('supervisors', [SupervisorController::class, 'index']);
        Route::get('sales', [SalesController::class, 'index']);
        Route::get('kategori-produk', [KategoriProdukController::class, 'index']);
        Route::get('satuan-produk', [SatuanProdukController::class, 'index']);
        Route::get('produk', [ProdukController::class, 'index']);
        Route::get('produk/{id}', [ProdukController::class, 'show']);
        Route::get('gudang', [GudangController::class, 'index']);
        Route::get('outlet', [OutletController::class, 'index']);
        Route::get('outlet/{id}', [OutletController::class, 'show']);
        Route::get('jenis-tugas', [JenisTugasController::class, 'index']);
        Route::get('kategori-prospek', [KategoriProspekController::class, 'index']);
        Route::get('audit-templates', [AuditFormTemplateController::class, 'index']);
        Route::get('audit-templates/{id}', [AuditFormTemplateController::class, 'show']);

        // B. Kelola Master Data (Hanya Admin & Supervisor)
        Route::middleware('role:admin,supervisor')->group(function () {
            Route::apiResource('perusahaan', PerusahaanController::class)->except(['index']);
            Route::apiResource('bank', BankController::class)->except(['index']);
            Route::apiResource('area-kerja', AreaKerjaController::class)->except(['index']);
            Route::apiResource('kategori-produk', KategoriProdukController::class)->except(['index']);
            Route::apiResource('satuan-produk', SatuanProdukController::class)->except(['index']);
            Route::apiResource('produk', ProdukController::class)->except(['index', 'show']);
            Route::apiResource('gudang', GudangController::class)->except(['index']);
            Route::apiResource('supervisors', SupervisorController::class)->except(['index']);
            Route::apiResource('sales', SalesController::class)->except(['index']);
            Route::apiResource('supplier', SupplierController::class);
            Route::apiResource('jenis-tugas', JenisTugasController::class)->except(['index']);
            Route::apiResource('kategori-prospek', KategoriProspekController::class)->except(['index']);
            Route::apiResource('audit-templates', AuditFormTemplateController::class)->except(['index', 'show']);
        });

        // C. Operasional Lapangan & Transaksi (Admin, Supervisor, Sales)
        Route::middleware('role:admin,supervisor,sales')->group(function () {
            Route::apiResource('outlet', OutletController::class)->except(['index', 'show']);
            Route::apiResource('prospek', ProspekController::class);
            Route::apiResource('rute-kunjungan', RuteKunjunganController::class);
            Route::apiResource('tugas', TugasController::class);
            Route::apiResource('quotations', QuotationController::class);
            Route::apiResource('audit-surveys', AuditSurveyController::class);
            Route::apiResource('gps-monitoring', RiwayatGpsSalesController::class);
        });

        // D. Orders & Billing / Invoice (Admin, Supervisor, Finance, Sales)
        Route::middleware('role:admin,supervisor,finance,sales')->group(function () {
            Route::apiResource('orders', OrderController::class);
            Route::apiResource('invoices', InvoiceController::class);
            Route::apiResource('pembayaran-invoice', PembayaranInvoiceController::class);
        });
    });

    // Legacy TableController (Admin & Supervisor selama transisi halaman)
    Route::middleware('role:admin,supervisor')->group(function () {
        Route::get('/bootstrap', [TableController::class, 'bootstrap']);
        Route::post('/import-seed', [TableController::class, 'importSeed']);
        Route::post('/tables/{table}', [TableController::class, 'store']);
        Route::put('/tables/{table}/{id}', [TableController::class, 'update']);
        Route::delete('/tables/{table}/{id}', [TableController::class, 'destroy']);
    });
});