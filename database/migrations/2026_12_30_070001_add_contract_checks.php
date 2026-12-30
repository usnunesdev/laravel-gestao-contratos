<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE contracts ADD CONSTRAINT contracts_amount_positive CHECK (amount_cents > 0)');
        DB::statement('ALTER TABLE contracts ADD CONSTRAINT contracts_date_order CHECK (starts_on <= ends_on)');
        DB::statement('ALTER TABLE measurements ADD CONSTRAINT measurements_amount_positive CHECK (amount_cents > 0)');
        DB::statement("ALTER TABLE measurements ADD CONSTRAINT measurements_status_valid CHECK (status IN ('draft', 'pending', 'approved', 'rejected'))");
        DB::statement("ALTER TABLE measurements ADD CONSTRAINT measurements_decision_consistent CHECK ((status IN ('approved', 'rejected')) = (decided_by IS NOT NULL AND decided_at IS NOT NULL))");
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE measurements DROP CONSTRAINT measurements_decision_consistent');
        DB::statement('ALTER TABLE measurements DROP CONSTRAINT measurements_status_valid');
        DB::statement('ALTER TABLE measurements DROP CONSTRAINT measurements_amount_positive');
        DB::statement('ALTER TABLE contracts DROP CONSTRAINT contracts_date_order');
        DB::statement('ALTER TABLE contracts DROP CONSTRAINT contracts_amount_positive');
    }
};
