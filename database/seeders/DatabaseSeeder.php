<?php

namespace Database\Seeders;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            BatchSeeder::class,
            AchievementCategorySeeder::class,
            MentorshipCategorySeeder::class,
        ]);

        // Development-only test Super Admin account. Not created in environments
        // where APP_ENV is production. firstOrCreate keeps this safe to
        // re-run (php artisan db:seed) without a duplicate-email error.
        if (! app()->environment('production')) {
            $superAdmin = User::firstOrCreate(
                ['email' => 'adminexample.test@gmail.com'],
                ['name' => 'Super Admin', 'password' => bcrypt('adminpassword')]
            );

            $superAdminRole = \App\Models\Role::where('slug', 'super-admin')->first();
            $adminRole = \App\Models\Role::where('slug', 'admin')->first();

            if ($superAdminRole && ! $superAdmin->hasRole('super-admin')) {
                $superAdmin->roles()->syncWithoutDetaching([$superAdminRole->id]);
            }
            if ($adminRole && ! $superAdmin->hasRole('admin')) {
                $superAdmin->roles()->syncWithoutDetaching([$adminRole->id]);
            }

            $batch = \App\Models\Batch::first();
            if ($batch) {
                \App\Models\Alumni::firstOrCreate(
                    ['student_id' => '160101'],
                    [
                        'full_name' => 'Nabil Hasan Evan',
                        'email' => 'evan@example.test',
                        'batch_id' => $batch->id,
                        'session' => '2016-2017',
                        'graduation_year' => 2020,
                        'status' => \App\Models\Alumni::STATUS_ACTIVE,
                    ]
                );

                \App\Models\Alumni::firstOrCreate(
                    ['student_id' => '160102'],
                    [
                        'full_name' => 'Tasin Ahmed',
                        'email' => 'tasin@example.test',
                        'batch_id' => $batch->id,
                        'session' => '2016-2017',
                        'graduation_year' => 2020,
                        'status' => \App\Models\Alumni::STATUS_ACTIVE,
                    ]
                );
            }
        }
    }
}
