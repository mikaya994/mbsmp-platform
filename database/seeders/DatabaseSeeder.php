<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run()
    {
        $this->call([
            PermissionSeeder::class,
            PlatformSeeder::class,
            BusinessASeeder::class,
            BusinessBSeeder::class,
            BusinessCSeeder::class,
        ]);

        // Production deployments start clean: sample accounts/transactions are removed,
        // the service catalogue is kept and the real Super Admin account is created.
        if (app()->environment('production')) {
            $this->call(ProductionSeeder::class);
        }

        if ($this->command && ! app()->environment('production')) {
            $this->command->info('');
            $this->command->info('=== Development credentials (MBSMP) ===');
            $this->command->info('Super Admin           : superadmin@mbsmp.test / superadmin / SuperAdmin@123');
            $this->command->info('Business A (ACC)      : admin@applicationconnect.test / accadmin / Admin@12345');
            $this->command->info('Business A staff      : staff@applicationconnect.test / accstaff / Staff@12345');
            $this->command->info('Business A senior     : senior@applicationconnect.test / accsenior / Senior@12345');
            $this->command->info('Business B (AutoCare) : admin@autocare.test / autocareadmin / Admin@12345');
            $this->command->info('Business B staff      : staff@autocare.test / autocarestaff / Staff@12345');
            $this->command->info('Business C (expired)  : admin@lakeside.test / lakesideadmin / Admin@12345');
            $this->command->info('Public sites          : /applicationconnect-center, /autocare-garage-car-hire, /lakeside-events-catering');
            $this->command->info('');
            $this->command->info('=== Public demo accounts (DEMO_MODE=true) ===');
            $this->command->info('Demo Super Admin      : demo.super@mbsmp.test / demosuper / Demo@2026');
            $this->command->info('Demo Business Admin   : admin@applicationconnect.test / accadmin / Admin@12345 (2nd business: autocareadmin / Admin@12345)');
            $this->command->info('Demo Staff            : staff@applicationconnect.test / accstaff / Staff@12345');
            $this->command->info('Demo page / inbox     : /demo, /demo/inbox');
            $this->command->info('');
        }
    }
}
