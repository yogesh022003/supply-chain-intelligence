<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', fn (Blueprint $table) => $table->renameColumn('staff_opened_at', 'review_opened_at'));
    }

    public function down(): void
    {
        Schema::table('invoices', fn (Blueprint $table) => $table->renameColumn('review_opened_at', 'staff_opened_at'));
    }
};
