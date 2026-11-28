<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class() extends Migration
{
    public function up(): void
    {
        Schema::table('landing_page_settings', function (Blueprint $table): void {
            $table->string('announcement_badge')->nullable()->change();
            $table->text('announcement_text')->nullable()->change();
            $table->string('announcement_cta_label')->nullable()->change();
            $table->string('announcement_cta_url')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('landing_page_settings', function (Blueprint $table): void {
            $table->string('announcement_badge')->nullable(false)->change();
            $table->text('announcement_text')->nullable(false)->change();
            $table->string('announcement_cta_label')->nullable(false)->change();
            $table->string('announcement_cta_url')->nullable(false)->change();
        });
    }
};
