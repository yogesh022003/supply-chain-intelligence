<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('simulation_runs', function (Blueprint $table): void {
            $table->id();
            $table->string('supplier_id');
            $table->string('supplier_name');
            $table->string('alternate_name');
            $table->date('outage_start');
            $table->unsignedTinyInteger('duration');
            $table->json('snapshot');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('simulation_runs');
    }
};
