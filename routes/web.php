<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;

use App\Http\Controllers\TableController;
use App\Http\Controllers\CustomerOrderController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\WaiterController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\Waiter\WaiterAuthController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Admin\TableController as AdminTableController;
use App\Http\Controllers\StockController;
use App\Http\Controllers\OrderManagementController;
use App\Http\Controllers\PublicMenuController;
use App\Http\Controllers\ReservationController;
use App\Http\Controllers\SessionController;
use App\Http\Controllers\Admin\ReservationController as AdminReservationController;
use App\Http\Controllers\CustomerCartController;
use App\Http\Controllers\Cashier\CashierAuthController;
use App\Http\Controllers\CashierController;

// Customer panel controllerları
use App\Http\Controllers\Customer\CustomerAuthController;
use App\Http\Controllers\Customer\CustomerHomeController;
use App\Http\Controllers\Customer\MenuController;
use App\Http\Controllers\Customer\AddressController;
use App\Http\Controllers\Customer\CheckoutController;

use App\Http\Middleware\SessionActivityTracker;
use App\Http\Controllers\Kitchen\Auth\LoginController as KitchenLoginController;
use App\Http\Controllers\Kitchen\OrderController as KitchenOrderController;

/*
|--------------------------------------------------------------------------
| Admin
|--------------------------------------------------------------------------
*/
/*
|--------------------------------------------------------------------------
| Session Management & API Routes
|--------------------------------------------------------------------------
*/
Route::prefix('api')->name('api.')->group(function () {
    Route::get('/csrf-token', [SessionController::class, 'getCsrfToken'])->name('csrf.token');
    Route::get('/session/status', [SessionController::class, 'checkStatus'])->name('session.status');
    Route::post('/session/heartbeat', [SessionController::class, 'heartbeat'])->name('session.heartbeat');
    Route::post('/session/browser-close', [SessionController::class, 'browserClose'])->name('session.browser-close');
});

// Session expired page
Route::get('/session-expired', [SessionController::class, 'expired'])->name('session.expired');
Route::post('/logout', [SessionController::class, 'logout'])->name('logout');

// Admin login routes (accessible to guests)
Route::prefix('admin')->name('admin.')->group(function () {
    // /admin → akıllı giriş noktası
    Route::get('/', function () {
        if (Auth::check() && Auth::user()->role === 'admin') {
            return redirect()->route('admin.dashboard');
        }
        return redirect()->route('admin.login');
    })->name('entry'); // landing'ten buna link ver

    /** Misafir (login ekranları) */
    Route::middleware(['guest'])->group(function () {
        Route::get('/login', [AdminAuthController::class, 'showLoginForm'])->name('login');      // admin.login
        Route::post('/login', [AdminAuthController::class, 'login'])->name('login.post');        // admin.login.post
    });
});

