<?php

use App\Http\Controllers\ContractController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\RoomController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('rooms.index');
});

Route::resource('rooms', RoomController::class);

Route::resource('contracts', ContractController::class)->only([
    'index',
    'create',
    'store',
    'show',
    'edit',
    'update',
]);
Route::patch('/contracts/{contract}/checkout', [ContractController::class, 'checkout'])
    ->name('contracts.checkout');

Route::get('/invoices-export', [InvoiceController::class, 'export'])->name('invoices.export');
Route::get('/khqr-image', [InvoiceController::class, 'khqrImage'])->name('invoices.khqr-image');
Route::post('/invoices/{invoice}/pay', [InvoiceController::class, 'pay'])->name('invoices.pay');
Route::resource('invoices', InvoiceController::class)->only([
    'index',
    'create',
    'store',
    'show',
    'edit',
    'update',
]);
