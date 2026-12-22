<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

use App\Models\PurchaseOrder;
use App\Models\User;
use App\Services\MarketplaceInvoiceBridge;
use Illuminate\Support\Facades\Validator;

Artisan::command('user:create {email} {--name=} {--role=invoice_team : manager, invoice_team, or production_team}', function () {
    $data = Validator::make([
        'email' => strtolower($this->argument('email')),
        'name' => $this->option('name') ?: $this->ask('Name'),
        'role' => $this->option('role'),
        'password' => $this->secret('Password (at least 12 characters)'),
    ], [
        'email' => 'required|email|max:254|unique:users',
        'name' => 'required|string|max:100',
        'role' => 'required|in:manager,invoice_team,production_team',
        'password' => 'required|string|min:12|max:72',
    ]);

    if ($data->fails()) {
        $this->error($data->errors()->first());

        return 1;
    }

    $user = new User(collect($data->validated())->except('role')->all());
    $user->role = $data->validated()['role'];
    $user->save();
    $this->info(ucfirst($user->role).' account created.');

    return 0;
})->purpose('Create a workspace account with an assigned role');

Artisan::command('marketplace:sync-invoices', function () {
    PurchaseOrder::query()->each(function ($purchase) {
        app(MarketplaceInvoiceBridge::class)->link($purchase);
    });
    $this->info('Marketplace invoices synchronized.');
})->purpose('Create missing demo invoices for existing Marketplace purchases');