// Admin authenticated routes
Route::prefix('admin')->name('admin.')->middleware(['auth:admin', 'multi.auth:admin,admin'])->group(function () {
    /** Girişli admin */
    Route::get('/dashboard', [AdminController::class, 'dashboard'])->name('dashboard');                  // admin.dashboard
    // Satış Raporları
    Route::get('/reports/sales', [AdminController::class, 'salesReports'])->name('reports.sales');
    Route::get('/reports/sales/{id}', [AdminController::class, 'salesReportShow'])->whereNumber('id')->name('reports.sales.show');
    Route::get('/reports/sales/{id}/export/{format}', [AdminController::class, 'exportSalesReport'])
        ->whereNumber('id')
        ->whereIn('format', ['pdf','csv'])
        ->name('reports.sales.export');
    Route::get('/reports/sales/live/export/{format}', [AdminController::class, 'exportLiveSalesReport'])
        ->whereIn('format', ['pdf','csv'])
        ->name('reports.sales.live.export');
    Route::get('/dashboard/stats', [AdminController::class, 'dashboardStats'])->name('dashboard.stats'); // admin.dashboard.stats
    Route::get('/notifications', [AdminController::class, 'getNotifications'])->name('notifications');                  // admin.dashboard

    Route::post('/logout', [AdminAuthController::class, 'logout'])->name('logout');                      // admin.logout
    Route::get('/logout', [AdminAuthController::class, 'logout'])->name('logout.get');                   // admin.logout (GET fallback)

    Route::prefix('tables')
        ->name('tables.')
        ->controller(AdminTableController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->name('store');
            Route::post('/{table}/clear', 'clear')->whereNumber('table')->name('clear');
            Route::delete('/{table}', 'destroy')->whereNumber('table')->name('destroy');

            Route::post('/assign-waiter', 'assignWaiter')->name('assign.waiter');
            Route::post('/bulk-assign', 'bulkAssign')->name('bulk.assign');
            Route::get('/assignment-report', 'assignmentReport')->name('assignment.report');

            // PDF (toplu ve tek)
            Route::post('/qr-pdf', 'qrPdfAll')->name('qr.pdf');
            Route::get('/{table}/qr-pdf', 'qrPdfSingle')->whereNumber('table')->name('qr.single');
        });

    Route::prefix('categories')->name('categories.')->controller(CategoryController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::get('/{id}', 'show')->whereNumber('id')->name('show');
        Route::put('/{id}', 'update')->whereNumber('id')->name('update');
        Route::delete('/{id}', 'destroy')->whereNumber('id')->name('destroy');
    });

    Route::prefix('products')->name('products.')->controller(ProductController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::get('/{id}', 'show')->whereNumber('id')->name('show');
        Route::put('/{id}', 'update')->whereNumber('id')->name('update');
        Route::delete('/{id}', 'destroy')->whereNumber('id')->name('destroy');
        Route::patch('/{id}/deactivate', 'deactivate')->whereNumber('id')->name('deactivate');
        Route::patch('/{id}/activate', 'activate')->whereNumber('id')->name('activate');

        Route::post('/bulk', 'bulkAction')->name('bulk');
    });

    Route::prefix('users')->name('users.')->controller(UserController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::put('/{user}', 'update')->whereNumber('user')->name('update');
        Route::delete('/{user}', 'destroy')->whereNumber('user')->name('destroy');
        Route::get('/{id}/permissions', 'permissions')->whereNumber('id')->name('permissions');
    });

    Route::prefix('stock')->name('stock.')->controller(StockController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/low-stock', 'lowStock')->name('low-stock');
        Route::get('/reports', 'reports')->name('reports');
        Route::get('/export', 'exportStock')->name('export');
        Route::get('/stats', 'stockStats')->name('stats');
        Route::get('/alerts', 'checkStockAlerts')->name('alerts');
        Route::get('/suggestions', 'restockSuggestions')->name('suggestions');
        Route::get('/{product}/history', 'stockHistory')->name('history');
        Route::put('/{product}/update', 'updateStock')->name('update');
        Route::post('/bulk-update', 'bulkUpdateStock')->name('bulk-update');
    });

    Route::prefix('orders')->name('orders.')->controller(OrderManagementController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/bulk-status', 'bulkUpdateStatus')->name('bulk-status');
        Route::delete('/bulk-delete', 'bulkDelete')->name('bulk-delete');
        Route::get('/stats/realtime', 'realtimeUpdates')->name('realtime');
        Route::get('/export/csv', 'export')->name('export');
        Route::get('/{order}', 'show')->name('show');
        Route::put('/{order}/status', 'updateStatus')->name('update-status');
        Route::delete('/{order}', 'destroy')->name('destroy');
        Route::get('/{order}/print', 'print')->name('print');
    });

    Route::prefix('reservations')->name('reservations.')->controller(AdminReservationController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/{reservation}', 'show')->whereNumber('reservation')->name('show');
        Route::post('/{reservation}/approve', 'approve')->whereNumber('reservation')->name('approve');
        Route::post('/{reservation}/reject', 'reject')->whereNumber('reservation')->name('reject');
        Route::delete('/{reservation}', 'destroy')->whereNumber('reservation')->name('destroy');
        Route::get('/_unread-count', 'unreadCount')->name('unread_count');
    });

});

