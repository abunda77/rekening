<?php

use App\Http\Controllers\AccountPdfExportController;
use App\Http\Controllers\AccountXlsxExportController;
use App\Http\Controllers\CardPdfExportController;
use App\Http\Controllers\CardXlsxExportController;
use App\Http\Controllers\CompanyAccountPdfExportController;
use App\Http\Controllers\CompanyAccountXlsxExportController;
use App\Http\Controllers\CustomerPdfExportController;
use App\Http\Controllers\CustomerXlsxExportController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExpiredAccountExportController;
use App\Livewire\Agent\Auth\Login as AgentLogin;
use App\Livewire\Agent\Dashboard as AgentDashboard;
use App\Livewire\Agent\HelpDesk;
use App\Livewire\Agent\Shipment;
use App\Livewire\Rekening\AccountCrud;
use App\Livewire\Rekening\AccountStockCrud;
use App\Livewire\Rekening\ActivityLogCrud;
use App\Livewire\Rekening\AgentCrud;
use App\Livewire\Rekening\AgentSupplierCrud;
use App\Livewire\Rekening\BlockedIpCrud;
use App\Livewire\Rekening\CardCrud;
use App\Livewire\Rekening\CompanyAccountCrud;
use App\Livewire\Rekening\ComplaintCrud;
use App\Livewire\Rekening\CustomerCrud;
use App\Livewire\Rekening\DatabaseBackupCrud;
use App\Livewire\Rekening\ExpiredAccount;
use App\Livewire\Rekening\NoteCrud;
use App\Livewire\Rekening\PermissionCrud;
use App\Livewire\Rekening\RoleCrud;
use App\Livewire\Rekening\ShipmentCrud;
use App\Livewire\Rekening\UserCrud;
use App\Models\DatabaseBackup;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
})->name('home');

Route::get('dashboard', DashboardController::class)
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::get('dashboard/export/{type}', [DashboardController::class, 'exportPdf'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard.export-pdf');

// Rekening Management Routes
Route::middleware(['auth', 'verified'])->prefix('rekening')->group(function () {
    Route::get('/agents', AgentCrud::class)->name('rekening.agents');
    Route::get('/agent-suppliers', AgentSupplierCrud::class)->name('rekening.agent-suppliers');
    Route::get('/customers', CustomerCrud::class)->name('rekening.customers');
    Route::get('/customers/export/pdf', CustomerPdfExportController::class)->name('rekening.customers.export.pdf');
    Route::get('/customers/export/xlsx', CustomerXlsxExportController::class)->name('rekening.customers.export.xlsx');
    Route::get('/accounts', AccountCrud::class)->name('rekening.accounts');
    Route::get('/accounts/export/pdf', AccountPdfExportController::class)->name('rekening.accounts.export.pdf');
    Route::get('/accounts/export/xlsx', AccountXlsxExportController::class)->name('rekening.accounts.export.xlsx');
    Route::get('/company-accounts', CompanyAccountCrud::class)->name('rekening.company-accounts');
    Route::get('/company-accounts/export/pdf', CompanyAccountPdfExportController::class)->name('rekening.company-accounts.export.pdf');
    Route::get('/company-accounts/export/xlsx', CompanyAccountXlsxExportController::class)->name('rekening.company-accounts.export.xlsx');
    Route::get('/expired-accounts', ExpiredAccount::class)->name('rekening.expired-accounts');
    Route::get('/expired-accounts/export', ExpiredAccountExportController::class)->name('rekening.expired-accounts.export');
    Route::get('/account-stocks', AccountStockCrud::class)->name('rekening.account-stocks');
    Route::get('/cards', CardCrud::class)->name('rekening.cards');
    Route::get('/cards/export/pdf', CardPdfExportController::class)->name('rekening.cards.export.pdf');
    Route::get('/cards/export/xlsx', CardXlsxExportController::class)->name('rekening.cards.export.xlsx');
    Route::get('/complaints', ComplaintCrud::class)->name('rekening.complaints');
    Route::get('/shipments', ShipmentCrud::class)->name('rekening.shipments');
    Route::get('/notes', NoteCrud::class)->name('rekening.notes');

    Route::get('/roles', RoleCrud::class)->name('rekening.roles')->middleware(['role:Super Admin']);
    Route::get('/permissions', PermissionCrud::class)->name('rekening.permissions')->middleware(['role:Super Admin']);
    Route::get('/users', UserCrud::class)->name('rekening.users')->middleware(['role:Super Admin']);
    Route::get('/backups', DatabaseBackupCrud::class)->name('rekening.backups')->middleware(['role:Super Admin']);
    Route::get('/activities', ActivityLogCrud::class)->name('rekening.activities')->middleware(['role:Super Admin']);
    Route::get('/blocked-ips', BlockedIpCrud::class)->name('rekening.blocked-ips')->middleware(['role:Super Admin']);

    // Backup download route
    Route::get('/backups/{backup}/download', function (DatabaseBackup $backup) {
        if (! $backup->file_exists) {
            abort(404, 'File backup tidak ditemukan.');
        }

        return response()->download($backup->file_path, $backup->filename);
    })->name('rekening.backups.download')->middleware(['role:Super Admin']);
});

// User Portal Routes (guard: agent)
Route::prefix('user')->name('agent.')->group(function () {
    Route::get('/login', AgentLogin::class)->middleware('guest:agent')->name('login');
    Route::get('/dashboard', AgentDashboard::class)->middleware('auth:agent')->name('dashboard');
});

// Agent Portal Routes
Route::prefix('agent')->name('agent.')->group(function () {
    Route::get('/help-desk', HelpDesk::class)->middleware('auth:agent')->name('help-desk');
    Route::get('/shipment', Shipment::class)->middleware('auth:agent')->name('shipment');
});

require __DIR__.'/settings.php';
