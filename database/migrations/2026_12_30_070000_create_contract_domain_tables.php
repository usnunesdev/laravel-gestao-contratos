<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agencies', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('suppliers', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name');
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->foreignId('agency_id')->nullable()->constrained()->restrictOnDelete();
        });

        Schema::create('contracts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('agency_id')->constrained()->restrictOnDelete();
            $table->foreignId('supplier_id')->constrained()->restrictOnDelete();
            $table->string('number', 40);
            $table->unsignedSmallInteger('year');
            $table->text('object');
            $table->date('starts_on');
            $table->date('ends_on');
            $table->bigInteger('amount_cents');
            $table->timestamps();
            $table->unique(['agency_id', 'year', 'number']);
            $table->index(['agency_id', 'ends_on']);
            $table->index(['agency_id', 'supplier_id']);
        });

        Schema::create('measurements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('contract_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('number');
            $table->date('service_date');
            $table->string('description');
            $table->bigInteger('amount_cents');
            $table->foreignId('author_id')->constrained('users')->restrictOnDelete();
            $table->string('status', 20)->default('draft');
            $table->foreignId('decided_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestampTz('decided_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->timestamps();
            $table->unique(['contract_id', 'number']);
            $table->index(['contract_id', 'status']);
        });

        Schema::create('documents', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('contract_id')->constrained()->restrictOnDelete();
            $table->foreignId('measurement_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->string('disk', 30)->default('private');
            $table->string('path', 255)->unique();
            $table->string('original_name', 180);
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('size_bytes');
            $table->timestamps();
            $table->index(['contract_id', 'created_at']);
        });

        Schema::create('audit_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('agency_id')->constrained()->restrictOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('event', 80);
            $table->string('subject_type', 120);
            $table->unsignedBigInteger('subject_id');
            $table->jsonb('changes')->nullable();
            $table->timestampTz('occurred_at');
            $table->index(['subject_type', 'subject_id', 'occurred_at']);
            $table->index(['agency_id', 'occurred_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_events');
        Schema::dropIfExists('documents');
        Schema::dropIfExists('measurements');
        Schema::dropIfExists('contracts');
        Schema::table('users', fn (Blueprint $table) => $table->dropConstrainedForeignId('agency_id'));
        Schema::dropIfExists('suppliers');
        Schema::dropIfExists('agencies');
    }
};
