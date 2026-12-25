<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CityRequest;
use App\Http\Resources\CityResource;
use App\Models\City;
use App\Models\Province;

class CityController extends Controller
{
    public function index()
    {
        return CityResource::collection(
            City::with('province')->orderBy('code')->paginate(10)
        );
    }

    // daftar kota di satu provinsi
    public function byProvince(Province $province)
    {
        return CityResource::collection(
            $province->cities()->with('province')->orderBy('code')->paginate(10)
        );
    }

    public function store(CityRequest $request)
    {
        $city = City::create($request->validated());

        return new CityResource($city->load('province'));
    }

    public function show(City $city)
    {
        return new CityResource($city->load('province'));
    }

    public function update(CityRequest $request, City $city)
    {
        $city->update($request->validated());

        return new CityResource($city->load('province'));
    }

    public function destroy(City $city)
    {
        // kota yang masih punya kecamatan tidak boleh dihapus
        abort_if($city->districts()->exists(), 409, 'City still has districts.');

        $city->delete();

        return response()->noContent();
    }

    // admin memulihkan kota yang sudah dihapus
    public function restore(int $id)
    {
        $city = City::onlyTrashed()->findOrFail($id);

        // kota tidak boleh aktif kalau provinsinya masih terhapus
        abort_if(
            Province::onlyTrashed()->whereKey($city->province_id)->exists(),
            409,
            'Province is deleted.'
        );

        $city->restore();

        return new CityResource($city->load('province'));
    }
}