/*
|--------------------------------------------------------------------------
| Landing
|--------------------------------------------------------------------------
*/
Route::get('/', fn() => view('landing'))->name('landing');
Route::get('/menu', [PublicMenuController::class, 'index'])->name('public.menu');
Route::get('/reservation', [ReservationController::class, 'index'])->name('reservation.index');
Route::post('/reservation', [ReservationController::class, 'store'])->name('reservation.store');

/*
|--------------------------------------------------------------------------
| Kasa (Cashier)
|--------------------------------------------------------------------------
*/
Route::prefix('cashier')->name('cashier.')->group(function () {
    // Akıllı giriş noktası
    Route::get('/', function () {
        if (Auth::guard('cashier')->check() && Auth::guard('cashier')->user()->role === 'cashier') {
            return redirect()->route('cashier.dashboard');
        }
        return redirect()->route('cashier.login');
    })->name('entry');

    // Misafir (login ekranları)
    Route::middleware(['guest'])->group(function () {
        Route::get('/login', [CashierAuthController::class, 'showLoginForm'])->name('login');
        Route::post('/login', [CashierAuthController::class, 'login'])->name('login.post');
    });

    // Giriş yapan kasiyer
    Route::middleware([
        'auth:cashier',
        'multi.auth:cashier,cashier',
        'prevent.back.history',
    ])->group(function () {
        // Çıkış
        Route::post('/logout', [CashierAuthController::class, 'logout'])->name('logout');
        Route::get('/logout', [CashierAuthController::class, 'logout'])->name('logout.get');

        // Dashboard
        Route::get('/dashboard', [CashierController::class, 'index'])->name('dashboard');
        // Gün sonu raporu (özet sağ panel + detay sayfa)
        Route::get('/reports/day', [CashierController::class, 'dayReport'])->name('reports.day');
        Route::get('/reports/history', [CashierController::class, 'previousReports'])->name('reports.history');
        Route::get('/reports/{id}', [CashierController::class, 'showReport'])->name('reports.show');
        Route::post('/end-day', [CashierController::class, 'endDay'])->name('end-day');

        // ⚡ Gerçek zamanlı istatistikler & masa durumu API
        Route::get('/api/realtime-stats', [CashierController::class, 'realtimeStats'])->name('api.realtime-stats');
        Route::put('/api/tables/{table}/status', [CashierController::class, 'updateTableStatus'])->name('api.update-table-status');

        // 🔹 Masa detayları
        Route::get('/table/{table}', [CashierController::class, 'showTable'])->name('table');
        // Receipt preview (JSON) and PDF download
        Route::get('/table/{table}/receipt/preview', [CashierController::class, 'receiptPreview'])->name('table.receipt.preview');
        Route::get('/table/{table}/receipt/pdf', [CashierController::class, 'receiptPdf'])->name('table.receipt.pdf');
        // Payments & Closing
        Route::post('/table/{table}/payments', [CashierController::class, 'addPayment'])->name('payments.add');
        Route::delete('/payments/{payment}', [CashierController::class, 'voidPayment'])->name('payments.void');
        Route::post('/table/{table}/close', [CashierController::class, 'closeTable'])->name('table.close');

        // 🎟️ İndirim işlemleri (session-based)
        Route::post('/table/{table}/discount', [CashierController::class, 'setSessionDiscount'])->name('table.discount');
        Route::post('/table/{table}/apply-discount', [CashierController::class, 'applyDiscount'])->name('table.apply-discount');
        Route::post('/table/{table}/undo-discount', [CashierController::class, 'undoLastDiscount'])->name('table.undo-discount');
        // Cancel selected items
        Route::post('/table/{table}/cancel-items', [CashierController::class, 'cancelItems'])->name('table.cancel-items');
        Route::post('/table/{table}/undo-cancel', [CashierController::class, 'undoLastCancel'])->name('table.undo-cancel');
    });
});

