<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;

final class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RolePermissionSeeder::class,
            UserSeeder::class,
            DkpMasterSeeder::class,
            BstCourseMaterialSeeder::class,
            TrainingScheduleSeeder::class,
            LandingPageSettingSeeder::class,
        ]);
    }
}
