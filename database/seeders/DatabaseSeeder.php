<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // আমরা আগে যে TenantAndUserSeeder তৈরি করেছি, সেটিকে এখান থেকে কল করা হচ্ছে
        $this->call([
            TenantAndUserSeeder::class,
        ]);
    }
}