/*
|--------------------------------------------------------------------------
| Müşteri (QR)
|--------------------------------------------------------------------------
*/
Route::get('/table/{token}', [CustomerOrderController::class, 'index'])->name('customer.table.token');
Route::post('/table/{token}/cart/add', [CustomerOrderController::class, 'addToCart'])->name('customer.cart.add');
Route::post('/table/{token}/cart/remove/{productId}', [CustomerOrderController::class, 'removeFromCart'])->name('customer.cart.remove');
Route::post('/table/{token}/cart/clear', [CustomerOrderController::class, 'clearCart'])->name('customer.cart.clear');
Route::post('/table/{token}/checkout', [CustomerOrderController::class, 'checkout'])->name('customer.checkout');
Route::post('/table/{token}/call-waiter', [CustomerOrderController::class, 'callWaiter'])->name('customer.call');
Route::post('/table/{token}/pay', [CustomerOrderController::class, 'pay'])->name('customer.pay');
Route::get('/table/{token}/pay', function ($token) {
    $table = \App\Models\Table::where('token', $token)->firstOrFail();
    $orders = \App\Models\Order::with(['items.product'])
        ->where('table_id', $table->id)
        ->whereNotIn('status', ['paid', 'cancelled'])
        ->orderBy('created_at', 'asc')
        ->get();
    $total = 0;
    foreach ($orders as $ord) {
        foreach ($ord->items as $it) {
            $total += (float) ($it->line_total ?? 0);
        }
    }
    return view('customer.pay', compact('table', 'orders', 'total'));
})->name('customer.pay.view');

Route::get('/table/{token}/cart', [CustomerCartController::class, 'view'])->name('customer.cart.view');
Route::get('/table/{token}/cart/items', [CustomerCartController::class, 'items'])->name('customer.cart.items');
Route::get('/table/{token}/menu/{category}', [CustomerOrderController::class, 'category'])->name('customer.menu');

/*
|--------------------------------------------------------------------------
| Garson
|--------------------------------------------------------------------------
*/
Route::prefix('waiter')->name('waiter.')->group(function () {
    // /waiter → akıllı giriş noktası
    Route::get('/', function () {
        if (Auth::check() && Auth::user()->role === 'waiter') {
            return redirect()->route('waiter.dashboard');
        }
        return redirect()->route('waiter.login');
    })->name('entry');

    // Misafir (login)
    Route::middleware(['guest'])->group(function () {
        Route::get('/login', [WaiterAuthController::class, 'showLoginForm'])->name('login');
        Route::post('/login', [WaiterAuthController::class, 'login'])->name('login.post');
    });

    // Giriş yapan garson
    Route::middleware([
        'auth:waiter',
        'multi.auth:waiter,waiter',
        'prevent.back.history',
    ])->group(function () {

        // Çıkış
        Route::post('/logout', [WaiterAuthController::class, 'logout'])->name('logout');
        Route::get('/logout',  [WaiterAuthController::class, 'logout'])->name('logout.get');

        // Dashboard
        Route::get('/dashboard', [WaiterController::class, 'index'])->name('dashboard');
        Route::get('/dashboard/_digest', [WaiterController::class, 'dashboardDigest'])->name('dashboard.digest');

        // Masa sayfaları
        Route::get('/table/{table}',        [WaiterController::class, 'showTable'])->name('table');
        Route::get('/table/{table}/_data',  [WaiterController::class, 'data'])->name('table.data');
        Route::post('/table/{table}/close', [WaiterController::class, 'closeTable'])->name('table.close');

        // Menü (kategori + ürün) ve ürün ekleme
        Route::get('/table/{table}/menu',   [WaiterController::class, 'menu'])->name('table.menu');
        Route::post('/table/{table}/items', [WaiterController::class, 'addItems'])->name('table.items.add');

        // Kalem durum güncelle (doğru route)
        Route::post('/orders/items/status', [WaiterController::class, 'updateItemsStatus'])->name('orders.items.status');
        Route::post('/orders/cancel-items', [WaiterController::class, 'cancelItems'])->name('orders.cancel-items');

        // Sipariş durum güncelle & kalem iptal
        Route::post('/orders/{order}/status', [WaiterController::class, 'updateOrderStatus'])->name('orders.status');
    
        // Garson çağrısı yönetimi
        Route::get('/calls', [WaiterController::class, 'calls'])->name('calls');
        Route::get('/calls/_digest', [WaiterController::class, 'callsDigest'])->name('calls.digest');
        Route::post('/calls/{call}/respond', [WaiterController::class, 'respondToCall'])->name('calls.respond');
        Route::delete('/calls/{call}', [WaiterController::class, 'deleteCall'])->name('calls.delete');
    });
});

