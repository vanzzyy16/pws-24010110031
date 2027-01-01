<?php

namespace Database\Seeders;

use App\Models\City;
use App\Models\Province;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class CitySeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        // provinsi sesuai NIM 24010110031: Maluku Utara (kode wilayah 82)
        $province = Province::where('code', 'MALUT')->firstOrFail();

        $cities = [
            ['82.01', 'Kabupaten Halmahera Barat'],
            ['82.02', 'Kabupaten Halmahera Tengah'],
            ['82.04', 'Kabupaten Halmahera Selatan'],
            ['82.71', 'Kota Ternate'],
            ['82.72', 'Kota Tidore Kepulauan'],
        ];

        foreach ($cities as [$code, $name]) {
            City::create([
                'province_id' => $province->id,
                'code' => $code,
                'name' => $name,
            ]);
        }
    }
}
