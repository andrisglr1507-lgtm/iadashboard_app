<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MasterProductController;
use App\Http\Controllers\OpnameSessionController;


// Authentication routes
Route::get('/login', [\App\Http\Controllers\AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [\App\Http\Controllers\AuthController::class, 'login'])->name('login.post');
Route::post('/logout', [\App\Http\Controllers\AuthController::class, 'logout'])->name('logout');

Route::middleware(['auth'])->group(function () {
// Master Product routes
Route::get('/master/products', [MasterProductController::class, 'index'])->name('master.products.index');
Route::post('/master/products/import', [MasterProductController::class, 'import'])->name('master.products.import');
Route::get('/master/products/{principal}', [MasterProductController::class, 'show'])->name('master.products.show');

// Session Opname routes
Route::get('/sessions', [OpnameSessionController::class, 'index'])->name('sessions.index');
Route::get('/sessions/create', [OpnameSessionController::class, 'create'])->name('sessions.create');
Route::post('/sessions', [OpnameSessionController::class, 'store'])->name('sessions.store');
Route::get('/sessions/{session}/upload', [OpnameSessionController::class, 'uploadPage'])->name('sessions.upload');
Route::post('/sessions/{session}/upload', [OpnameSessionController::class, 'handleUpload'])->name('sessions.upload.submit');

// Single Mode routes
Route::get('/single-mode/records', [\App\Http\Controllers\SingleModeController::class, 'records'])->name('single_mode.records');
Route::get('/single-mode/recount', [\App\Http\Controllers\RecountSingleController::class, 'index'])->name('single_mode.recount');
Route::post('/single-mode/recount/detail', [\App\Http\Controllers\RecountSingleController::class, 'getProductDetail'])->name('single_mode.recount.detail');
Route::post('/single-mode/recount/assign', [\App\Http\Controllers\RecountSingleController::class, 'assignUsers'])->name('single_mode.recount.assign');
Route::post('/single-mode/recount/edit', [\App\Http\Controllers\RecountSingleController::class, 'editHistory'])->name('single_mode.recount.edit');
Route::post('/single-mode/recount/delete', [\App\Http\Controllers\RecountSingleController::class, 'deleteHistory'])->name('single_mode.recount.delete');

// Assignment routes
Route::get('/single-mode/assignments', [\App\Http\Controllers\AssignmentController::class, 'index'])->name('single_mode.assignments');

// Double Mode (A Vs B) routes
Route::get('/double-mode/recount', [\App\Http\Controllers\RecountDoubleController::class, 'index'])->name('double_mode.recount');
Route::post('/double-mode/recount/detail', [\App\Http\Controllers\RecountDoubleController::class, 'getProductDetail'])->name('double_mode.recount.detail');
Route::post('/double-mode/recount/assign', [\App\Http\Controllers\RecountDoubleController::class, 'assignUsers'])->name('double_mode.recount.assign');
Route::post('/double-mode/recount/edit', [\App\Http\Controllers\RecountDoubleController::class, 'editHistory'])->name('double_mode.recount.edit');
Route::post('/double-mode/recount/delete', [\App\Http\Controllers\RecountDoubleController::class, 'deleteHistory'])->name('double_mode.recount.delete');
Route::get('/double-mode/assignments', [\App\Http\Controllers\AssignmentDoubleController::class, 'index'])->name('double_mode.assignments');

// Global Context Route
Route::post('/set-global-session', [\App\Http\Controllers\GlobalContextController::class, 'setActiveSession'])->name('global.set_session');

// Dashboard routes
Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
Route::get('/analytics/traffic', [DashboardController::class, 'traffic'])->name('analytics.traffic');
Route::get('/reports/sales', [DashboardController::class, 'salesReport'])->name('reports.sales');
Route::get('/reports/users', [DashboardController::class, 'userReport'])->name('reports.users');
Route::get('/content/posts', [DashboardController::class, 'posts'])->name('content.posts');
Route::get('/media/images', [DashboardController::class, 'images'])->name('media.images');
Route::get('/media/videos', [DashboardController::class, 'videos'])->name('media.videos');
Route::get('/settings/profile', [DashboardController::class, 'profile'])->name('settings.profile');
Route::get('/settings/security', [DashboardController::class, 'security'])->name('settings.security');



// Users List routes
Route::resource('/users', \App\Http\Controllers\UserController::class)->middleware('role:SUPER_ADMIN,ADMIN');



// BA Pemeriksaan routes
Route::get('/ba-pemeriksaan', [\App\Http\Controllers\BaPemeriksaanController::class, 'index'])->name('ba_pemeriksaan.index');
Route::get('/ba-pemeriksaan/create', [\App\Http\Controllers\BaPemeriksaanController::class, 'create'])->name('ba_pemeriksaan.create');
Route::post('/ba-pemeriksaan/store', [\App\Http\Controllers\BaPemeriksaanController::class, 'storeHeader'])->name('ba_pemeriksaan.store');
Route::get('/ba-pemeriksaan/{id_ba}/upload', [\App\Http\Controllers\BaPemeriksaanController::class, 'uploadPage'])->name('ba_pemeriksaan.upload');
Route::post('/ba-pemeriksaan/{id_ba}/import', [\App\Http\Controllers\BaPemeriksaanController::class, 'import'])->name('ba_pemeriksaan.import');
Route::get('/ba-pemeriksaan/{id_ba}/detail', [\App\Http\Controllers\BaPemeriksaanController::class, 'detail'])->name('ba_pemeriksaan.detail');

// SO DC Routes
Route::prefix('sodc')->name('sodc.')->group(function () {
    // Master Data
    Route::get('bins/import', [\App\Http\Controllers\Sodc\Master\BinController::class, 'showImport'])->name('bins.import_page');
    Route::post('bins/import', [\App\Http\Controllers\Sodc\Master\BinController::class, 'import'])->name('bins.import');
    Route::get('bins/template', [\App\Http\Controllers\Sodc\Master\BinController::class, 'downloadTemplate'])->name('bins.template');
    Route::resource('branches', \App\Http\Controllers\Sodc\Master\BranchController::class);
    
    Route::get('warehouses/import', [\App\Http\Controllers\Sodc\Master\WarehouseController::class, 'showImport'])->name('warehouses.import_page');
    Route::post('warehouses/import', [\App\Http\Controllers\Sodc\Master\WarehouseController::class, 'import'])->name('warehouses.import');
    Route::get('warehouses/template', [\App\Http\Controllers\Sodc\Master\WarehouseController::class, 'downloadTemplate'])->name('warehouses.template');
    Route::resource('warehouses', \App\Http\Controllers\Sodc\Master\WarehouseController::class);
    Route::resource('bins', \App\Http\Controllers\Sodc\Master\BinController::class);
    
    Route::get('products/import', [\App\Http\Controllers\Sodc\Master\ProductController::class, 'showImport'])->name('products.import_page');
    Route::post('products/import', [\App\Http\Controllers\Sodc\Master\ProductController::class, 'import'])->name('products.import');
    Route::post('products/sync-api', [\App\Http\Controllers\Sodc\Master\ProductController::class, 'syncApi'])->name('products.sync_api');
    Route::get('products/sync-check', [\App\Http\Controllers\Sodc\Master\ProductController::class, 'syncCheck'])->name('products.sync_check');
    Route::post('products/sync-save', [\App\Http\Controllers\Sodc\Master\ProductController::class, 'syncSave'])->name('products.sync_save');
    Route::get('products/template', [\App\Http\Controllers\Sodc\Master\ProductController::class, 'downloadTemplate'])->name('products.template');
    Route::resource('products', \App\Http\Controllers\Sodc\Master\ProductController::class);
    Route::resource('devices', \App\Http\Controllers\Sodc\Master\DeviceController::class);
    
    Route::get('teams/{id}/members', [\App\Http\Controllers\Sodc\Master\TeamController::class, 'members'])->name('teams.members');
    Route::post('teams/{id}/members', [\App\Http\Controllers\Sodc\Master\TeamController::class, 'addMember'])->name('teams.members.add');
    Route::delete('teams/{id}/members/{member_id}', [\App\Http\Controllers\Sodc\Master\TeamController::class, 'removeMember'])->name('teams.members.remove');
    Route::resource('teams', \App\Http\Controllers\Sodc\Master\TeamController::class);
    
    // Opname Management
    Route::get('references/import', [\App\Http\Controllers\Sodc\Management\ReferenceController::class, 'showImport'])->name('references.import_page');
    Route::post('references/import', [\App\Http\Controllers\Sodc\Management\ReferenceController::class, 'import'])->name('references.import');
    Route::get('references/template', [\App\Http\Controllers\Sodc\Management\ReferenceController::class, 'downloadTemplate'])->name('references.template');
    Route::resource('references', \App\Http\Controllers\Sodc\Management\ReferenceController::class);
    Route::post('sessions/{id}/start', [\App\Http\Controllers\Sodc\Management\SessionController::class, 'start'])->name('sessions.start');
    Route::post('sessions/{id}/close', [\App\Http\Controllers\Sodc\Management\SessionController::class, 'close'])->name('sessions.close');
    Route::resource('sessions', \App\Http\Controllers\Sodc\Management\SessionController::class);
    Route::post('assignments/store_recount_team', [\App\Http\Controllers\Sodc\Management\AssignmentController::class, 'storeRecountTeam'])->name('assignments.store_recount_team');
    Route::resource('assignments', \App\Http\Controllers\Sodc\Management\AssignmentController::class);
    Route::get('assignments-bulk', [\App\Http\Controllers\Sodc\Management\AssignmentBulkController::class, 'index'])->name('assignments_bulk.index');
    Route::post('assignments-bulk', [\App\Http\Controllers\Sodc\Management\AssignmentBulkController::class, 'store'])->name('assignments_bulk.store');
    
    // Opname Results (Placeholder)
    Route::get('/input_by_team', [\App\Http\Controllers\Sodc\Management\InputByTeamController::class, 'index'])->name('input_by_team.index');
    Route::get('/sync_logs', function() { return 'Sync Logs'; })->name('sync_logs.index');
    Route::get('/tracking', [\App\Http\Controllers\Sodc\Tracking\TrackingController::class, 'index'])->name('tracking.index');
    Route::get('/recount_history', [\App\Http\Controllers\Sodc\Management\RecountHistoryController::class, 'index'])->name('recount_history.index');
    Route::get('/results', [\App\Http\Controllers\Sodc\Result\CountResultController::class, 'index'])->name('results.index');
    Route::get('/results/{id}/detail-json', [\App\Http\Controllers\Sodc\Result\CountResultController::class, 'detailJson'])->name('results.detail_json');
    Route::get('/results/{id}', [\App\Http\Controllers\Sodc\Result\CountResultController::class, 'show'])->name('results.show');
    Route::post('/results/recount', [\App\Http\Controllers\Sodc\Result\CountResultController::class, 'inputRecount'])->name('results.input_recount');
    Route::post('/results/assign_r3', [\App\Http\Controllers\Sodc\Result\CountResultController::class, 'assignR3'])->name('results.assign_r3');
    Route::get('/results/export_simple', [\App\Http\Controllers\Sodc\Result\CountResultController::class, 'exportSimple'])->name('results.export_simple');
    Route::get('/results/export_complex', [\App\Http\Controllers\Sodc\Result\CountResultController::class, 'exportComplex'])->name('results.export_complex');
    Route::get('/approvals', function() { return 'Approvals'; })->name('approvals.index');
    
    // Bad Stock
    Route::get('bad-stock', [\App\Http\Controllers\Sodc\Management\BadStockController::class, 'index'])->name('bad_stock.index');
    Route::get('bad-stock/print', [\App\Http\Controllers\Sodc\Management\BadStockController::class, 'print'])->name('bad_stock.print');
    Route::get('bad-stock/{id}/edit', [\App\Http\Controllers\Sodc\Management\BadStockController::class, 'edit'])->name('bad_stock.edit');
    Route::put('bad-stock/{id}', [\App\Http\Controllers\Sodc\Management\BadStockController::class, 'update'])->name('bad_stock.update');
    Route::delete('bad-stock/{id}', [\App\Http\Controllers\Sodc\Management\BadStockController::class, 'destroy'])->name('bad_stock.destroy');
});

    // SOB (Stock Opname Branch) Routes
    Route::prefix('sob')->name('sob.')->group(function () {
        // Sesi Opname Cabang & Upload Snapshot On-Hand
        Route::get('sessions/template', [\App\Http\Controllers\Sob\SessionController::class, 'downloadTemplate'])->name('sessions.template');
        Route::get('sessions/{id}/upload', [\App\Http\Controllers\Sob\SessionController::class, 'uploadPage'])->name('sessions.upload');
        Route::post('sessions/{id}/upload', [\App\Http\Controllers\Sob\SessionController::class, 'handleUpload'])->name('sessions.upload.submit');
        Route::resource('sessions', \App\Http\Controllers\Sob\SessionController::class);
        Route::post('sessions/{id}/start', [\App\Http\Controllers\Sob\SessionController::class, 'start'])->name('sessions.start');
        Route::post('sessions/{id}/close', [\App\Http\Controllers\Sob\SessionController::class, 'close'])->name('sessions.close');

        // Area & Zona Cabang
        Route::resource('zones', \App\Http\Controllers\Sob\ZoneController::class);

        // Penugasan Petugas
        Route::resource('assignments', \App\Http\Controllers\Sob\AssignmentController::class);

        // Tracking Titik Sisir / Tags
        Route::get('sweep-headers', [\App\Http\Controllers\Sob\SweepHeaderController::class, 'index'])->name('sweep_headers.index');
        Route::get('sweep-headers/{id}', [\App\Http\Controllers\Sob\SweepHeaderController::class, 'show'])->name('sweep_headers.show');

        // Komparasi Tag (Team A vs Team B)
        Route::get('tag-results', [\App\Http\Controllers\Sob\TagResultController::class, 'index'])->name('tag_results.index');
        Route::post('tag-results/recount', [\App\Http\Controllers\Sob\TagResultController::class, 'inputRecount'])->name('tag_results.recount');

        // Faktor Pengurang & Penambah Fisik (Cut-Off)
        Route::get('adjustments/template', [\App\Http\Controllers\Sob\AdjustmentController::class, 'downloadTemplate'])->name('adjustments.template');
        Route::get('adjustments', [\App\Http\Controllers\Sob\AdjustmentController::class, 'index'])->name('adjustments.index');
        Route::post('adjustments', [\App\Http\Controllers\Sob\AdjustmentController::class, 'store'])->name('adjustments.store');
        Route::post('adjustments/import', [\App\Http\Controllers\Sob\AdjustmentController::class, 'import'])->name('adjustments.import');
        Route::delete('adjustments/{id}', [\App\Http\Controllers\Sob\AdjustmentController::class, 'destroy'])->name('adjustments.destroy');

        // Rekonsiliasi Stok Cabang
        Route::get('reconciliations', [\App\Http\Controllers\Sob\ReconciliationController::class, 'index'])->name('reconciliations.index');
        Route::post('reconciliations/{id}/approve', [\App\Http\Controllers\Sob\ReconciliationController::class, 'approve'])->name('reconciliations.approve');
        Route::post('reconciliations/generate/{sessionId}', [\App\Http\Controllers\Sob\ReconciliationController::class, 'generate'])->name('reconciliations.generate');
    });

    // Konfirmasi Faktur (Data Pelanggan)
    Route::prefix('konfirmasi-faktur')->name('konfirmasi_faktur.')->middleware('role:SUPER_ADMIN,ADMIN,AUDITOR')->group(function () {
        Route::get('customers', [\App\Http\Controllers\KonfirmasiFaktur\CustomerController::class, 'index'])->name('customers.index');
        Route::get('customers/export', [\App\Http\Controllers\KonfirmasiFaktur\CustomerController::class, 'export'])->name('customers.export');
    });
});

