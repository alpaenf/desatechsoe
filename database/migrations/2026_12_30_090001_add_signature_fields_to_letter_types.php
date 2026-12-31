<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('letter_types', function (Blueprint $table) {
            $table->string('signer_title', 150)->nullable()->after('template_body');
            $table->string('signer_name', 150)->nullable()->after('signer_title');
            $table->string('signature_image_path')->nullable()->after('signer_name');
            $table->boolean('is_html')->default(false)->after('signature_image_path');
        });
    }

    public function down(): void
    {
        Schema::table('letter_types', function (Blueprint $table) {
            $table->dropColumn(['signer_title', 'signer_name', 'signature_image_path', 'is_html']);
        });
    }
};
