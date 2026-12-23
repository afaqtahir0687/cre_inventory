<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\UnitController;
use App\Http\Controllers\BrandController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\PurchaseReturnController;
use App\Http\Controllers\SalesReturnController;
use App\Http\Controllers\StockAdjustmentController;
use App\Http\Controllers\StockMovementController;
use App\Http\Controllers\InventoryDashboardController;
use App\Http\Controllers\InventoryReportController;
use App\Http\Controllers\QuoteController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\DeliveryNoteController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\SystemLogController;
use App\Http\Controllers\SubscriptionController;
use App\Http\Controllers\BranchController;
use App\Http\Controllers\WebsiteController;
use App\Http\Controllers\ServiceController;

Route::get('/', [WebsiteController::class, 'index'])->name('home');
Route::get('/services', [WebsiteController::class, 'services'])->name('website.services');
Route::get('/service/{slug}', [WebsiteController::class, 'serviceDetail'])->name('website.service_detail');
Route::get('/services/{slug}', [WebsiteController::class, 'serviceDetail']);
Route::get('/products', [WebsiteController::class, 'products'])->name('website.products');
Route::get('/products-catalog', [WebsiteController::class, 'products']);
Route::get('/page/{slug}', [WebsiteController::class, 'showPage'])->name('website.page');
Route::get('/about-us', fn() => redirect()->route('website.page', 'about-us'));
Route::get('/privacy-policy', fn() => redirect()->route('website.page', 'privacy-policy'));
Route::get('/terms-and-conditions', fn() => redirect()->route('website.page', 'terms-conditions'));
Route::get('/terms-conditions', fn() => redirect()->route('website.page', 'terms-conditions'));
Route::get('/refund-policy', fn() => redirect()->route('website.page', 'refund-policy'));
Route::get('/contact-us', fn() => redirect()->route('website.page', 'contact-us'));
Route::post('/contact-us', [WebsiteController::class, 'contactSubmit'])->name('contact.submit');
Route::post('/submit-proposal', [\App\Http\Controllers\ProposalSubmissionController::class, 'submit'])->name('proposal.submit');

// Language Switcher (Publicly accessible)
Route::get('language/{locale}', [\App\Http\Controllers\LanguageController::class, 'switch'])->name('language.switch');

// Quick Cache Clear Route for Live Server Deployment
Route::get('/clear-cache', function () {
    \Illuminate\Support\Facades\Artisan::call('view:clear');
    \Illuminate\Support\Facades\Artisan::call('route:clear');
    \Illuminate\Support\Facades\Artisan::call('config:clear');
    \Illuminate\Support\Facades\Artisan::call('cache:clear');

    // Also manually wipe storage/framework/views compiled files
    $files = glob(storage_path('framework/views/*.php'));
    foreach ($files as $file) {
        if (is_file($file)) {
            @unlink($file);
        }
    }

    return '<div style="font-family: Arial, sans-serif; text-align: center; padding: 50px;">
        <h2 style="color: #16A579;">✔ All Laravel Caches Cleared Successfully!</h2>
        <p>Compiled views, route cache, config cache, and application cache have been cleared.</p>
        <p>Now press <b>Ctrl + F5</b> on your browser to see the new UI.</p>
        <a href="' . url('/dashboard') . '" style="display: inline-block; margin-top: 15px; padding: 10px 20px; background: #4361EE; color: #fff; text-decoration: none; border-radius: 6px;">Go to Dashboard</a>
    </div>';
});

// Seamless asset delivery for uploads (handles live cPanel/shared-hosting root mismatches)
Route::get('/uploads/{path}', function ($path) {
    // 1. Check in public/uploads/
    $publicPath = public_path('uploads/' . $path);
    if (file_exists($publicPath) && !is_dir($publicPath)) {
        return response()->file($publicPath, [
            'Cache-Control' => 'public, max-age=2592000',
        ]);
    }

    // 2. Fallback check in root uploads/
    $rootPath = base_path('uploads/' . $path);
    if (file_exists($rootPath) && !is_dir($rootPath)) {
        return response()->file($rootPath, [
            'Cache-Control' => 'public, max-age=2592000',
        ]);
    }

    abort(404);
})->where('path', '.*');

Route::get('/public/uploads/{path}', function ($path) {
    $publicPath = public_path('uploads/' . $path);
    if (file_exists($publicPath) && !is_dir($publicPath)) {
        return response()->file($publicPath, [
            'Cache-Control' => 'public, max-age=2592000',
        ]);
    }
    abort(404);
})->where('path', '.*');

Auth::routes();

