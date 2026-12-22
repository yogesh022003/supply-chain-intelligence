<?php

namespace Database\Seeders;

use App\Models\Marketplace;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class InvoiceWorkspaceSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local')) {
            return;
        }

        foreach (['invoice_team' => ['Demo Invoice Team', 'staff@invoice.test'], 'manager' => ['Demo Manager', 'admin@invoice.test'], 'production_team' => ['Demo Production Team', 'production@scgence.test']] as $role => [$name, $email]) {
            if (! User::where('email', $email)->exists()) {
                $user = new User(['name' => $name, 'email' => $email, 'password' => Str::password(32)]);
                $user->role = $role;
                $user->save();
            }
        }

        foreach (app(Marketplace::class)->suppliers() as $entry) {
            $supplier = Supplier::firstOrCreate(['name' => $entry['name']]);
            $supplier->products()->firstOrCreate(['code' => strtoupper(Str::slug($entry['material']))], [
                'description' => $entry['material'], 'unit_price_cents' => $entry['unitPrice'] * 100,
            ]);
        }
    }
}
