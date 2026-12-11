<?php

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

Route::get('/qr', function (Request $request) {
    $table = trim((string) ($request->query('table') ?? $request->query('meja') ?? ''));
    return view('qr_order', [
        'initialTable' => mb_substr($table, 0, 20),
        'defaultBaseUrl' => rtrim($request->getSchemeAndHttpHost(), '/'),
    ]);
})->name('web.qr');
