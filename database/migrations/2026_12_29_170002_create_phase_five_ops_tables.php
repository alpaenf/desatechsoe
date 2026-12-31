<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tourism_reservations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('village_id')->constrained('villages')->cascadeOnDelete();
            $table->foreignId('tourism_destination_id')->constrained('tourism_destinations')->cascadeOnDelete();
            $table->string('reservation_code', 40);
            $table->string('visitor_name', 150);
            $table->string('visitor_phone', 32);
            $table->date('visit_date');
            $table->unsignedInteger('visitor_count')->default(1);
            $table->text('notes')->nullable();
            $table->string('status', 24)->default('pending');
            $table->text('admin_notes')->nullable();
            $table->timestamps();

            $table->unique(['village_id', 'reservation_code']);
            $table->index(['village_id', 'status', 'visit_date']);
        });

        Schema::create('notification_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('village_id')->constrained('villages')->cascadeOnDelete();
            $table->string('event_key', 80);
            $table->string('name', 150);
            $table->string('channel', 24)->default('whatsapp');
            $table->string('subject', 180)->nullable();
            $table->text('body');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['village_id', 'event_key', 'channel']);
        });

        Schema::create('app_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('village_id')->constrained('villages')->cascadeOnDelete();
            $table->string('category', 40)->default('sistem');
            $table->string('title', 180);
            $table->text('message');
            $table->string('link_url', 255)->nullable();
            $table->boolean('is_read')->default(false);
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->index(['village_id', 'is_read', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('app_notifications');
        Schema::dropIfExists('notification_templates');
        Schema::dropIfExists('tourism_reservations');
    }
};
