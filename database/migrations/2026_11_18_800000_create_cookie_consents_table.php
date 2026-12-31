<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Nachweis der Einwilligungen (Art. 7 Abs. 1 DSGVO), ohne vollständige IP.
        Schema::create('cookie_consents', function (Blueprint $table): void {
            $table->id();
            $table->uuid('consent_id')->index();
            $table->json('choices');
            $table->unsignedInteger('version');
            $table->string('ip_anonymized', 64)->nullable();
            $table->string('user_agent')->nullable();
            $table->string('url')->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cookie_consents');
    }
};
