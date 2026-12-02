<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\TableController;
use App\Http\Controllers\Api\V1\AreaKerjaController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\V1\KategoriProdukController;
use App\Http\Controllers\Api\V1\ProdukController;
use App\Http\Controllers\Api\V1\SatuanProdukController;
use App\Http\Controllers\Api\V1\OutletController;
use App\Http\Controllers\Api\V1\SalesController;
use App\Http\Controllers\Api\V1\SupervisorController;
use App\Http\Controllers\Api\V1\GudangController;
use App\Http\Controllers\Api\V1\JenisTugasController;
use App\Http\Controllers\Api\V1\KategoriProspekController;
use App\Http\Controllers\Api\V1\ProspekController;
use App\Http\Controllers\Api\V1\QuotationController;
use App\Http\Controllers\Api\V1\RuteKunjunganController;
use App\Http\Controllers\Api\V1\TugasController;
use App\Http\Controllers\Api\V1\InvoiceController;
use App\Http\Controllers\Api\V1\OrderController;
use App\Http\Controllers\Api\V1\PembayaranInvoiceController;
use App\Http\Controllers\Api\V1\AuditFormTemplateController;
use App\Http\Controllers\Api\V1\AuditSurveyController;
use App\Http\Controllers\Api\V1\BankController;
use App\Http\Controllers\Api\V1\PerusahaanController;
use App\Http\Controllers\Api\V1\RiwayatGpsSalesController;
use App\Http\Controllers\Api\V1\SupplierController;

// 1. Rute Publik (Tanpa Token)
Route::post('/v1/login', [AuthController::class, 'login']);
Route::post('/login', [AuthController::class, 'login']); // Kompatibilitas frontend lama

// 2. Rute Terproteksi Bearer Token (Laravel Sanctum)
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);

    // Standar Baru v1 (Acuan per Modul)
    Route::prefix('v1')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::apiResource('area-kerja', AreaKerjaController::class);

        // Modul Produk
        Route::apiResource('kategori-produk', KategoriProdukController::class);
        Route::apiResource('satuan-produk', SatuanProdukController::class);
        Route::apiResource('produk', ProdukController::class);

        // Master Data Inti
        Route::apiResource('supervisors', SupervisorController::class);
        Route::apiResource('sales', SalesController::class);
        Route::apiResource('outlet', OutletController::class);
        Route::apiResource('gudang', GudangController::class);
        Route::apiResource('jenis-tugas', JenisTugasController::class);

        // Modul Prospek & Tugas
        Route::apiResource('kategori-prospek', KategoriProspekController::class);
        Route::apiResource('prospek', ProspekController::class);
        Route::apiResource('rute-kunjungan', RuteKunjunganController::class);
        Route::apiResource('tugas', TugasController::class);

        // Modul Transaksi
        Route::apiResource('quotations', QuotationController::class);

        // Modul Transaksi Inti (Order & Billing/Invoice)
        Route::apiResource('quotations', QuotationController::class);
        Route::apiResource('orders', OrderController::class);
        Route::apiResource('invoices', InvoiceController::class);
        Route::apiResource('pembayaran-invoice', PembayaranInvoiceController::class);

        // Master Data Pelengkap
        Route::apiResource('perusahaan', PerusahaanController::class);
        Route::apiResource('bank', BankController::class);
        Route::apiResource('supplier', SupplierController::class);

        // Audit, Survey & GPS Monitoring
        Route::apiResource('audit-templates', AuditFormTemplateController::class);
        Route::apiResource('audit-surveys', AuditSurveyController::class);
        Route::apiResource('gps-monitoring', RiwayatGpsSalesController::class);
    });

    // Legacy TableController
    Route::get('/bootstrap', [TableController::class, 'bootstrap']);
    Route::post('/import-seed', [TableController::class, 'importSeed']);
    Route::post('/tables/{table}', [TableController::class, 'store']);
    Route::put('/tables/{table}/{id}', [TableController::class, 'update']);
    Route::delete('/tables/{table}/{id}', [TableController::class, 'destroy']);
});