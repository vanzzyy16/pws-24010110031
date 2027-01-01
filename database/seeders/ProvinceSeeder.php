<?php

namespace Database\Seeders;

use App\Models\Province;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ProvinceSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        Province::create(['code' => 'NTB', 'name' => 'Nusa Tenggara Barat']);
        Province::create(['code' => 'NTT', 'name' => 'Nusa Tenggara Timur']);

        // provinsi sesuai NIM 24010110031: nomor 32, kode wilayah Kemendagri 82
        Province::create(['code' => 'MALUT', 'name' => 'Maluku Utara']);
    }
}
