<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The invoice integration already created this column; evolve it in place.
        DB::table('users')->where('role', 'admin')->update(['role' => 'manager']);
        DB::table('users')->where('role', 'staff')->update(['role' => 'invoice_team']);
        Schema::table('users', fn (Blueprint $table) => $table->string('role')->default('invoice_team')->change());
    }

    public function down(): void
    {
        DB::table('users')->where('role', 'manager')->update(['role' => 'admin']);
        DB::table('users')->where('role', 'invoice_team')->update(['role' => 'staff']);
        // Production accounts retain their distinct role and cannot acquire legacy admin access.
        Schema::table('users', fn (Blueprint $table) => $table->string('role')->default('staff')->change());
    }
};
