<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\LandingPageSetting;
use Illuminate\Database\Seeder;

final class LandingPageSettingSeeder extends Seeder
{
    public function run(): void
    {
        LandingPageSetting::firstOrCreateDefault();
    }
}
