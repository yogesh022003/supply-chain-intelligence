<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('demo_location_stock', function (Blueprint $table): void {
            $table->date('snapshot_date');
            $table->string('location');
            $table->string('material');
            $table->unsignedInteger('units');
            $table->primary(['snapshot_date', 'location', 'material']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('demo_location_stock');
    }
};
