<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('identity_number', 50)->nullable()->unique()->after('email');
            $table->string('phone', 30)->nullable()->after('identity_number');
            $table->string('rank_or_unit', 120)->nullable()->after('phone');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn(['identity_number', 'phone', 'rank_or_unit']);
        });
    }
};
