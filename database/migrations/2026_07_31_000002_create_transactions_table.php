<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->string('kind');
            $table->string('description');
            $table->unsignedBigInteger('amount');
            $table->string('paid_by')->nullable();
            $table->string('funding_source')->nullable();
            $table->foreignId('contract_id')->nullable()->constrained()->nullOnDelete();
            $table->dateTime('occurred_at');
            $table->text('notes')->nullable();
            $table->string('created_via')->default('manual');
            $table->text('source_text')->nullable();
            $table->unsignedTinyInteger('ai_confidence')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('occurred_at');
            $table->index('kind');
            $table->index('paid_by');
            $table->index('funding_source');
            $table->index('contract_id');
            $table->index('deleted_at');
        });

        if (DB::getDriverName() !== 'sqlite') {
            DB::statement("alter table transactions add constraint transactions_kind_check check (kind in ('receipt', 'expense', 'reimbursement'))");
            DB::statement("alter table transactions add constraint transactions_paid_by_check check (paid_by is null or paid_by in ('user', 'father'))");
            DB::statement("alter table transactions add constraint transactions_funding_source_check check (funding_source is null or funding_source in ('project', 'personal'))");
            DB::statement("alter table transactions add constraint transactions_created_via_check check (created_via in ('manual', 'ai'))");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
