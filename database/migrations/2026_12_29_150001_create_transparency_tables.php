<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('finance_years', function (Blueprint $table) {
            $table->id();
            $table->foreignId('village_id')->constrained('villages')->cascadeOnDelete();
            $table->unsignedSmallInteger('year');
            $table->string('title')->nullable();
            $table->string('data_source', 120)->default('Input manual pemerintah desa');
            $table->boolean('is_published')->default(true);
            $table->boolean('is_verified')->default(false);
            $table->timestamps();

            $table->unique(['village_id', 'year']);
        });

        Schema::create('finance_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('village_id')->constrained('villages')->cascadeOnDelete();
            $table->foreignId('finance_year_id')->constrained('finance_years')->cascadeOnDelete();
            $table->string('type', 24);
            $table->string('category', 120);
            $table->string('name');
            $table->decimal('budget_amount', 16, 2)->default(0);
            $table->decimal('realization_amount', 16, 2)->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['village_id', 'finance_year_id', 'type']);
        });

        Schema::create('finance_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('village_id')->constrained('villages')->cascadeOnDelete();
            $table->foreignId('finance_year_id')->constrained('finance_years')->cascadeOnDelete();
            $table->string('title');
            $table->string('document_type', 40)->default('apbdes');
            $table->string('file_path');
            $table->string('original_name');
            $table->boolean('is_published')->default(true);
            $table->timestamps();

            $table->index(['village_id', 'finance_year_id']);
        });

        Schema::create('public_information', function (Blueprint $table) {
            $table->id();
            $table->foreignId('village_id')->constrained('villages')->cascadeOnDelete();
            $table->string('title');
            $table->string('classification', 24)->default('berkala');
            $table->string('summary', 500)->nullable();
            $table->string('responsible_unit', 120)->nullable();
            $table->string('exclusion_basis', 255)->nullable();
            $table->string('exclusion_period', 120)->nullable();
            $table->string('file_path')->nullable();
            $table->unsignedSmallInteger('year')->nullable();
            $table->boolean('is_published')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['village_id', 'classification', 'is_published']);
        });

        Schema::create('information_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('village_id')->constrained('villages')->cascadeOnDelete();
            $table->string('ticket_number', 40);
            $table->string('requester_name');
            $table->string('requester_email')->nullable();
            $table->string('requester_phone', 32)->nullable();
            $table->text('information_needed');
            $table->text('purpose');
            $table->string('status', 24)->default('submitted');
            $table->text('response_text')->nullable();
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('responded_at')->nullable();
            $table->timestamps();

            $table->unique(['village_id', 'ticket_number']);
            $table->index(['village_id', 'status']);
        });

        Schema::create('legal_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('village_id')->constrained('villages')->cascadeOnDelete();
            $table->string('type', 32)->default('perdes');
            $table->string('number', 80);
            $table->unsignedSmallInteger('year');
            $table->string('title');
            $table->text('summary')->nullable();
            $table->string('status', 24)->default('berlaku');
            $table->string('file_path')->nullable();
            $table->date('enacted_date')->nullable();
            $table->boolean('is_published')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['village_id', 'type', 'year', 'is_published']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('legal_documents');
        Schema::dropIfExists('information_requests');
        Schema::dropIfExists('public_information');
        Schema::dropIfExists('finance_documents');
        Schema::dropIfExists('finance_items');
        Schema::dropIfExists('finance_years');
    }
};
