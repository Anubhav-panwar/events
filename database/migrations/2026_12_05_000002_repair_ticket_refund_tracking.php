<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('tickets', 'refunded_at')) {
            return;
        }

        // Without per-ticket markers, legacy partial refunds cannot safely be
        // assigned to individual tickets from the monetary total alone.
        if (Schema::hasTable('orders') && DB::table('orders')->where('status', 'partially_refunded')->exists()) {
            throw new RuntimeException('Reconcile partially refunded orders before adding tickets.refunded_at: individual refunded tickets cannot be identified safely.');
        }

        Schema::table('tickets', function (Blueprint $table): void {
            $table->timestamp('refunded_at')->nullable()->index();
        });
    }

    public function down(): void
    {
        // This may be a pre-existing column or contain refund data after migration.
    }
};
