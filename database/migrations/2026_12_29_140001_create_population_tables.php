<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('family_cards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('village_id')->constrained('villages')->cascadeOnDelete();
            $table->string('kk_number', 16);
            $table->string('head_name');
            $table->text('address')->nullable();
            $table->foreignId('dusun_id')->nullable()->constrained('dusuns')->nullOnDelete();
            $table->foreignId('rw_id')->nullable()->constrained('rws')->nullOnDelete();
            $table->foreignId('rt_id')->nullable()->constrained('rts')->nullOnDelete();
            $table->date('issued_date')->nullable();
            $table->string('status', 24)->default('aktif');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['village_id', 'kk_number']);
            $table->index(['village_id', 'status']);
        });

        Schema::create('residents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('village_id')->constrained('villages')->cascadeOnDelete();
            $table->foreignId('family_card_id')->nullable()->constrained('family_cards')->nullOnDelete();
            $table->string('nik', 16);
            $table->string('kk_number', 16)->nullable();
            $table->string('name');
            $table->string('birth_place', 120);
            $table->date('birth_date');
            $table->enum('gender', ['L', 'P']);
            $table->string('religion', 40)->nullable();
            $table->string('marital_status', 40)->nullable();
            $table->string('education', 80)->nullable();
            $table->string('occupation', 120)->nullable();
            $table->string('nationality', 16)->default('WNI');
            $table->string('family_role', 60)->nullable();
            $table->text('address')->nullable();
            $table->foreignId('dusun_id')->nullable()->constrained('dusuns')->nullOnDelete();
            $table->foreignId('rw_id')->nullable()->constrained('rws')->nullOnDelete();
            $table->foreignId('rt_id')->nullable()->constrained('rts')->nullOnDelete();
            $table->string('phone', 32)->nullable();
            $table->string('status', 24)->default('aktif');
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['village_id', 'nik']);
            $table->index(['village_id', 'status', 'gender']);
            $table->index(['village_id', 'dusun_id']);
            $table->index('kk_number');
        });

        Schema::create('resident_mutations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('village_id')->constrained('villages')->cascadeOnDelete();
            $table->foreignId('resident_id')->nullable()->constrained('residents')->nullOnDelete();
            $table->string('registration_number', 40);
            $table->string('mutation_type', 32);
            $table->date('event_date');
            $table->string('resident_name_snapshot');
            $table->string('resident_nik_snapshot', 16)->nullable();
            $table->text('notes')->nullable();
            $table->string('document_path')->nullable();
            $table->string('verification_status', 24)->default('tercatat');
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();

            $table->unique(['village_id', 'registration_number']);
            $table->index(['village_id', 'mutation_type', 'event_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('resident_mutations');
        Schema::dropIfExists('residents');
        Schema::dropIfExists('family_cards');
    }
};
