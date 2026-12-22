<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('production_batches', function (Blueprint $table): void {
            $table->id();
            $table->string('reference')->unique();
            $table->string('product');
            $table->string('factory');
            $table->unsignedInteger('quantity');
            $table->string('status')->index();
            $table->date('started_on');
            $table->date('expected_completion_on')->nullable();
            $table->date('ready_on')->nullable();
            $table->date('snapshot_date')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('production_batches');
    }
};