// Debug routes (sadece development için)
if (config('app.debug')) {
    Route::prefix('debug')->name('debug.')->controller(App\Http\Controllers\DebugController::class)->group(function () {
        Route::get('/cache-status', 'cacheStatus')->name('cache.status');
        Route::post('/clear-cache', 'clearCache')->name('cache.clear');
    });
}

// (isteğe bağlı) debug logout
Route::get('/_force_logout', function (\Illuminate\Http\Request $request) {
    Auth::logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();
    return 'forced logout';
});

// /login -> tercih edilen panel login'i
Route::get('/login', function () {
    return redirect()->route('admin.login');
})->name('login');

// --- KITCHEN (Mutfak) ---

Route::prefix('kitchen')->name('kitchen.')->group(function () {
    Route::get('/',  [KitchenLoginController::class, 'showLoginForm'])->name('login');
    Route::post('/', [KitchenLoginController::class, 'login'])->name('login.post');
    Route::post('/logout', [KitchenLoginController::class, 'logout'])->name('logout');

    Route::middleware('auth:kitchen')->group(function () {
        Route::get('/dashboard', fn () => view('kitchen.dashboard'))->name('dashboard');

        Route::prefix('api')->name('api.')->group(function () {
            Route::get('/orders', [KitchenOrderController::class, 'index'])->name('orders.index');
            Route::post('/orders/{order}/status', [KitchenOrderController::class, 'updateStatus'])->name('orders.status');
            Route::post('/orders/{order}/items/status', [KitchenOrderController::class, 'updateItemsStatus'])->name('orders.items.status');
        });
    });
});




// =================== CUSTOMER PANEL ===================
Route::prefix('customer')->name('customer.')->group(function () {

    // 🔓 Login/Register her zaman açılsın diye guest:customer KALDIRILDI
    Route::get('register', [CustomerAuthController::class, 'showRegister'])->name('register');
    Route::post('register', [CustomerAuthController::class, 'register'])->name('register.store');

    Route::get('login', [CustomerAuthController::class, 'showLogin'])->name('login');
    Route::post('login', [CustomerAuthController::class, 'login'])->name('login.store');

    // AUTHENTICATED
    Route::middleware('auth:customer')->group(function () {
        Route::post('logout', [CustomerAuthController::class, 'logout'])->name('logout');

        Route::get('dashboard', [CustomerHomeController::class, 'index'])->name('home');

        // Menü (QR simülasyonu – channel ile)
        Route::get('menu', [MenuController::class, 'index'])->name('menu');

        // Adres defteri
        Route::get('addresses', [AddressController::class, 'index'])->name('address.index');
        Route::get('addresses/create', [AddressController::class, 'create'])->name('address.create');
        Route::post('addresses', [AddressController::class, 'store'])->name('address.store');
        Route::get('addresses/{address}/edit', [AddressController::class, 'edit'])->name('address.edit');
        Route::put('addresses/{address}', [AddressController::class, 'update'])->name('address.update');
        Route::delete('addresses/{address}', [AddressController::class, 'destroy'])->name('address.destroy');
        Route::patch('addresses/{address}/make-default', [AddressController::class, 'makeDefault'])->name('address.make_default');

        // Checkout
        Route::get('checkout', [CheckoutController::class, 'show'])->name('checkout.show');
        Route::post('checkout', [CheckoutController::class, 'store'])->name('checkout.store');

        // Sipariş sayfası (örnek)
        Route::get('orders/{order}', function (\App\Models\Order $order) {
            abort_unless($order->customer_id === auth('customer')->id(), 403);
            return view('customer.orders.show', compact('order'));
        })->name('orders.show');
    });
});
