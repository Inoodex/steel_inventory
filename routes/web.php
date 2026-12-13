<?php

use App\Http\Controllers\{
    CustomerController, EmployeeController,
    ExpenseCategoryController, ExpenseController,
    FrontendController, InventoryController, LotController,
    PurchaseController,
    RevenueController, RoleController, PermissionController,
    SalaryController, SalesController,
    UserController, VendorController, BankDetailController,
    CompanyDetailController, PaymentController, ReturnController,
    ChartOfAccountController, JournalEntryController, LedgerController,
    TrialBalanceController, FinancialStatementController,
    FiscalYearController, WarehouseController,
    WorkerPayoutController, ShopController, MasterLogReportController,
    CustomerAdvanceController, VendorAdvanceController, BalanceTransferController,
    PurchaseReturnController
};

use Illuminate\Support\Facades\{Auth, Route};

Auth::routes(['register' => false, 'reset' => false, 'verify' => false]);
Route::get('/logout', function () {
    Auth::logout();
    request()->session()->invalidate();
    request()->session()->regenerateToken();
    return redirect()->route('login');
})->name('logout.get');

Route::get('/', function () {
    if (!Auth::check()) {
        return redirect()->route('login');
    }
    $user = Auth::user();
    if (($user->hasRole('Sales Executive') || $user->can('Sales Only Access')) && !$user->hasRole(['Super Admin', 'Admin', 'admin'])) {
        return redirect()->route('sales.index');
    }
    return redirect()->route('dashboard');
})->name('index');

// 1. DASHBOARD → accessible by Super Admin, Employee, and Sales Executive
Route::middleware(['auth', 'role_or_permission:Super Admin|Employee|Sales Executive|Sales Only Access'])->group(function () {

    // Dashboard - accessible by Super Admin and Employee (Sales Executive auto-redirects to sales.index)
    Route::get('/dashboard', [FrontendController::class, 'index'])->name('dashboard');
});

// 2. SALES & SHOP SALES MODULE → Super Admin, Sales Executive, or users with Sales Only Access / Sales Management
Route::middleware(['auth', 'role_or_permission:Super Admin|Sales Executive|Sales Only Access|Sales Management'])->group(function () {
    // Shop Sales
    Route::get('shops/sales/create', [ShopController::class, 'createSale'])->name('shops.sales.create');
    Route::get('shops/sales', [ShopController::class, 'sales'])->name('shops.sales.index');

    // Regular Sales
    Route::resource('sales', SalesController::class);
    Route::get('sales/invoice/{id}', [SalesController::class, 'makeInvoice'])->name('sales.invoice');
    Route::get('sales/invoice/{id}/pdf', [SalesController::class, 'downloadInvoicePdf'])->name('sales.invoice.pdf');
    Route::get('/sales/payments/{saleId?}', [SalesController::class, 'payments'])->name('sales.payments');
    Route::get('sales/{id}/details', [SalesController::class, 'getSaleDetails'])->name('sales.details');
    Route::post('/sales/process-payment', [SalesController::class, 'processPayment'])->name('sales.process-payment');
    Route::get('/sales/search-orders', [SalesController::class, 'searchOrders'])->name('sales.search-orders');
});

