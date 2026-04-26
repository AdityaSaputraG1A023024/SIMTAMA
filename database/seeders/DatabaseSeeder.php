<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            KBKSeeder::class,
            PeriodeSeeder::class,
            UserSeeder::class,
            InformasiSeeder::class,
            PengumumanSeeder::class,
            TopikSkripsiSeeder::class,
            // DemoAkademikSeeder::class,
        ]);
    }
}
