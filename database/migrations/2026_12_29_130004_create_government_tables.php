<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dusuns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('village_id')->constrained('villages')->cascadeOnDelete();
            $table->string('name');
            $table->string('code', 32)->nullable();
            $table->string('head_name')->nullable();
            $table->text('description')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['village_id', 'sort_order']);
        });

        Schema::create('rws', function (Blueprint $table) {
            $table->id();
            $table->foreignId('village_id')->constrained('villages')->cascadeOnDelete();
            $table->foreignId('dusun_id')->constrained('dusuns')->cascadeOnDelete();
            $table->string('number', 16);
            $table->string('head_name')->nullable();
            $table->timestamps();

            $table->unique(['village_id', 'dusun_id', 'number']);
            $table->index('village_id');
        });

        Schema::create('rts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('village_id')->constrained('villages')->cascadeOnDelete();
            $table->foreignId('rw_id')->constrained('rws')->cascadeOnDelete();
            $table->string('number', 16);
            $table->string('head_name')->nullable();
            $table->timestamps();

            $table->unique(['village_id', 'rw_id', 'number']);
            $table->index('village_id');
        });

        Schema::create('officials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('village_id')->constrained('villages')->cascadeOnDelete();
            $table->string('name');
            $table->string('position');
            $table->string('position_group', 40)->default('staff');
            $table->string('nip', 64)->nullable();
            $table->string('term_period', 64)->nullable();
            $table->date('term_start')->nullable();
            $table->date('term_end')->nullable();
            $table->text('duties')->nullable();
            $table->text('career_history')->nullable();
            $table->string('phone_public', 32)->nullable();
            $table->string('photo_path')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['village_id', 'position_group', 'is_active']);
        });

        Schema::create('institutions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('village_id')->constrained('villages')->cascadeOnDelete();
            $table->string('name');
            $table->string('acronym', 32)->nullable();
            $table->string('type', 40)->default('lainnya');
            $table->string('head_name')->nullable();
            $table->unsignedInteger('member_count')->nullable();
            $table->text('description')->nullable();
            $table->longText('work_program')->nullable();
            $table->string('contact_info')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['village_id', 'type', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('institutions');
        Schema::dropIfExists('officials');
        Schema::dropIfExists('rts');
        Schema::dropIfExists('rws');
        Schema::dropIfExists('dusuns');
    }
};
