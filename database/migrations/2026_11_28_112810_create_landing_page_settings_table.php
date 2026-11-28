<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class() extends Migration
{
    public function up(): void
    {
        Schema::create('landing_page_settings', function (Blueprint $table): void {
            $table->id();
            $table->string('site_title');
            $table->boolean('announcement_enabled')->default(true);
            $table->string('announcement_badge')->nullable();
            $table->text('announcement_text')->nullable();
            $table->string('announcement_cta_label')->nullable();
            $table->string('announcement_cta_url')->nullable();
            $table->string('hero_badge_text');
            $table->string('hero_title_prefix');
            $table->string('hero_title_highlight');
            $table->string('hero_title_suffix');
            $table->text('hero_description');
            $table->string('hero_cta_primary_label');
            $table->string('hero_cta_secondary_label');
            $table->string('hero_background_image')->nullable();
            $table->string('hero_card_header');
            $table->string('hero_card_image')->nullable();
            $table->string('hero_card_badge');
            $table->string('hero_card_title');
            $table->string('hero_card_subtitle');
            $table->string('hero_server_title');
            $table->string('hero_server_subtitle');
            $table->string('portals_eyebrow');
            $table->string('portals_title');
            $table->text('portals_subtitle');
            $table->string('catalog_eyebrow');
            $table->string('catalog_title');
            $table->text('catalog_subtitle');
            $table->string('schedule_eyebrow');
            $table->string('schedule_title');
            $table->text('schedule_subtitle');
            $table->string('steps_eyebrow');
            $table->string('steps_title');
            $table->text('steps_subtitle');
            $table->json('certification_steps')->nullable();
            $table->text('footer_description');
            $table->string('footer_compliance_note');
            $table->text('campus_address');
            $table->string('campus_phone');
            $table->string('campus_email');
            $table->string('whatsapp_url');
            $table->string('whatsapp_label');
            $table->string('footer_copyright');
            $table->string('footer_legal_note');
            $table->timestamps();
        });
    }
};