// 3. EVERYTHING ELSE → ONLY Super Admin
Route::middleware(['auth', 'role:Super Admin'])->group(function () {

    // === Administration ===
    Route::resource('users', UserController::class);
    Route::resource('role', RoleController::class);
    Route::resource('permission', PermissionController::class);
    Route::get('/user/pin', [UserController::class, 'pin'])->name('users.pin');
    Route::post('/user/pin', [UserController::class, 'pinStore'])->name('users.pin_store');
    // === Steel Inventory & Stock Registry ===
    Route::get('/inventory/pdf', [InventoryController::class, 'downloadPdf'])->name('inventory.pdf');
    Route::get('/inventory/opening-stock', [InventoryController::class, 'openingStock'])->name('inventory.opening-stock.create');
    Route::post('/inventory/opening-stock', [InventoryController::class, 'storeOpeningStock'])->name('inventory.opening-stock.store');
    Route::get('/inventory/opening-stock/{id}/edit', [InventoryController::class, 'editOpeningStock'])->name('inventory.opening-stock.edit');
    Route::put('/inventory/opening-stock/{id}', [InventoryController::class, 'updateOpeningStock'])->name('inventory.opening-stock.update');
    Route::delete('/inventory/opening-stock/{id}', [InventoryController::class, 'destroyOpeningStock'])->name('inventory.opening-stock.destroy');
    Route::get('/inventory', [InventoryController::class, 'index'])->name('inventory.index');
    Route::post('/inventory/{id}/status', [InventoryController::class, 'updateStatus'])->name('inventory.update_status');
    Route::resource('warehouses', WarehouseController::class);

    // === Shop & Retail Outlets Module ===
    Route::get('shops/stock-report', [ShopController::class, 'stockReport'])->name('shops.stock.index');
    Route::get('shops/stock-report/pdf', [ShopController::class, 'stockReportPdf'])->name('shops.stock.pdf');
    Route::get('shops/purchases/create', [ShopController::class, 'createPurchase'])->name('shops.purchases.create');
    Route::get('shops/purchases/{id}/edit', [ShopController::class, 'editPurchase'])->name('shops.purchases.edit');
    Route::put('shops/purchases/{id}', [ShopController::class, 'updatePurchase'])->name('shops.purchases.update');
    Route::get('shops/purchases', [ShopController::class, 'purchases'])->name('shops.purchases.index');
    Route::get('shops/returns', [ShopController::class, 'returns'])->name('shops.returns.index');
    Route::get('shops/returns/create', [ShopController::class, 'createReturn'])->name('shops.returns.create');
    Route::post('shops/returns', [ShopController::class, 'storeReturn'])->name('shops.returns.store');
    Route::get('shops/returns/sale-items/{saleId}', [ShopController::class, 'getSaleItems'])->name('shops.returns.sale.items');
    Route::get('shops/returns/{id}', [ShopController::class, 'showReturn'])->name('shops.returns.show');
    Route::delete('shops/returns/{id}', [ShopController::class, 'destroyReturn'])->name('shops.returns.destroy');
    Route::get('shops/settings', [ShopController::class, 'settings'])->name('shops.settings');
    Route::resource('shops', ShopController::class);

    // Backward-compatibility aliases for coils
    Route::get('coils', [InventoryController::class, 'index'])->name('coils.index');
    Route::post('coils/{id}/status', [InventoryController::class, 'updateStatus'])->name('coils.update_status');

    Route::get('/customers/pdf', [CustomerController::class, 'downloadPdf'])->name('customers.pdf');
    Route::get('/customers/{id}/ledger', [CustomerController::class, 'ledger'])->name('customers.ledger');
    Route::get('/customers/{id}/ledger/pdf', [CustomerController::class, 'ledgerPdf'])->name('customers.ledger.pdf');
    Route::resource('customers', CustomerController::class);
    Route::get('/vendors/pdf', [VendorController::class, 'downloadPdf'])->name('vendors.pdf');
    Route::get('/vendors/{id}/ledger', [VendorController::class, 'ledger'])->name('vendors.ledger');
    Route::get('/vendors/{id}/ledger/pdf', [VendorController::class, 'ledgerPdf'])->name('vendors.ledger.pdf');
    Route::resource('vendors', VendorController::class);

    Route::post('lots/quick-store', [LotController::class, 'quickStore'])->name('lots.quick_store');
    Route::resource('lots', LotController::class)->except(['create', 'edit']);

    Route::resource('purchase', PurchaseController::class);
    Route::get('purchase/latest-price/{id}', [PurchaseController::class, 'getLatestPrice'])->name('purchase.latest_price');

    // === Purchase Returns / Debit Notes ===
    Route::get('purchase-returns/ajax/vendor-purchases/{vendorId}', [PurchaseReturnController::class, 'getVendorPurchases'])->name('purchase-returns.vendor-purchases');
    Route::get('purchase-returns/{id}/pdf', [PurchaseReturnController::class, 'downloadPdf'])->name('purchase-returns.pdf');
    Route::resource('purchase-returns', PurchaseReturnController::class)->only(['index', 'create', 'store', 'show']);

    // === HR (Super Admin only) ===
    Route::resource('employees', EmployeeController::class);
    Route::get('employees/{id}', [EmployeeController::class, 'show'])->name('employees.view');
    Route::resource('salary', SalaryController::class);
    Route::resource('daily-expenses', ExpenseController::class)->names('dailyExpenses');
    Route::resource('expense-categories', ExpenseCategoryController::class);

    Route::get('/employee/{id}/advance-sum-by-month', [EmployeeController::class, 'getAdvanceSumByMonth']);
    Route::get('/employee/{id}/advance-sum', [ExpenseController::class, 'getAdvanceSum']);

    // === Reports & Analytics ===
    Route::get('master-report', [MasterLogReportController::class, 'index'])->name('reports.master');
    Route::get('master-report/pdf', [MasterLogReportController::class, 'pdf'])->name('reports.master.pdf');
    Route::get('purchase-report', [PurchaseController::class, 'reportIndex'])->name('purchase.report');
    Route::get('purchase/report', [PurchaseController::class, 'report'])->name('purchase.report.get');
    Route::get('purchase/report/pdf', [PurchaseController::class, 'reportPdf'])->name('purchase.report.pdf');
    Route::get('sales-report', [SalesController::class, 'report'])->name('sales.report');
    Route::get('sales-report/pdf', [SalesController::class, 'reportPdf'])->name('sales.report.pdf');
    Route::get('lots-report', [LotController::class, 'report'])->name('lots.report');
    Route::get('lots-report/pdf', [LotController::class, 'reportPdf'])->name('lots.report.pdf');
    Route::get('charges-report', [WorkerPayoutController::class, 'chargesReport'])->name('charges.report');
    Route::get('charges-report/pdf', [WorkerPayoutController::class, 'chargesReportPdf'])->name('charges.report.pdf');
    Route::redirect('extra-charges-report', '/charges-report')->name('sales.extra-charges-report');
    Route::get('extra-charges-report/pdf', [WorkerPayoutController::class, 'chargesReportPdf'])->name('sales.extra-charges-report.pdf');

    // Worker Extra Charges & Payouts Settlement Module
    Route::get('/worker-payouts', [WorkerPayoutController::class, 'index'])->name('worker-payouts.index');
    Route::post('/worker-payouts/batch-settle', [WorkerPayoutController::class, 'batchSettle'])->name('worker-payouts.batch-settle');
    Route::post('/worker-payouts/single-settle/{id}', [WorkerPayoutController::class, 'singleSettle'])->name('worker-payouts.single-settle');
    Route::post('/worker-payouts/{id}/void', [WorkerPayoutController::class, 'voidPayout'])->name('worker-payouts.void');
    Route::get('/worker-payouts/{id}/voucher-pdf', [WorkerPayoutController::class, 'voucherPdf'])->name('worker-payouts.voucher-pdf');
    Route::get('/revenues/pdf', [RevenueController::class, 'downloadPdf'])->name('revenues.pdf');
    Route::get('/revenues', [RevenueController::class, 'index'])->name('revenues.index');
    Route::post('/revenues/generate', [RevenueController::class, 'generate'])->name('revenues.generate');
    Route::get('/revenues/export/{id}', [RevenueController::class, 'export'])->name('revenues.export');
    Route::get('/due-payments', [SalesController::class, 'duePayments'])->name('due-payments.index');
    Route::get('/due-payments/pdf', [SalesController::class, 'duePaymentsPdf'])->name('due-payments.pdf');
    Route::get('/vendor-due-payments', [PurchaseController::class, 'duePayments'])->name('vendor-due-payments.index');
    Route::get('/vendor-due-payments/pdf', [PurchaseController::class, 'duePaymentsPdf'])->name('vendor-due-payments.pdf');

    // Customer Advances
    Route::get('/customer-advances', [CustomerAdvanceController::class, 'index'])->name('customer-advances.index');
    Route::get('/customer-advances/create', [CustomerAdvanceController::class, 'create'])->name('customer-advances.create');
    Route::post('/customer-advances', [CustomerAdvanceController::class, 'store'])->name('customer-advances.store');
    Route::post('/customer-advances/refund', [CustomerAdvanceController::class, 'refund'])->name('customer-advances.refund');
    Route::get('/customer-advances/pdf', [CustomerAdvanceController::class, 'pdf'])->name('customer-advances.pdf');
    Route::get('/customer-advances/{id}/receipt-pdf', [CustomerAdvanceController::class, 'receiptPdf'])->name('customer-advances.receipt-pdf');

    // Vendor Advances
    Route::get('/vendor-advances', [VendorAdvanceController::class, 'index'])->name('vendor-advances.index');
    Route::get('/vendor-advances/create', [VendorAdvanceController::class, 'create'])->name('vendor-advances.create');
    Route::post('/vendor-advances', [VendorAdvanceController::class, 'store'])->name('vendor-advances.store');
    Route::post('/vendor-advances/refund', [VendorAdvanceController::class, 'refund'])->name('vendor-advances.refund');
    Route::get('/vendor-advances/pdf', [VendorAdvanceController::class, 'pdf'])->name('vendor-advances.pdf');
    Route::get('/vendor-advances/{id}/voucher-pdf', [VendorAdvanceController::class, 'voucherPdf'])->name('vendor-advances.voucher-pdf');

    // Customer Sale Payments
    Route::post('/add-payment', [PaymentController::class, 'addPayment'])->name('add.payment');
    Route::post('/customer-due-payment', [PaymentController::class, 'payCustomerDue'])->name('customer.due.pay');
    Route::put('/payments/{id}', [PaymentController::class, 'updatePayment'])->name('payments.update');
    Route::delete('/delete-payment/{id}', [PaymentController::class, 'deletePayment'])->name('delete.payment');

    // Vendor Due Payments & Disbursements
    Route::post('/vendor-payments', [PaymentController::class, 'addVendorPayment'])->name('vendor-payments.store');
    Route::put('/vendor-payments/{id}', [PaymentController::class, 'updateVendorPayment'])->name('vendor-payments.update');
    Route::delete('/vendor-payments/{id}', [PaymentController::class, 'deleteVendorPayment'])->name('vendor-payments.destroy');

    Route::resource('bank-details', BankDetailController::class);
    Route::post('bank-details/{bankDetail}/set-default', [BankDetailController::class, 'setDefault'])->name('bank-details.set-default');
    
    Route::resource('company-details', CompanyDetailController::class)->except(['create', 'show', 'edit']);
    Route::post('company-details/{companyDetail}/set-default', [CompanyDetailController::class, 'setDefault'])->name('company-details.set-default');

        Route::get('product-returns', [ReturnController::class, 'index'])->name('returns.index');
        Route::get('product-returns/create', [ReturnController::class, 'create'])->name('returns.create');
        Route::post('product-returns', [ReturnController::class, 'store'])->name('returns.store');
        Route::get('product-returns/sale-items/{saleId}', [ReturnController::class, 'getSaleItems'])->name('returns.sale.items');
        Route::get('product-returns/{id}', [ReturnController::class, 'show'])->name('returns.show');
        Route::delete('product-returns/{id}', [ReturnController::class, 'destroy'])->name('returns.destroy');
        Route::patch('product-returns/{id}/approve', [ReturnController::class, 'approve'])->name('returns.approve');
        Route::patch('product-returns/{id}/complete', [ReturnController::class, 'complete'])->name('returns.complete');
        Route::patch('product-returns/{id}/reject', [ReturnController::class, 'reject'])->name('returns.reject');

        // ===================================================
        // DOUBLE-ENTRY ACCOUNTS & BOOKKEEPING (SUPER ADMIN)
        // ===================================================
        Route::prefix('accounts')->group(function () {
            // Redirect legacy accounts dashboard to Main Unified Dashboard
            Route::get('dashboard', function () {
                return redirect('/');
            })->name('accounts.dashboard');

            // Chart of Accounts
            Route::resource('chart-of-accounts', ChartOfAccountController::class);

            // Journal Entries & Vouchers
            Route::get('journal-entries/csv', [JournalEntryController::class, 'exportCsv'])->name('journal-entries.csv');
            Route::get('journal-entries/{journalEntry}/pdf', [JournalEntryController::class, 'downloadPdf'])->name('journal-entries.pdf');
            Route::post('journal-entries/{journalEntry}/reverse', [JournalEntryController::class, 'reverse'])->name('journal-entries.reverse');
            Route::resource('journal-entries', JournalEntryController::class)->except(['edit', 'update', 'destroy']);

            // Balance Transfers (Fund Transfers / Contra Vouchers)
            Route::get('balance-transfers', [BalanceTransferController::class, 'index'])->name('balance-transfers.index');
            Route::get('balance-transfers/create', [BalanceTransferController::class, 'create'])->name('balance-transfers.create');
            Route::post('balance-transfers', [BalanceTransferController::class, 'store'])->name('balance-transfers.store');
            Route::get('balance-transfers/{id}', [BalanceTransferController::class, 'show'])->name('balance-transfers.show');
            Route::get('balance-transfers/{id}/pdf', [BalanceTransferController::class, 'downloadPdf'])->name('balance-transfers.pdf');
            Route::post('balance-transfers/{id}/reverse', [BalanceTransferController::class, 'reverse'])->name('balance-transfers.reverse');

            // General Ledger
            Route::get('ledger', [LedgerController::class, 'index'])->name('ledger.index');
            Route::get('ledger/pdf', [LedgerController::class, 'downloadPdf'])->name('ledger.pdf');
            Route::get('ledger/csv', [LedgerController::class, 'exportCsv'])->name('ledger.csv');

            // Trial Balance
            Route::get('trial-balance', [TrialBalanceController::class, 'index'])->name('trial-balance.index');
            Route::get('trial-balance/pdf', [TrialBalanceController::class, 'downloadPdf'])->name('trial-balance.pdf');
            Route::get('trial-balance/csv', [TrialBalanceController::class, 'exportCsv'])->name('trial-balance.csv');

            // Financial Statements & Reports
            Route::get('reports/profit-loss', [FinancialStatementController::class, 'profitLoss'])->name('reports.profit-loss');
            Route::get('reports/profit-loss/pdf', [FinancialStatementController::class, 'profitLossPdf'])->name('reports.profit-loss.pdf');
            Route::get('reports/profit-loss/csv', [FinancialStatementController::class, 'profitLossCsv'])->name('reports.profit-loss.csv');
            Route::get('reports/balance-sheet', [FinancialStatementController::class, 'balanceSheet'])->name('reports.balance-sheet');
            Route::get('reports/balance-sheet/pdf', [FinancialStatementController::class, 'balanceSheetPdf'])->name('reports.balance-sheet.pdf');
            Route::get('reports/balance-sheet/csv', [FinancialStatementController::class, 'balanceSheetCsv'])->name('reports.balance-sheet.csv');
            Route::get('reports/cash-flow', [FinancialStatementController::class, 'cashFlow'])->name('reports.cash-flow');

            // Fiscal Years & Year-End Close
            Route::get('fiscal-years', [FiscalYearController::class, 'index'])->name('fiscal-years.index');
            Route::post('fiscal-years', [FiscalYearController::class, 'store'])->name('fiscal-years.store');
            Route::post('fiscal-years/{fiscalYear}/set-active', [FiscalYearController::class, 'setActive'])->name('fiscal-years.set-active');
            Route::post('fiscal-years/{fiscalYear}/close', [FiscalYearController::class, 'closeYear'])->name('fiscal-years.close');
        });
});

