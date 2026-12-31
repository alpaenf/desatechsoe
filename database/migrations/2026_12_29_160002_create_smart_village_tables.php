<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('umkms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('village_id')->constrained('villages')->cascadeOnDelete();
            $table->string('name', 180);
            $table->string('slug', 180);
            $table->string('owner_name', 150)->nullable();
            $table->string('category', 80);
            $table->text('description')->nullable();
            $table->string('featured_products', 255)->nullable();
            $table->string('address')->nullable();
            $table->string('whatsapp', 32)->nullable();
            $table->string('operating_hours', 120)->nullable();
            $table->string('photo_path')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->boolean('is_verified')->default(false);
            $table->boolean('is_published')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['village_id', 'slug']);
            $table->index(['village_id', 'category', 'is_published']);
        });

        Schema::create('bumdes_units', function (Blueprint $table) {
            $table->id();
            $table->foreignId('village_id')->constrained('villages')->cascadeOnDelete();
            $table->string('name', 180);
            $table->string('sector', 100);
            $table->string('manager_name', 150)->nullable();
            $table->text('description')->nullable();
            $table->text('products_services')->nullable();
            $table->string('contact_phone', 32)->nullable();
            $table->text('report_summary')->nullable();
            $table->string('photo_path')->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('is_published')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['village_id', 'is_active', 'is_published']);
        });

        Schema::create('tourism_destinations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('village_id')->constrained('villages')->cascadeOnDelete();
            $table->string('name', 180);
            $table->string('slug', 180);
            $table->string('category', 80);
            $table->text('description')->nullable();
            $table->string('location')->nullable();
            $table->string('operating_hours', 120)->nullable();
            $table->string('ticket_price', 100)->nullable();
            $table->text('facilities')->nullable();
            $table->string('contact_info', 120)->nullable();
            $table->string('manager_name', 150)->nullable();
            $table->string('photo_path')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->boolean('is_published')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['village_id', 'slug']);
            $table->index(['village_id', 'category', 'is_published']);
        });

        Schema::create('commodities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('village_id')->constrained('villages')->cascadeOnDelete();
            $table->string('name', 150);
            $table->string('category', 80)->default('pertanian');
            $table->string('unit', 40)->default('kg');
            $table->decimal('price', 14, 2)->default(0);
            $table->string('source', 120)->nullable();
            $table->date('recorded_at');
            $table->string('notes', 255)->nullable();
            $table->boolean('is_published')->default(true);
            $table->timestamps();

            $table->index(['village_id', 'category', 'recorded_at']);
        });

        Schema::create('job_vacancies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('village_id')->constrained('villages')->cascadeOnDelete();
            $table->string('kind', 24)->default('lowongan');
            $table->string('title', 200);
            $table->string('organizer', 180);
            $table->string('location', 180)->nullable();
            $table->text('requirements')->nullable();
            $table->string('contact_info', 180)->nullable();
            $table->unsignedInteger('quota')->nullable();
            $table->date('deadline')->nullable();
            $table->string('status', 24)->default('open');
            $table->boolean('is_published')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['village_id', 'kind', 'status']);
        });

        Schema::create('social_programs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('village_id')->constrained('villages')->cascadeOnDelete();
            $table->string('kind', 24)->default('bantuan');
            $table->string('title', 200);
            $table->string('source', 180)->nullable();
            $table->string('period', 100)->nullable();
            $table->text('target_criteria')->nullable();
            $table->string('location', 180)->nullable();
            $table->decimal('assistance_value', 16, 2)->nullable();
            $table->string('status', 24)->default('ongoing');
            $table->string('document_path')->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_published')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['village_id', 'kind', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('social_programs');
        Schema::dropIfExists('job_vacancies');
        Schema::dropIfExists('commodities');
        Schema::dropIfExists('tourism_destinations');
        Schema::dropIfExists('bumdes_units');
        Schema::dropIfExists('umkms');
    }
};
