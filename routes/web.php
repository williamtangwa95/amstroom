<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DefectController;
use App\Http\Controllers\ForgotPasswordController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\MainStockController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\SaleReturnController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\ShopController;
use App\Http\Controllers\ShopStockController;
use App\Http\Controllers\StockLogController;
use App\Http\Controllers\StockRequestController;
use App\Http\Controllers\StockTransferController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\ExpenseCategoryController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\HandoverReportController;
use App\Http\Controllers\HandoverEditRequestController;
use App\Http\Controllers\DiaryController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\UnitController;
use App\Http\Controllers\ReorderController;
use App\Http\Controllers\ShopProductSwapController;
use App\Http\Controllers\ShopProductTransferController;
use Illuminate\Support\Facades\Route;

// ─── GUEST ROUTES ────────────────────────────────────────────────────────────
Route::middleware('guest')->group(function () {
    Route::get('/', [AuthController::class, 'showLogin'])->name('home');
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');

    // Password Recovery Routes
    Route::get('/forgot-password', [ForgotPasswordController::class, 'showLinkRequestForm'])->name('password.request');
    Route::post('/forgot-password', [ForgotPasswordController::class, 'sendResetCode'])->name('password.email');
    Route::get('/reset-password/verify', [ForgotPasswordController::class, 'showVerifyForm'])->name('password.verify-form');
    Route::post('/reset-password/verify', [ForgotPasswordController::class, 'verifyCode'])->name('password.verify');
    Route::get('/reset-password/new', [ForgotPasswordController::class, 'showResetForm'])->name('password.reset-form');
    Route::post('/reset-password/new', [ForgotPasswordController::class, 'resetPassword'])->name('password.update');
});

