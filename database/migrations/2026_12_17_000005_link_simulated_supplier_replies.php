<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('supplier_replies', function (Blueprint $table) {
            $table->foreignId('simulated_for_correction_id')->nullable()->unique()->constrained('supplier_corrections');
        });
    }

    public function down(): void
    {
        Schema::table('supplier_replies', function (Blueprint $table) {
            $table->dropUnique(['simulated_for_correction_id']);
            $table->dropConstrainedForeignId('simulated_for_correction_id');
        });
    }
};
