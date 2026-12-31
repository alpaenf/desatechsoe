<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('development_projects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('village_id')->constrained('villages')->cascadeOnDelete();
            $table->foreignId('dusun_id')->nullable()->constrained('dusuns')->nullOnDelete();
            $table->string('plan_type', 24)->default('fisik');
            $table->string('title');
            $table->string('sector', 100);
            $table->unsignedSmallInteger('fiscal_year');
            $table->string('location')->nullable();
            $table->string('person_in_charge', 150)->nullable();
            $table->decimal('budget_amount', 16, 2)->default(0);
            $table->string('funding_source', 120)->nullable();
            $table->string('target_output', 255)->nullable();
            $table->string('realization_output', 255)->nullable();
            $table->unsignedTinyInteger('progress_percent')->default(0);
            $table->string('status', 24)->default('planned');
            $table->string('photo_before')->nullable();
            $table->string('photo_process')->nullable();
            $table->string('photo_after')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->boolean('is_published')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['village_id', 'fiscal_year', 'status']);
        });

        Schema::create('map_layers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('village_id')->constrained('villages')->cascadeOnDelete();
            $table->string('name', 120);
            $table->string('slug', 120);
            $table->string('color', 20)->default('#2563EB');
            $table->boolean('is_public')->default(true);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['village_id', 'slug']);
        });

        Schema::create('map_features', function (Blueprint $table) {
            $table->id();
            $table->foreignId('village_id')->constrained('villages')->cascadeOnDelete();
            $table->foreignId('map_layer_id')->nullable()->constrained('map_layers')->nullOnDelete();
            $table->string('name', 180);
            $table->string('category', 80)->default('fasilitas_umum');
            $table->text('description')->nullable();
            $table->string('geometry_type', 24)->default('Point');
            $table->json('geojson')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('address')->nullable();
            $table->boolean('is_public')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['village_id', 'category', 'is_public']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('map_features');
        Schema::dropIfExists('map_layers');
        Schema::dropIfExists('development_projects');
    }
};