// ─── AUTHENTICATED ROUTES ─────────────────────────────────────────────────────
Route::middleware('auth')->group(function () {

    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // User Profile
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

    // ─── OWNER ONLY ──────────────────────────────────────────────────────────
    Route::middleware('role:owner')->group(function () {

        // Shops
        Route::post('shops/{shop}/assign-employee', [ShopController::class, 'assignEmployee'])->name('shops.assign-employee');

        // Categories
        Route::get('categories/data', [CategoryController::class, 'data'])->name('categories.data');
        Route::get('categories/import-template', [CategoryController::class, 'downloadTemplate'])->name('categories.import-template');
        Route::post('categories/import', [CategoryController::class, 'import'])->name('categories.import');
        Route::resource('categories', CategoryController::class);
        Route::patch('categories/{category}/toggle-pos-component', [CategoryController::class, 'togglePosComponent'])->name('categories.toggle-pos-component');

        // Units
        Route::get('units/data', [UnitController::class, 'data'])->name('units.data');
        Route::resource('units', UnitController::class)->except(['create', 'show', 'edit']);

        // Items
        Route::get('items/data', [ItemController::class, 'data'])->name('items.data');
        Route::post('items/bulk-assign-unit', [ItemController::class, 'bulkAssignUnit'])->name('items.bulk-assign-unit');
        Route::post('items/bulk-pos-component', [ItemController::class, 'bulkTogglePosComponent'])->name('items.bulk-pos-component');
        Route::get('items/category-pos-components', [ItemController::class, 'categoryPosComponents'])->name('items.category-pos-components');
        Route::post('items/category-pos-component', [ItemController::class, 'toggleCategoryPosComponent'])->name('items.category-pos-component');
        Route::get('items/import-template', [ItemController::class, 'downloadTemplate'])->name('items.import-template');
        Route::post('items/import', [ItemController::class, 'import'])->name('items.import');
        Route::resource('items', ItemController::class);
        Route::patch('items/{item}/toggle-pos-component', [ItemController::class, 'togglePosComponent'])->name('items.toggle-pos-component');
        Route::post('items/{item}/components', [ItemController::class, 'addComponent'])->name('items.add-component');
        Route::delete('items/{item}/components/{component}', [ItemController::class, 'removeComponent'])->name('items.remove-component');

        // Main Store
        Route::get('main-stock', [MainStockController::class, 'index'])->name('main-stock.index');
        Route::get('main-stock/data', [MainStockController::class, 'data'])->name('main-stock.data');
        Route::get('main-stock/import-template', [MainStockController::class, 'downloadTemplate'])->name('main-stock.import-template');
        Route::post('main-stock/import', [MainStockController::class, 'import'])->name('main-stock.import');
        Route::get('main-stock/create', [MainStockController::class, 'create'])->name('main-stock.create');
        Route::post('main-stock', [MainStockController::class, 'store'])->name('main-stock.store');
        Route::get('main-stock/history', [MainStockController::class, 'history'])->name('main-stock.history');
        Route::delete('main-stock/bulk-destroy', [MainStockController::class, 'bulkDestroy'])->name('main-stock.bulk-destroy');
        Route::get('main-stock/{mainStock}', [MainStockController::class, 'show'])->name('main-stock.show');
        Route::get('main-stock/{mainStock}/edit', [MainStockController::class, 'edit'])->name('main-stock.edit');
        Route::put('main-stock/{mainStock}', [MainStockController::class, 'update'])->name('main-stock.update');
        Route::post('main-stock/{mainStock}/swap', [MainStockController::class, 'swapProduct'])->name('main-stock.swap');
        Route::delete('main-stock/{mainStock}', [MainStockController::class, 'destroy'])->name('main-stock.destroy');

        // Stock Request Approval (owner only)
        Route::post('stock-requests/{stockRequest}/approve', [StockRequestController::class, 'approve'])->name('stock-requests.approve');
        Route::post('stock-requests/{stockRequest}/reject', [StockRequestController::class, 'reject'])->name('stock-requests.reject');
        Route::put('stock-requests/item/{stockRequestItem}', [StockRequestController::class, 'updateItem'])->name('stock-requests.update-item');

        // Direct Stock Assignment to Shop (owner only)
        Route::get('stock-transfers/create', [StockTransferController::class, 'create'])->name('stock-transfers.create');
        Route::post('stock-transfers', [StockTransferController::class, 'store'])->name('stock-transfers.store');


        // Audit Logs
        Route::get('stock-logs', [StockLogController::class, 'index'])->name('stock-logs.index');

        // Owner: update defect status
        Route::patch('defects/{defect}/status', [DefectController::class, 'updateStatus'])->name('defects.update-status');

        // Owner: Approve/Reject Shop stock quantity edit requests
        Route::post('shop-stock/{shopStock}/approve-quantity', [ShopStockController::class, 'approveQuantity'])->name('shop-stock.approve-quantity');
        Route::post('shop-stock/{shopStock}/reject-quantity', [ShopStockController::class, 'rejectQuantity'])->name('shop-stock.reject-quantity');
    });

    // ─── OWNER + SHOP ADMIN ──────────────────────────────────────────────────
    Route::middleware('role:owner,shop_admin')->group(function () {

        // Employee / User Management (owner: all; shop_admin: own sellers only — enforced in controller)
        Route::get('users/data', [UserController::class, 'data'])->name('users.data');
        Route::resource('users', UserController::class);
        Route::patch('users/{user}/toggle-status', [UserController::class, 'toggleStatus'])->name('users.toggle-status');
        Route::patch('users/{user}/toggle-pos-admin', [UserController::class, 'togglePosAdmin'])->name('users.toggle-pos-admin');
        Route::get('shops/data', [ShopController::class, 'data'])->name('shops.data');
        Route::resource('shops', ShopController::class);

        // Stock Requests
        Route::get('stock-requests', [StockRequestController::class, 'index'])->name('stock-requests.index');
        Route::get('stock-requests/create', [StockRequestController::class, 'create'])->name('stock-requests.create');
        Route::get('stock-requests/data', [StockRequestController::class, 'data'])->name('stock-requests.data');
        Route::post('stock-requests', [StockRequestController::class, 'store'])->name('stock-requests.store');
        Route::get('stock-requests/{stockRequest}', [StockRequestController::class, 'show'])->name('stock-requests.show');
        Route::get('stock-requests/{stockRequest}/details', [StockRequestController::class, 'details'])->name('stock-requests.details');

        // Stock Transfers (view for owner + admin)
        Route::get('stock-transfers', [StockTransferController::class, 'index'])->name('stock-transfers.index');
        Route::get('stock-transfers/data', [StockTransferController::class, 'data'])->name('stock-transfers.data');
        Route::get('stock-transfers/pending-reminders', [StockTransferController::class, 'pendingReminders'])->name('stock-transfers.pending-reminders');
        Route::post('stock-transfers/pending-reminders/dismiss', [StockTransferController::class, 'dismissPendingReminders'])->name('stock-transfers.pending-reminders.dismiss');
        Route::get('stock-transfers/{stockTransfer}', [StockTransferController::class, 'show'])->name('stock-transfers.show');

        // Transfer item actions
        Route::post('stock-transfers/item/{transferItem}/approve', [StockTransferController::class, 'approveItem'])->name('stock-transfers.approve-item');
        Route::post('stock-transfers/item/{transferItem}/reject', [StockTransferController::class, 'rejectItem'])->name('stock-transfers.reject-item');
        Route::post('stock-transfers/{stockTransfer}/approve-bulk', [StockTransferController::class, 'approveBulk'])->name('stock-transfers.approve-bulk');

        // Owner: modify transfer items
        Route::put('stock-transfers/item/{transferItem}', [StockTransferController::class, 'updateItem'])->name('stock-transfers.update-item');
        Route::delete('stock-transfers/item/{transferItem}', [StockTransferController::class, 'deleteItem'])->name('stock-transfers.delete-item');
        Route::post('stock-transfers/{stockTransfer}/add-item', [StockTransferController::class, 'addItem'])->name('stock-transfers.add-item');
        Route::delete('stock-transfers/bulk-destroy', [StockTransferController::class, 'bulkDestroy'])->name('stock-transfers.bulk-destroy');
        Route::delete('stock-transfers/{stockTransfer}', [StockTransferController::class, 'destroyTransfer'])->name('stock-transfers.destroy');

        // Shop Admin: Approve/Reject/Revert sale returns
        Route::post('sales-returns/{saleReturn}/approve', [SaleReturnController::class, 'approve'])->name('sales-returns.approve');
        Route::post('sales-returns/{saleReturn}/reject', [SaleReturnController::class, 'reject'])->name('sales-returns.reject');
        Route::delete('sales-returns/bulk', [SaleReturnController::class, 'bulkDestroy'])->name('sales-returns.bulk-destroy');
        Route::delete('sales-returns/{saleReturn}', [SaleReturnController::class, 'destroy'])->name('sales-returns.destroy');

        // Finished Stocks (Out of Stock items)
        Route::get('finished-stocks', [ShopStockController::class, 'finishedIndex'])->name('shop-stock.finished');
        Route::get('finished-stocks/data', [ShopStockController::class, 'finishedData'])->name('shop-stock.finished-data');

        // Reorder Suggestions & Multi-Item Replenishment
        Route::get('stock-reorder', [ReorderController::class, 'index'])->name('reorder.index');
        Route::post('stock-reorder/request', [ReorderController::class, 'storeRequest'])->name('reorder.request');
        Route::post('stock-reorder/transfer', [ReorderController::class, 'storeDirectTransfer'])->name('reorder.transfer');

        // Inter-Shop Product Swaps (Product Exchange)
        Route::get('shop-swaps', [ShopProductSwapController::class, 'index'])->name('shop-swaps.index');
        Route::get('shop-swaps/create', [ShopProductSwapController::class, 'create'])->name('shop-swaps.create');
        Route::post('shop-swaps', [ShopProductSwapController::class, 'store'])->name('shop-swaps.store');
        Route::get('shop-swaps/destination-items', [ShopProductSwapController::class, 'getDestinationItems'])->name('shop-swaps.destination-items');
        Route::get('shop-swaps/{shopProductSwap}', [ShopProductSwapController::class, 'show'])->name('shop-swaps.show');
        Route::post('shop-swaps/{shopProductSwap}/approve-destination', [ShopProductSwapController::class, 'approveDestination'])->name('shop-swaps.approve-destination');
        Route::post('shop-swaps/{shopProductSwap}/confirm-owner', [ShopProductSwapController::class, 'confirmOwner'])->name('shop-swaps.confirm-owner');
        Route::post('shop-swaps/{shopProductSwap}/cancel', [ShopProductSwapController::class, 'cancel'])->name('shop-swaps.cancel');
        Route::post('shop-swaps/{shopProductSwap}/revert', [ShopProductSwapController::class, 'revert'])->name('shop-swaps.revert');

        // Inter-Shop Product Transfers (Shop-to-Shop One-Way Stock Transfer)
        Route::get('product-transfers', [ShopProductTransferController::class, 'index'])->name('product-transfers.index');
        Route::get('product-transfers/create', [ShopProductTransferController::class, 'create'])->name('product-transfers.create');
        Route::get('product-transfers/source-items', [ShopProductTransferController::class, 'getSourceItems'])->name('product-transfers.source-items');
        Route::get('product-transfers/pending-reminders', [ShopProductTransferController::class, 'pendingReminders'])->name('product-transfers.pending-reminders');
        Route::post('product-transfers/pending-reminders/dismiss', [ShopProductTransferController::class, 'dismissPendingReminders'])->name('product-transfers.pending-reminders.dismiss');
        Route::post('product-transfers', [ShopProductTransferController::class, 'store'])->name('product-transfers.store');
        Route::get('product-transfers/{productTransfer}', [ShopProductTransferController::class, 'show'])->name('product-transfers.show');
        Route::post('product-transfers/{productTransfer}/confirm', [ShopProductTransferController::class, 'confirm'])->name('product-transfers.confirm');
        Route::post('product-transfers/{productTransfer}/reject', [ShopProductTransferController::class, 'reject'])->name('product-transfers.reject');
        Route::post('product-transfers/{productTransfer}/cancel', [ShopProductTransferController::class, 'cancel'])->name('product-transfers.cancel');
        Route::post('product-transfers/{productTransfer}/revert', [ShopProductTransferController::class, 'revert'])->name('product-transfers.revert');

        // Shop stock price update & global Shop Admin price-change popup reminders
        Route::get('shop-stock/price-reminders', [ShopStockController::class, 'priceReminders'])->name('shop-stock.price-reminders');
        Route::post('shop-stock/price-reminders/dismiss', [ShopStockController::class, 'dismissPriceReminders'])->name('shop-stock.price-reminders.dismiss');
        Route::patch('shop-stock/{shopStock}/price', [ShopStockController::class, 'updatePrice'])->name('shop-stock.update-price');
        Route::post('shop-stock/quick-restock', [ShopStockController::class, 'quickRestock'])->name('shop-stock.quick-restock');
        Route::get('shop-stock/warehouse-available', [ShopStockController::class, 'warehouseAvailable'])->name('shop-stock.warehouse-available');
        Route::post('shop-stock/admin-stock', [ShopStockController::class, 'storeAdminStock'])->name('shop-stock.store-admin-stock');
        Route::post('shop-stock/owner-stock', [ShopStockController::class, 'storeOwnerStock'])->name('shop-stock.store-owner-stock');
        Route::get('shop-stock/import-template', [ShopStockController::class, 'downloadTemplate'])->name('shop-stock.import-template');
        Route::get('shop-stock/export-available', [ShopStockController::class, 'exportAvailableStock'])->name('shop-stock.export-available');
        Route::post('shop-stock/import', [ShopStockController::class, 'import'])->name('shop-stock.import');
        Route::get('shop-stock/{shopStock}/edit', [ShopStockController::class, 'edit'])->name('shop-stock.edit');
        Route::put('shop-stock/{shopStock}', [ShopStockController::class, 'update'])->name('shop-stock.update');
        Route::delete('shop-stock/bulk', [ShopStockController::class, 'bulkDestroy'])->name('shop-stock.bulk-destroy');
        Route::delete('shop-stock/{shopStock}', [ShopStockController::class, 'destroy'])->name('shop-stock.destroy');
        Route::post('shop-stock/{shopStock}/request-edit', [ShopStockController::class, 'requestEdit'])->name('shop-stock.request-edit');
        Route::post('shop-stock/{shopStock}/approve-delete', [ShopStockController::class, 'approveDelete'])->name('shop-stock.approve-delete');
        Route::post('shop-stock/{shopStock}/reject-delete', [ShopStockController::class, 'rejectDelete'])->name('shop-stock.reject-delete');
        Route::post('shop-stock/{shopStock}/transfer-to-owner', [ShopStockController::class, 'transferToOwnerStock'])->name('shop-stock.transfer-to-owner');
        Route::post('settings/toggle-components', [SettingController::class, 'toggleComponents'])->name('settings.toggle-components');

        // Handover Reports
        Route::get('handovers', [HandoverReportController::class, 'index'])->name('handovers.index');
        Route::get('handovers/create', [HandoverReportController::class, 'create'])->name('handovers.create');
        Route::post('handovers', [HandoverReportController::class, 'store'])->name('handovers.store');
        Route::get('handovers/{handover}', [HandoverReportController::class, 'show'])->name('handovers.show');
        Route::get('handovers/{handover}/edit', [HandoverReportController::class, 'edit'])->name('handovers.edit');
        Route::put('handovers/{handover}', [HandoverReportController::class, 'update'])->name('handovers.update');
        Route::post('handovers/{handover}/submit', [HandoverReportController::class, 'submit'])->name('handovers.submit');
        Route::post('handovers/{handover}/approve', [HandoverReportController::class, 'approve'])->name('handovers.approve');
        Route::post('handovers/{handover}/disapprove', [HandoverReportController::class, 'disapprove'])->name('handovers.disapprove');
        Route::post('handovers/{handover}/reject', [HandoverReportController::class, 'reject'])->name('handovers.reject');
        Route::post('handovers/{handover}/return', [HandoverReportController::class, 'returnForModification'])->name('handovers.return');
        Route::post('handovers/{handover}/confirm-receipt', [HandoverReportController::class, 'confirmReceipt'])->name('handovers.confirm-receipt');
        Route::post('handovers/{handover}/assign-commission', [HandoverReportController::class, 'assignCommission'])->name('handovers.assign-commission');
        Route::delete('handovers/{handover}', [HandoverReportController::class, 'destroy'])->name('handovers.destroy');
        Route::get('handovers/{handover}/export-excel', [HandoverReportController::class, 'exportExcel'])->name('handovers.export-excel');
        Route::get('handovers/{handover}/export-pdf', [HandoverReportController::class, 'exportPdf'])->name('handovers.export-pdf');
    });

    // ─── ALL AUTHENTICATED (OWNER + ADMIN + SELLER) ──────────────────────────
    Route::middleware('role:owner,shop_admin,seller')->group(function () {

        // ── Daily Diary (personal — each user sees only their own entries) ────────
        Route::get('diary', [DiaryController::class, 'index'])->name('diary.index');
        Route::get('diary/data', [DiaryController::class, 'data'])->name('diary.data');
        Route::get('diary/due-reminders', [DiaryController::class, 'dueReminders'])->name('diary.due-reminders');
        Route::post('diary', [DiaryController::class, 'store'])->name('diary.store');
        Route::post('diary/{diary}/acknowledge', [DiaryController::class, 'acknowledgeReminder'])->name('diary.acknowledge');
        Route::post('diary/{diary}/reschedule', [DiaryController::class, 'reschedule'])->name('diary.reschedule');
        Route::put('diary/{diary}', [DiaryController::class, 'update'])->name('diary.update');
        Route::delete('diary/{diary}', [DiaryController::class, 'destroy'])->name('diary.destroy');

        // User Activity Logs
        Route::get('activity-logs', [ActivityLogController::class, 'index'])->name('activity-logs.index');
        Route::get('activity-logs/export-excel', [ActivityLogController::class, 'exportExcel'])->name('activity-logs.export-excel');
        Route::get('activity-logs/export-pdf', [ActivityLogController::class, 'exportPdf'])->name('activity-logs.export-pdf');

        // Sales
        Route::get('sales', [SaleController::class, 'index'])->name('sales.index');
        Route::get('sales/create', [SaleController::class, 'create'])->name('sales.create');
        Route::get('sales/data', [SaleController::class, 'data'])->name('sales.data');
        Route::post('sales', [SaleController::class, 'store'])->name('sales.store');
        Route::get('sales/{sale}', [SaleController::class, 'show'])->name('sales.show')->withTrashed();
        Route::get('sales/{sale}/details', [SaleController::class, 'details'])->name('sales.details');
        Route::get('sales/{sale}/receipt', [SaleController::class, 'receipt'])->name('sales.receipt')->withTrashed();
        Route::get('sales/{sale}/invoice', [SaleController::class, 'invoice'])->name('sales.invoice');
        Route::get('sales/{sale}/proforma', [SaleController::class, 'proforma'])->name('sales.proforma');
        Route::get('sales/{sale}/delivery-note', [SaleController::class, 'deliveryNote'])->name('sales.delivery-note');
        Route::post('sales/{sale}/convert', [SaleController::class, 'convertToSale'])->name('sales.convert');
        Route::patch('sales/{sale}/customer', [SaleController::class, 'updateCustomer'])->name('sales.update-customer');
        Route::get('sales/{sale}/items/{saleItem}/available-components', [SaleController::class, 'availableComponents'])->name('sales.available-components');
        Route::post('sales/{sale}/items/{saleItem}/components', [SaleController::class, 'addComponent'])->name('sales.add-component');
        Route::delete('sales/{sale}/components/{componentItem}', [SaleController::class, 'removeComponent'])->name('sales.remove-component');

        // Standalone Documents Center (Invoices, Proforma Quotes, Delivery Notes)
        Route::get('documents', [DocumentController::class, 'index'])->name('documents.index');
        Route::get('documents/data', [DocumentController::class, 'data'])->name('documents.data');
        Route::get('documents/lookup-sale', [DocumentController::class, 'lookupSale'])->name('documents.lookup-sale');
        Route::post('documents', [DocumentController::class, 'store'])->name('documents.store');
        Route::get('documents/{document}/print', [DocumentController::class, 'print'])->name('documents.print');
        Route::put('documents/{document}', [DocumentController::class, 'update'])->name('documents.update');
        Route::delete('documents/{document}', [DocumentController::class, 'destroy'])->name('documents.destroy');



        // Sale Returns (all roles can view and request returns)
        Route::get('sales-returns', [SaleReturnController::class, 'index'])->name('sales-returns.index');
        Route::get('sales-returns/data', [SaleReturnController::class, 'data'])->name('sales-returns.data');
        Route::get('sales/{sale}/return/create', [SaleReturnController::class, 'create'])->name('sales-returns.create')->withTrashed();
        Route::post('sales/{sale}/return', [SaleReturnController::class, 'store'])->name('sales-returns.store')->withTrashed();

        // Defects (all roles can view/report)
        Route::get('defects', [DefectController::class, 'index'])->name('defects.index');
        Route::get('defects/data', [DefectController::class, 'data'])->name('defects.data');
        Route::get('defects/create', [DefectController::class, 'create'])->name('defects.create');
        Route::post('defects', [DefectController::class, 'store'])->name('defects.store');

        // Item Image Upload
        Route::post('items/{item}/upload-image', [ItemController::class, 'uploadImage'])->name('items.upload-image');

        // Shop Stock (view + alert threshold)
        Route::get('shop-stock', [ShopStockController::class, 'index'])->name('shop-stock.index');
        Route::get('shop-stock/data', [ShopStockController::class, 'data'])->name('shop-stock.data');
        Route::get('shop-stock/{shopStock}', [ShopStockController::class, 'show'])->name('shop-stock.show');
        Route::patch('shop-stock/{shopStock}/alert', [ShopStockController::class, 'updateAlert'])->name('shop-stock.update-alert');

        // Branding & Settings (all roles can access with customized permissions)
        Route::get('settings', [SettingController::class, 'index'])->name('settings.index');
        Route::post('settings', [SettingController::class, 'update'])->name('settings.update');
        Route::post('settings/send-summary', [SettingController::class, 'sendSummaryEmail'])->name('settings.send-summary');
        Route::delete('settings/logo', [SettingController::class, 'removeLogo'])->name('settings.remove-logo');
        Route::delete('settings/ringtone', [SettingController::class, 'removeRingtone'])->name('settings.remove-ringtone');

        // Notifications
        Route::get('notifications', [\App\Http\Controllers\NotificationController::class, 'index'])->name('notifications.index');
        Route::get('notifications/poll', [\App\Http\Controllers\NotificationController::class, 'poll'])->name('notifications.poll');
        Route::post('notifications/{notification}/read', [\App\Http\Controllers\NotificationController::class, 'markAsRead'])->name('notifications.read');
        Route::get('notifications/{notification}/go', [\App\Http\Controllers\NotificationController::class, 'readAndRedirect'])->name('notifications.go');
        Route::post('notifications/clear', [\App\Http\Controllers\NotificationController::class, 'clearAll'])->name('notifications.clear');

        // Live Chat Routes
        Route::prefix('chats')->name('chats.')->group(function () {
            Route::get('/', [ChatController::class, 'index'])->name('index');
            Route::get('/messages', [ChatController::class, 'fetchMessages'])->name('messages');
            Route::post('/messages', [ChatController::class, 'sendMessage'])->name('send');
            Route::put('/messages/{chatMessage}', [ChatController::class, 'updateMessage'])->name('update');
            Route::delete('/messages/{chatMessage}', [ChatController::class, 'deleteMessage'])->name('delete');
            Route::post('/messages/bulk', [ChatController::class, 'sendBulkMessage'])->name('send-bulk');
            Route::get('/items/search', [ChatController::class, 'searchItems'])->name('items.search');
            Route::post('/inquire', [ChatController::class, 'inquireProduct'])->name('inquire');
            Route::post('/send-sms', [ChatController::class, 'sendSMS'])->name('send-sms');
            Route::get('/unread-badge', [ChatController::class, 'getUnreadBadge'])->name('unread-badge');
        });

        // Expenses
        Route::get('expenses/data', [ExpenseController::class, 'data'])->name('expenses.data');
        Route::post('expenses/bulk-approve', [ExpenseController::class, 'bulkApprove'])->name('expenses.bulk-approve');
        Route::resource('expenses', ExpenseController::class);
        Route::post('expenses/{expense}/approve', [ExpenseController::class, 'approve'])->name('expenses.approve');
        Route::post('expenses/{expense}/request-review', [ExpenseController::class, 'requestReview'])->name('expenses.request-review');
        Route::post('expenses/{expense}/grant-edit', [ExpenseController::class, 'grantEdit'])->name('expenses.grant-edit');
        Route::post('expenses/{expense}/revert-approval', [ExpenseController::class, 'revertApproval'])->name('expenses.revert-approval');

        // Handover-Locked Record Edit / Return Unlock Requests (Shop Admin & Seller request, Owner approves/rejects)
        Route::post('handover-edit-requests', [HandoverEditRequestController::class, 'store'])->name('handover-edit-requests.store');
        Route::post('handover-edit-requests/{editRequest}/approve', [HandoverEditRequestController::class, 'approve'])->name('handover-edit-requests.approve');
        Route::post('handover-edit-requests/{editRequest}/reject', [HandoverEditRequestController::class, 'reject'])->name('handover-edit-requests.reject');
    });

    // ─── OWNER + ADMIN ONLY ──────────────────────────────────────────────────
    Route::middleware('role:owner,shop_admin')->group(function () {
        Route::resource('expense-categories', ExpenseCategoryController::class)->except(['show', 'edit']);
        Route::post('shop-stock/{shopStock}/approve-price', [ShopStockController::class, 'approvePrice'])->name('shop-stock.approve-price');

        // Reports
        Route::get('reports', function () {
            return redirect()->route('reports.sales');
        })->name('reports.index');
        Route::get('reports/sales', [ReportController::class, 'sales'])->name('reports.sales');
        Route::get('reports/sales/data', [ReportController::class, 'salesData'])->name('reports.sales.data');
        Route::post('reports/sales/send-email', [ReportController::class, 'sendSalesEmail'])->name('reports.sales.send-email');
        Route::get('reports/stock', [ReportController::class, 'stock'])->name('reports.stock');
        Route::get('reports/stock/data', [ReportController::class, 'stockData'])->name('reports.stock.data');
        Route::post('reports/stock/send-email', [ReportController::class, 'sendStockEmail'])->name('reports.stock.send-email');
        Route::get('reports/transfer', [ReportController::class, 'transfer'])->name('reports.transfer');
        Route::get('reports/transfer/data', [ReportController::class, 'transferData'])->name('reports.transfer.data');
        Route::post('reports/transfer/send-email', [ReportController::class, 'sendTransferEmail'])->name('reports.transfer.send-email');
        Route::get('reports/defect', [ReportController::class, 'defect'])->name('reports.defect');
        Route::get('reports/defect/data', [ReportController::class, 'defectData'])->name('reports.defect.data');
        Route::post('reports/defect/send-email', [ReportController::class, 'sendDefectEmail'])->name('reports.defect.send-email');
        Route::get('reports/expenses', [ReportController::class, 'expenses'])->name('reports.expenses');
        Route::get('reports/expenses/data', [ReportController::class, 'expensesData'])->name('reports.expenses.data');
        Route::post('reports/expenses/send-email', [ReportController::class, 'sendExpensesEmail'])->name('reports.expenses.send-email');
        Route::get('reports/sales-vs-expenses', [ReportController::class, 'salesVsExpenses'])->name('reports.sales-vs-expenses');
        Route::post('reports/sales-vs-expenses/send-email', [ReportController::class, 'sendSalesVsExpensesEmail'])->name('reports.sales-vs-expenses.send-email');
        Route::get('reports/analytics', [ReportController::class, 'analytics'])->name('reports.analytics');
        Route::get('admin/logs/visitors', [ReportController::class, 'visitorAnalytics'])->name('reports.visitors');
        Route::get('admin/logs/visitors/data', [ReportController::class, 'visitorData'])->name('reports.visitors.data');
    });
});

// ─── PUBLIC MEDIA FILE SERVING ───────────────────────────────────────────────
// Guaranteed file delivery for uploaded avatars, logos, product photos and attachments
// bypassing Laravel's internal signed storage.local 403 checks
Route::get('media/{path}', function ($path) {
    if (\Illuminate\Support\Facades\Storage::disk('public')->exists($path)) {
        return \Illuminate\Support\Facades\Storage::disk('public')->response($path);
    }

    $filePath = storage_path('app/public/' . $path);
    if (!file_exists($filePath)) {
        $filePath = storage_path('app/' . $path);
    }

    if (!file_exists($filePath)) {
        abort(404);
    }

    return response()->file($filePath);
})->where('path', '.*')->name('media.file');
