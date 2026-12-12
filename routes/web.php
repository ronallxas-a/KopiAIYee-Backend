<?php

use App\Support\OrderReceipt;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

$renderWebOrder = function (Request $request) {
    $table = trim((string) ($request->query('table') ?? $request->query('meja') ?? ''));
    return view('web_order', [
        'initialTable' => mb_substr($table, 0, 20),
    ]);
};

Route::get('/', $renderWebOrder)->name('web.home');
Route::get('/order', $renderWebOrder)->name('web.order');
// Public shell only; all dashboard data/actions require Sanctum and role checks.
Route::view('/dashboard', 'staff_dashboard')->name('web.dashboard');

Route::get('/qr', function (Request $request) {
    $table = trim((string) ($request->query('table') ?? $request->query('meja') ?? ''));
    return view('qr_order', [
        'initialTable' => mb_substr($table, 0, 20),
        'defaultBaseUrl' => rtrim($request->getSchemeAndHttpHost(), '/'),
    ]);
})->name('web.qr');

Route::get('/struk/{orderNumber}', function (Request $request, string $orderNumber) {
    $order = OrderReceipt::findByOrderNumber($orderNumber, $request->getSchemeAndHttpHost());
    abort_unless($order !== null, 404);
    abort_unless(
        OrderReceipt::hasValidToken((int) $order->id, (string) $order->order_number, (string) $request->query('token', '')),
        403
    );

    return view('receipt', [
        'order' => $order,
        'autoPrint' => $request->boolean('print'),
    ]);
})->name('web.receipt');
