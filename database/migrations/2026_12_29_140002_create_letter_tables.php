<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('letter_types', function (Blueprint $table) {
            $table->id();
            $table->foreignId('village_id')->constrained('villages')->cascadeOnDelete();
            $table->string('name');
            $table->string('slug');
            $table->string('category', 32)->default('keterangan');
            $table->string('code', 24)->default('470');
            $table->string('number_format', 120)->default('{code}/{seq}/{month_roman}/{year}');
            $table->text('description')->nullable();
            $table->text('requirements')->nullable();
            $table->longText('template_body');
            $table->unsignedInteger('estimated_days')->default(2);
            $table->boolean('requires_kades_approval')->default(true);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['village_id', 'slug']);
            $table->index(['village_id', 'category', 'is_active']);
        });

        Schema::create('letter_number_sequences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('village_id')->constrained('villages')->cascadeOnDelete();
            $table->foreignId('letter_type_id')->constrained('letter_types')->cascadeOnDelete();
            $table->unsignedSmallInteger('year');
            $table->unsignedInteger('last_number')->default(0);
            $table->timestamps();

            $table->unique(['village_id', 'letter_type_id', 'year']);
        });

        Schema::create('letter_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('village_id')->constrained('villages')->cascadeOnDelete();
            $table->foreignId('letter_type_id')->constrained('letter_types')->cascadeOnDelete();
            $table->foreignId('resident_id')->nullable()->constrained('residents')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('ticket_number', 40);
            $table->string('letter_number', 80)->nullable();
            $table->string('applicant_name');
            $table->string('applicant_nik', 16);
            $table->string('applicant_phone', 32)->nullable();
            $table->string('applicant_birth_place', 120)->nullable();
            $table->date('applicant_birth_date')->nullable();
            $table->string('applicant_gender', 1)->nullable();
            $table->string('applicant_occupation', 120)->nullable();
            $table->text('applicant_address')->nullable();
            $table->string('purpose', 255);
            $table->text('additional_notes')->nullable();
            $table->string('status', 24)->default('submitted');
            $table->text('staff_notes')->nullable();
            $table->string('verification_code', 64)->nullable()->unique();
            $table->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['village_id', 'ticket_number']);
            $table->unique(['village_id', 'letter_number']);
            $table->index(['village_id', 'status', 'created_at']);
            $table->index('applicant_nik');
        });

        Schema::create('letter_request_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('village_id')->constrained('villages')->cascadeOnDelete();
            $table->foreignId('letter_request_id')->constrained('letter_requests')->cascadeOnDelete();
            $table->string('original_name');
            $table->string('file_path');
            $table->string('mime_type', 120)->nullable();
            $table->unsignedInteger('file_size')->default(0);
            $table->timestamps();

            $table->index(['village_id', 'letter_request_id']);
        });

        Schema::create('letter_request_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('village_id')->constrained('villages')->cascadeOnDelete();
            $table->foreignId('letter_request_id')->constrained('letter_requests')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 24);
            $table->text('note')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['letter_request_id', 'created_at']);
        });

        Schema::create('letter_archives', function (Blueprint $table) {
            $table->id();
            $table->foreignId('village_id')->constrained('villages')->cascadeOnDelete();
            $table->foreignId('letter_request_id')->nullable()->constrained('letter_requests')->nullOnDelete();
            $table->foreignId('letter_type_id')->nullable()->constrained('letter_types')->nullOnDelete();
            $table->string('letter_number', 80);
            $table->string('recipient_name');
            $table->string('subject');
            $table->longText('rendered_content');
            $table->date('issued_date');
            $table->string('signed_by_name')->nullable();
            $table->string('verification_code', 64)->nullable();
            $table->timestamps();

            $table->unique(['village_id', 'letter_number']);
            $table->index(['village_id', 'issued_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('letter_archives');
        Schema::dropIfExists('letter_request_logs');
        Schema::dropIfExists('letter_request_documents');
        Schema::dropIfExists('letter_requests');
        Schema::dropIfExists('letter_number_sequences');
        Schema::dropIfExists('letter_types');
    }
};
