<?php

namespace Database\Seeders;

use App\Models\City;
use App\Models\District;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DistrictSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        // kode kota => daftar kecamatan (kode Kemendagri)
        $districts = [
            '82.01' => [
                ['82.01.01', 'Kecamatan Jailolo'],
                ['82.01.02', 'Kecamatan Loloda'],
                ['82.01.04', 'Kecamatan Sahu'],
            ],
            '82.02' => [
                ['82.02.01', 'Kecamatan Weda'],
                ['82.02.02', 'Kecamatan Patani'],
                ['82.02.03', 'Kecamatan Pulau Gebe'],
            ],
            '82.04' => [
                ['82.04.01', 'Kecamatan Pulau Makian'],
                ['82.04.02', 'Kecamatan Kayoa'],
                ['82.04.08', 'Kecamatan Bacan'],
            ],
            '82.71' => [
                ['82.71.01', 'Kecamatan Pulau Ternate'],
                ['82.71.02', 'Kecamatan Kota Ternate Selatan'],
                ['82.71.06', 'Kecamatan Ternate Tengah'],
            ],
            '82.72' => [
                ['82.72.01', 'Kecamatan Tidore'],
                ['82.72.02', 'Kecamatan Oba Utara'],
                ['82.72.04', 'Kecamatan Tidore Selatan'],
            ],
        ];

        foreach ($districts as $cityCode => $rows) {
            // cari city_id lewat kode kota
            $city = City::where('code', $cityCode)->firstOrFail();

            foreach ($rows as [$code, $name]) {
                District::create([
                    'city_id' => $city->id,
                    'code' => $code,
                    'name' => $name,
                ]);
            }
        }
    }
}