Route::group(['middleware' => 'auth'], function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    
    Route::resource('employees', EmployeeController::class);
    
    Route::resource('customers', CustomerController::class);
    Route::post('customers/ajax-store', [CustomerController::class, 'ajaxStore'])->name('customers.ajax_store');
    Route::get('customers/{customer}/statement', [CustomerController::class, 'statement'])->name('customers.statement');
    Route::get('customers/{customer}/statement/pdf', [CustomerController::class, 'statementPdf'])->name('customers.statement_pdf');
    Route::get('admin/products/generate-sku', [ProductController::class, 'generateSku'])->name('products.generate_sku');
    Route::get('products/generate-sku', [ProductController::class, 'generateSku']);
    Route::get('products/generate-barcode', [ProductController::class, 'generateBarcode'])->name('products.generate_barcode');
    Route::get('admin/products/generate-barcode', [ProductController::class, 'generateBarcode']);
    Route::get('products/{product}/adjust-stock', [ProductController::class, 'adjustStockForm'])->name('products.adjust_stock');
    Route::post('products/{product}/adjust-stock', [ProductController::class, 'adjustStock'])->name('products.adjust_stock.store');
    Route::resource('admin/products', ProductController::class, ['names' => 'products']);
    // Fallback legacy admin routes
    Route::get('products/{product}/edit', [ProductController::class, 'edit']);
    Route::put('products/{product}', [ProductController::class, 'update']);
    Route::delete('products/{product}', [ProductController::class, 'destroy']);
    Route::post('products', [ProductController::class, 'store']);

    // Dedicated Services Management Module
    Route::resource('admin/services', ServiceController::class)->names('services');
    Route::resource('categories', CategoryController::class);
    Route::resource('units', UnitController::class);
    Route::resource('brands', BrandController::class)->except(['show']);
    Route::resource('suppliers', SupplierController::class);

    // Purchases & Supplier Payments
    Route::get('purchases/{purchase}/print', [PurchaseController::class, 'print'])->name('purchases.print');
    Route::post('purchases/{purchase}/receive', [PurchaseController::class, 'receive'])->name('purchases.receive');
    Route::post('purchases/{purchase}/cancel', [PurchaseController::class, 'cancel'])->name('purchases.cancel');
    Route::post('purchases/{purchase}/payments', [PurchaseController::class, 'storePayment'])->name('purchases.payments.store');
    Route::put('supplier-payments/{payment}', [PurchaseController::class, 'updatePayment'])->name('supplier_payments.update');
    Route::delete('supplier-payments/{payment}', [PurchaseController::class, 'destroyPayment'])->name('supplier_payments.destroy');
    Route::resource('purchases', PurchaseController::class);

    // Inventory: returns, adjustments, ledger, dashboard & reports
    Route::get('inventory/dashboard', [InventoryDashboardController::class, 'index'])->name('inventory.dashboard');
    Route::get('inventory/reports/stock', [InventoryReportController::class, 'stock'])->name('inventory.reports.stock');
    Route::get('stock-movements', [StockMovementController::class, 'index'])->name('stock_movements.index');

    Route::get('purchase-returns', [PurchaseReturnController::class, 'index'])->name('purchase_returns.index');
    Route::get('purchase-returns/create', [PurchaseReturnController::class, 'create'])->name('purchase_returns.create');
    Route::post('purchase-returns', [PurchaseReturnController::class, 'store'])->name('purchase_returns.store');
    Route::get('purchase-returns/{purchaseReturn}', [PurchaseReturnController::class, 'show'])->name('purchase_returns.show');
    Route::post('purchase-returns/{purchaseReturn}/cancel', [PurchaseReturnController::class, 'cancel'])->name('purchase_returns.cancel');

    Route::get('sales-returns', [SalesReturnController::class, 'index'])->name('sales_returns.index');
    Route::get('sales-returns/create', [SalesReturnController::class, 'create'])->name('sales_returns.create');
    Route::post('sales-returns', [SalesReturnController::class, 'store'])->name('sales_returns.store');
    Route::get('sales-returns/{salesReturn}', [SalesReturnController::class, 'show'])->name('sales_returns.show');
    Route::post('sales-returns/{salesReturn}/cancel', [SalesReturnController::class, 'cancel'])->name('sales_returns.cancel');

    Route::get('stock-adjustments', [StockAdjustmentController::class, 'index'])->name('stock_adjustments.index');
    Route::get('stock-adjustments/create', [StockAdjustmentController::class, 'create'])->name('stock_adjustments.create');
    Route::post('stock-adjustments', [StockAdjustmentController::class, 'store'])->name('stock_adjustments.store');
    Route::resource('quotes', QuoteController::class);
    Route::get('quotes/{quote}/convert', [QuoteController::class, 'convertToInvoice'])->name('quotes.convert');
    Route::get('quotes/{quote}/pdf', [QuoteController::class, 'downloadPdf'])->name('quotes.pdf');
    Route::post('quotes/{quote}/assign', [QuoteController::class, 'assignEmployee'])->name('quotes.assign_employee');
    
    Route::resource('delivery_notes', DeliveryNoteController::class)->only(['index', 'show', 'store', 'create', 'edit', 'update']);
    Route::get('invoices/{invoice}/delivery-note', [DeliveryNoteController::class, 'createFromInvoice'])->name('delivery_notes.create_from_invoice');
    Route::post('invoices/{invoice}/convert-to-delivery-note', [DeliveryNoteController::class, 'convertFromInvoice'])->name('invoices.convert_to_delivery_note');
    Route::get('delivery_notes/{deliveryNote}/pdf', [DeliveryNoteController::class, 'generatePDF'])->name('delivery_notes.pdf');
    Route::post('delivery_notes/{deliveryNote}/status', [DeliveryNoteController::class, 'updateStatus'])->name('delivery_notes.update_status');
    Route::post('delivery_notes/{deliveryNote}/assign', [DeliveryNoteController::class, 'assignEmployee'])->name('delivery_notes.assign_employee');
    
    Route::resource('invoices', InvoiceController::class);
    Route::get('invoices/{invoice}/pdf', [InvoiceController::class, 'downloadPdf'])->name('invoices.pdf');
    Route::post('invoices/{invoice}/assign', [InvoiceController::class, 'assignEmployee'])->name('invoices.assign_employee');
    Route::post('invoices/{invoice}/payments', [PaymentController::class, 'store'])->name('payments.store');
    
    Route::get('settings', [SettingController::class, 'index'])->name('settings.index')->middleware('admin');
    Route::put('settings', [SettingController::class, 'update'])->name('settings.update')->middleware('admin');
    Route::resource('departments', DepartmentController::class);
    
    Route::get('system-logs', [SystemLogController::class, 'index'])->name('system_logs.index');
    Route::get('recycle-bin', [App\Http\Controllers\RecycleBinController::class, 'index'])->name('recycle_bin.index');
    Route::post('recycle-bin/restore', [App\Http\Controllers\RecycleBinController::class, 'restore'])->name('recycle_bin.restore');

    // Job Order routes
    Route::get('job-orders-statement-pdf', [App\Http\Controllers\JobOrderController::class, 'downloadStatementPdf'])
        ->name('job-orders.statement-pdf');

    Route::get('job-orders', [App\Http\Controllers\JobOrderController::class, 'index'])
        ->name('job-orders.index');

    Route::get('job-orders/create', [App\Http\Controllers\JobOrderController::class, 'create'])
        ->name('job-orders.create');

    Route::post('job-orders', [App\Http\Controllers\JobOrderController::class, 'store'])
        ->name('job-orders.store');

    Route::post('job-orders/from-quote/{quoteId}', [App\Http\Controllers\JobOrderController::class, 'storeFromQuote'])
        ->name('job-orders.from-quote');

    Route::get('job-orders/{id}', [App\Http\Controllers\JobOrderController::class, 'show'])
        ->name('job-orders.show');

    Route::get('job-orders/{id}/edit', [App\Http\Controllers\JobOrderController::class, 'edit'])
        ->name('job-orders.edit');

    Route::put('job-orders/{id}', [App\Http\Controllers\JobOrderController::class, 'update'])
        ->name('job-orders.update');

    Route::post('job-orders/{id}/payments', [App\Http\Controllers\JobOrderController::class, 'addPayment'])
        ->name('job-orders.payments');
    Route::put('job-order-payments/{id}', [App\Http\Controllers\JobOrderController::class, 'updatePayment'])->name('job-order-payments.update');
    Route::delete('job-order-payments/{id}', [App\Http\Controllers\JobOrderController::class, 'deletePayment'])->name('job-order-payments.destroy');

    Route::post('job-orders/{id}/assignments', [App\Http\Controllers\JobOrderController::class, 'addAssignment'])
        ->name('job-orders.assignments.store');

    Route::patch('job-assignments/{assignment}/status', [App\Http\Controllers\JobOrderController::class, 'updateAssignmentStatus'])
        ->name('job-assignments.update-status');

    Route::delete('job-assignments/{assignment}', [App\Http\Controllers\JobOrderController::class, 'deleteAssignment'])
        ->name('job-assignments.destroy');

    Route::get('job-orders/{id}/pdf', [App\Http\Controllers\JobOrderController::class, 'downloadPdf'])
        ->name('job-orders.pdf');

    Route::get('job-orders/{id}/invoice', [App\Http\Controllers\JobOrderController::class, 'generateInvoice'])
        ->name('job-orders.invoice');

    Route::post('job-orders/{id}/cancel', [App\Http\Controllers\JobOrderController::class, 'cancel'])
        ->name('job-orders.cancel');

    Route::post('job-orders/{id}/assign', [App\Http\Controllers\JobOrderController::class, 'assignEmployee'])
        ->name('job-orders.assign_employee');

    Route::delete('job-orders/{id}', [App\Http\Controllers\JobOrderController::class, 'destroy'])
        ->name('job-orders.destroy');

    // Shop Admin Subscriptions & Multi-Shop Branches
    Route::get('subscription/expired', [SubscriptionController::class, 'expired'])->name('subscription.expired');
    Route::post('subscription/request-renewal', [SubscriptionController::class, 'requestRenewal'])->name('subscription.request_renewal');
    Route::get('subscription', [SubscriptionController::class, 'mySubscription'])->name('subscription.index')->middleware('admin');

    // Business Multi-Shop Branches
    Route::resource('branches', BranchController::class)->only(['index', 'create', 'store'])->middleware('admin');
    Route::post('branches/switch/{id}', [BranchController::class, 'switchBranch'])->name('branches.switch')->middleware('admin');

});



