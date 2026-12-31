<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('villages', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name');
            $table->string('code', 32)->nullable()->unique();
            $table->string('district');
            $table->string('regency');
            $table->string('province')->default('Jawa Tengah');
            $table->text('address')->nullable();
            $table->string('postal_code', 10)->nullable();
            $table->string('phone', 32)->nullable();
            $table->string('whatsapp_number', 32)->nullable();
            $table->string('email')->nullable();
            $table->string('logo_path')->nullable();
            $table->string('banner_path')->nullable();
            $table->decimal('office_lat', 10, 7)->nullable();
            $table->decimal('office_lng', 10, 7)->nullable();
            $table->string('tagline')->nullable();
            $table->string('primary_color', 20)->default('#2563EB');
            $table->string('service_hours')->nullable();
            $table->string('website_title')->nullable();
            $table->text('meta_description')->nullable();
            $table->string('instagram_url')->nullable();
            $table->string('facebook_url')->nullable();
            $table->string('youtube_url')->nullable();

            $table->string('welcome_title')->nullable();
            $table->text('welcome_message')->nullable();
            $table->string('village_head_name')->nullable();
            $table->string('village_head_photo_path')->nullable();

            $table->longText('history')->nullable();
            $table->longText('origin_story')->nullable();
            $table->text('vision')->nullable();
            $table->longText('mission')->nullable();
            $table->longText('geographic_info')->nullable();
            $table->longText('demographic_summary')->nullable();
            $table->decimal('area_size_ha', 10, 2)->nullable();
            $table->string('north_boundary')->nullable();
            $table->string('south_boundary')->nullable();
            $table->string('east_boundary')->nullable();
            $table->string('west_boundary')->nullable();
            $table->longText('social_condition')->nullable();
            $table->longText('economic_condition')->nullable();
            $table->longText('education_condition')->nullable();
            $table->longText('natural_resources')->nullable();
            $table->longText('human_resources')->nullable();

            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('village_domains', function (Blueprint $table) {
            $table->id();
            $table->foreignId('village_id')->constrained('villages')->cascadeOnDelete();
            $table->string('domain')->unique();
            $table->boolean('is_primary')->default(false);
            $table->boolean('is_custom')->default(false);
            $table->boolean('is_verified')->default(true);
            $table->timestamps();

            $table->index(['village_id', 'is_primary']);
        });

        Schema::create('village_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('village_id')->constrained('villages')->cascadeOnDelete();
            $table->string('group', 64)->default('general');
            $table->string('key', 120);
            $table->text('value')->nullable();
            $table->string('type', 32)->default('string');
            $table->timestamps();

            $table->unique(['village_id', 'key']);
            $table->index(['village_id', 'group']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('village_settings');
        Schema::dropIfExists('village_domains');
        Schema::dropIfExists('villages');
    }
};
