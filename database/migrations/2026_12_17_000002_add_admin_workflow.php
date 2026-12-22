<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->string('role')->default('staff'));
        Schema::table('suppliers', fn (Blueprint $table) => $table->string('email')->nullable());
        Schema::table('invoices', function (Blueprint $table) {
            $table->unsignedBigInteger('payable_cents')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->date('due_date')->nullable();
            $table->date('payment_date')->nullable();
            $table->string('payment_reference')->nullable();
        });
        Schema::create('invoice_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->json('snapshot');
            $table->timestamps();
        });
        Schema::create('supplier_corrections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('invoice_version');
            $table->string('recipient');
            $table->string('subject');
            $table->text('body');
            $table->json('expected_lines');
            $table->text('note');
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('supplier_corrections');
        Schema::dropIfExists('invoice_revisions');
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropConstrainedForeignId('reviewed_by');
            $table->dropColumn(['payable_cents', 'reviewed_at', 'due_date', 'payment_date', 'payment_reference']);
        });
        Schema::table('suppliers', fn (Blueprint $table) => $table->dropColumn('email'));
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('role'));
    }
};
