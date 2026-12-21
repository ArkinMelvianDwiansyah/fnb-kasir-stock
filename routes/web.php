<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PosController;
use App\Http\Controllers\AuthController;

Route::get('/', function () {
    return redirect()->route('login');
});

// Autentikasi
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::middleware(['auth', 'force_password_change'])->group(function () {
    // Rute Force Change Password
    Route::get('/force-change-password', [AuthController::class, 'showForceChangePasswordForm'])->name('password.force-change');
    Route::post('/force-change-password', [AuthController::class, 'forceChangePassword'])->name('password.force-change.store');

    // Hak Akses: Semua Karyawan (Owner, Admin Toko, Kasir)
    Route::middleware(['role:Owner|Admin Toko|Kasir'])->group(function () {
        Route::get('/pos', [PosController::class, 'index'])->name('pos.index');
        Route::get('/tables', [\App\Http\Controllers\DiningTableController::class, 'index'])->name('tables.index');
        Route::patch('/tables/{diningTable}/status', [\App\Http\Controllers\DiningTableController::class, 'updateStatus'])->name('tables.status');

        Route::middleware('throttle:30,1')->group(function () {
            Route::get('/api/pos/products', [PosController::class, 'getProducts'])->name('api.pos.products');
            Route::get('/api/pos/stock-sync', [PosController::class, 'syncStock'])->name('api.pos.stock-sync');
        });

        // API Denah Meja & Open Bill (POS Live Sync)
        Route::get('/api/pos/tables', [\App\Http\Controllers\DiningTableController::class, 'apiIndex'])->name('api.pos.tables.index');
        Route::get('/api/pos/open-bills', [\App\Http\Controllers\OpenBillController::class, 'index'])->name('api.pos.open-bills.index');
        Route::post('/api/pos/open-bills', [\App\Http\Controllers\OpenBillController::class, 'store'])->name('api.pos.open-bills.store');
        Route::get('/api/pos/open-bills/{openBill}', [\App\Http\Controllers\OpenBillController::class, 'show'])->name('api.pos.open-bills.show');
        Route::delete('/api/pos/open-bills/{openBill}', [\App\Http\Controllers\OpenBillController::class, 'destroy'])->name('api.pos.open-bills.destroy');

        // Struk Dapur / Kitchen Checker (Open Bill & Transaksi)
        Route::get('/open-bills/{openBill}/kitchen-ticket', [\App\Http\Controllers\OpenBillController::class, 'kitchenTicket'])->name('open-bills.kitchen-ticket');
        Route::get('/open-bills/{openBill}/raw-kitchen-ticket', [\App\Http\Controllers\OpenBillController::class, 'rawKitchenTicket'])->name('open-bills.raw-kitchen-ticket');

        Route::post('/checkout', [\App\Http\Controllers\TransactionController::class, 'checkout'])->name('checkout');
        Route::get('/transactions', [\App\Http\Controllers\TransactionController::class, 'index'])->name('transactions.index');
        Route::get('/transactions/export', [\App\Http\Controllers\TransactionController::class, 'export'])->name('transactions.export');
        Route::get('/transactions/{transaction}/receipt', [\App\Http\Controllers\TransactionController::class, 'receipt'])->name('transactions.receipt');
        Route::get('/transactions/{transaction}/raw-receipt', [\App\Http\Controllers\TransactionController::class, 'rawReceipt'])->name('transactions.raw-receipt');
        Route::get('/transactions/{transaction}/kitchen-ticket', [\App\Http\Controllers\TransactionController::class, 'kitchenTicket'])->name('transactions.kitchen-ticket');
        Route::get('/transactions/{transaction}/raw-kitchen-ticket', [\App\Http\Controllers\TransactionController::class, 'rawKitchenTicket'])->name('transactions.raw-kitchen-ticket');
    });

    // Hak Akses Khusus: Owner & Admin Toko
    Route::middleware(['role:Owner|Admin Toko'])->group(function () {
        Route::get('/dashboard', [\App\Http\Controllers\DashboardController::class, 'index'])->name('dashboard');
        Route::get('/api/dashboard/chart-data', [\App\Http\Controllers\DashboardController::class, 'chartData'])->name('api.dashboard.chart-data');

        // Master Data Menu & Produk
        Route::get('/products', [\App\Http\Controllers\ProductController::class, 'index'])->name('products.index');
        Route::post('/products', [\App\Http\Controllers\ProductController::class, 'store'])->name('products.store');
        Route::put('/products/{product}', [\App\Http\Controllers\ProductController::class, 'update'])->name('products.update');
        Route::delete('/products/{product}', [\App\Http\Controllers\ProductController::class, 'destroy'])->name('products.destroy');
        
        // Import & Export Massal Produk
        Route::get('/settings/products/import', [\App\Http\Controllers\ProductImportController::class, 'index'])->name('settings.imports.index');
        Route::get('/settings/products/import/template', [\App\Http\Controllers\ProductImportController::class, 'template'])->name('settings.imports.template');
        Route::get('/settings/products/export', [\App\Http\Controllers\ProductImportController::class, 'export'])->name('settings.imports.export');
        Route::post('/settings/products/import/preview', [\App\Http\Controllers\ProductImportController::class, 'preview'])->name('settings.imports.preview');
        Route::post('/settings/products/import/process', [\App\Http\Controllers\ProductImportController::class, 'process'])->name('settings.imports.process');
        Route::post('/settings/products/import/cancel', [\App\Http\Controllers\ProductImportController::class, 'cancel'])->name('settings.imports.cancel');
        
        // Import & Export Massal Pelanggan
        Route::get('/settings/customers/import', [\App\Http\Controllers\CustomerImportController::class, 'index'])->name('settings.customers.imports.index');
        Route::get('/settings/customers/import/template', [\App\Http\Controllers\CustomerImportController::class, 'template'])->name('settings.customers.imports.template');
        Route::get('/settings/customers/export', [\App\Http\Controllers\CustomerImportController::class, 'export'])->name('settings.customers.imports.export');
        Route::post('/settings/customers/import/preview', [\App\Http\Controllers\CustomerImportController::class, 'preview'])->name('settings.customers.imports.preview');
        Route::post('/settings/customers/import/process', [\App\Http\Controllers\CustomerImportController::class, 'process'])->name('settings.customers.imports.process');
        Route::post('/settings/customers/import/cancel', [\App\Http\Controllers\CustomerImportController::class, 'cancel'])->name('settings.customers.imports.cancel');
        
        // Master Data Lainnya
        Route::resource('categories', \App\Http\Controllers\CategoryController::class)->except(['create', 'show', 'edit']);
        Route::resource('units', \App\Http\Controllers\UnitController::class)->except(['create', 'show', 'edit']);
        Route::resource('customers', \App\Http\Controllers\CustomerController::class)->except(['create', 'edit']);

        // Master Data F&B: Varian/Topping & Denah Meja
        Route::get('/modifiers', [\App\Http\Controllers\ModifierController::class, 'index'])->name('modifiers.index');
        Route::post('/modifiers', [\App\Http\Controllers\ModifierController::class, 'store'])->name('modifiers.store');
        Route::put('/modifiers/{modifierGroup}', [\App\Http\Controllers\ModifierController::class, 'update'])->name('modifiers.update');
        Route::delete('/modifiers/{modifierGroup}', [\App\Http\Controllers\ModifierController::class, 'destroy'])->name('modifiers.destroy');

        Route::post('/tables', [\App\Http\Controllers\DiningTableController::class, 'store'])->name('tables.store');
        Route::put('/tables/{diningTable}', [\App\Http\Controllers\DiningTableController::class, 'update'])->name('tables.update');
        Route::delete('/tables/{diningTable}', [\App\Http\Controllers\DiningTableController::class, 'destroy'])->name('tables.destroy');
        
        // Manajemen Stok
        Route::get('/stock', [\App\Http\Controllers\StockController::class, 'index'])->name('stock.index');
        Route::post('/stock/adjust', [\App\Http\Controllers\StockController::class, 'adjust'])->name('stock.adjust');
        Route::get('/stock/{stock}/history', [\App\Http\Controllers\StockController::class, 'history'])->name('stock.history');

        // Stock Opname Terjadwal
        Route::get('/stock-opname', [\App\Http\Controllers\StockOpnameController::class, 'index'])->name('stock-opname.index');
        Route::post('/stock-opname', [\App\Http\Controllers\StockOpnameController::class, 'store'])->name('stock-opname.store');
        Route::get('/stock-opname/{stockOpname}', [\App\Http\Controllers\StockOpnameController::class, 'show'])->name('stock-opname.show');
        Route::put('/stock-opname/{stockOpname}', [\App\Http\Controllers\StockOpnameController::class, 'update'])->name('stock-opname.update');
        Route::post('/stock-opname/{stockOpname}/finalize', [\App\Http\Controllers\StockOpnameController::class, 'finalize'])->name('stock-opname.finalize');
        Route::delete('/stock-opname/{stockOpname}', [\App\Http\Controllers\StockOpnameController::class, 'destroy'])->name('stock-opname.destroy');
        
        // Owner TV Display
        Route::get('/owner-display', [\App\Http\Controllers\OwnerDisplayController::class, 'index'])->name('owner.display');
        
        // Laporan
        Route::get('/reports/sales', [\App\Http\Controllers\ReportController::class, 'sales'])->name('reports.sales');
        Route::get('/reports/sales/export', [\App\Http\Controllers\ReportController::class, 'export'])->name('reports.sales.export');
        
        // Pengaturan Toko
        Route::get('/settings', [\App\Http\Controllers\SettingController::class, 'index'])->name('settings.index');
        Route::post('/settings/store', [\App\Http\Controllers\SettingController::class, 'updateStore'])->name('settings.store.update');
        
        // Pengaturan Struk & Printer
        Route::get('/settings/receipt', [\App\Http\Controllers\SettingController::class, 'receipt'])->name('settings.receipt');
        Route::post('/settings/receipt', [\App\Http\Controllers\SettingController::class, 'updateReceipt'])->name('settings.receipt.update');

        // Pengaturan Metode Pembayaran
        Route::get('/settings/payment', [\App\Http\Controllers\SettingController::class, 'payment'])->name('settings.payment');
        Route::post('/settings/payment/qris', [\App\Http\Controllers\SettingController::class, 'updateQris'])->name('settings.payment.qris.update');
        Route::post('/settings/payment/bank-accounts', [\App\Http\Controllers\SettingController::class, 'storeBankAccount'])->name('settings.payment.bank-accounts.store');
        Route::delete('/settings/payment/bank-accounts/{bankAccount}', [\App\Http\Controllers\SettingController::class, 'destroyBankAccount'])->name('settings.payment.bank-accounts.destroy');
        Route::put('/settings/payment/bank-accounts/{bankAccount}/primary', [\App\Http\Controllers\SettingController::class, 'setPrimaryBankAccount'])->name('settings.payment.bank-accounts.primary');

        // Pengaturan Pajak & Diskon Global
        Route::get('/settings/tax-discount', [\App\Http\Controllers\SettingController::class, 'taxDiscount'])->name('settings.tax-discount');
        Route::post('/settings/tax-discount', [\App\Http\Controllers\SettingController::class, 'updateTaxDiscount'])->name('settings.tax-discount.update');
    });

    // Hak Akses Eksklusif: Owner
    Route::middleware(['role:Owner'])->group(function () {
        // Manajemen Karyawan
        Route::get('/settings/employees', [\App\Http\Controllers\EmployeeController::class, 'index'])->name('settings.employees.index');
        Route::post('/settings/employees', [\App\Http\Controllers\EmployeeController::class, 'store'])->name('settings.employees.store');
        Route::put('/settings/employees/{user}', [\App\Http\Controllers\EmployeeController::class, 'update'])->name('settings.employees.update');
        Route::post('/settings/employees/{user}/reset-password', [\App\Http\Controllers\EmployeeController::class, 'resetPassword'])->name('settings.employees.reset-password');
        Route::post('/settings/employees/{user}/toggle-status', [\App\Http\Controllers\EmployeeController::class, 'toggleStatus'])->name('settings.employees.toggle-status');

        // Audit Log Aktivitas
        Route::get('/settings/activity-logs', [\App\Http\Controllers\ActivityLogController::class, 'index'])->name('settings.activity-logs.index');

        // Backup Database Privat
        Route::get('/settings/backup', [\App\Http\Controllers\BackupController::class, 'index'])->name('settings.backup.index');
        Route::post('/settings/backup/create', [\App\Http\Controllers\BackupController::class, 'store'])->name('settings.backup.store');
        Route::get('/settings/backup/{filename}/download', [\App\Http\Controllers\BackupController::class, 'download'])->name('settings.backup.download');
        Route::delete('/settings/backup/{filename}', [\App\Http\Controllers\BackupController::class, 'destroy'])->name('settings.backup.destroy');
    });
});

