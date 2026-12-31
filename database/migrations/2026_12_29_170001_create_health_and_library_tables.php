<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('posyandu_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('village_id')->constrained('villages')->cascadeOnDelete();
            $table->string('title', 180);
            $table->string('location', 180)->nullable();
            $table->date('activity_date');
            $table->string('activity_time', 60)->nullable();
            $table->string('target_group', 120)->nullable();
            $table->text('description')->nullable();
            $table->unsignedInteger('attendance_count')->nullable();
            $table->boolean('is_published')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['village_id', 'activity_date', 'is_published']);
        });

        Schema::create('posyandu_cadres', function (Blueprint $table) {
            $table->id();
            $table->foreignId('village_id')->constrained('villages')->cascadeOnDelete();
            $table->string('name', 150);
            $table->string('role_title', 120)->default('Kader Posyandu');
            $table->string('unit_name', 150)->nullable();
            $table->string('phone', 32)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['village_id', 'is_active']);
        });

        Schema::create('health_measurements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('village_id')->constrained('villages')->cascadeOnDelete();
            $table->foreignId('posyandu_activity_id')->nullable()->constrained('posyandu_activities')->nullOnDelete();
            $table->string('subject_code', 64);
            $table->string('subject_name', 150);
            $table->unsignedSmallInteger('age_months')->nullable();
            $table->string('gender', 1)->nullable();
            $table->decimal('weight_kg', 5, 2)->nullable();
            $table->decimal('height_cm', 5, 2)->nullable();
            $table->string('nutrition_status', 60)->nullable();
            $table->date('measured_at');
            $table->text('notes')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['village_id', 'measured_at']);
        });

        Schema::create('library_books', function (Blueprint $table) {
            $table->id();
            $table->foreignId('village_id')->constrained('villages')->cascadeOnDelete();
            $table->string('title', 220);
            $table->string('author', 180)->nullable();
            $table->string('category', 100)->default('Umum');
            $table->string('publisher', 150)->nullable();
            $table->unsignedSmallInteger('published_year')->nullable();
            $table->string('shelf_location', 80)->nullable();
            $table->unsignedInteger('stock_total')->default(1);
            $table->unsignedInteger('stock_available')->default(1);
            $table->text('description')->nullable();
            $table->string('ebook_path')->nullable();
            $table->boolean('is_published')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['village_id', 'category', 'is_published']);
        });

        Schema::create('library_loans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('village_id')->constrained('villages')->cascadeOnDelete();
            $table->foreignId('library_book_id')->constrained('library_books')->cascadeOnDelete();
            $table->string('borrower_name', 150);
            $table->string('borrower_phone', 32)->nullable();
            $table->date('borrowed_at');
            $table->date('due_date')->nullable();
            $table->date('returned_at')->nullable();
            $table->string('status', 24)->default('borrowed');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['village_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('library_loans');
        Schema::dropIfExists('library_books');
        Schema::dropIfExists('health_measurements');
        Schema::dropIfExists('posyandu_cadres');
        Schema::dropIfExists('posyandu_activities');
    }
};
