<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\DistrictRequest;
use App\Http\Resources\DistrictResource;
use App\Models\City;
use App\Models\District;

class DistrictController extends Controller
{
    public function index()
    {
        return DistrictResource::collection(
            District::with('city.province')->orderBy('code')->paginate(10)
        );
    }

    // daftar kecamatan di satu kota
    public function byCity(City $city)
    {
        return DistrictResource::collection(
            $city->districts()->with('city.province')->orderBy('code')->paginate(10)
        );
    }

    public function store(DistrictRequest $request)
    {
        $district = District::create($request->validated());

        return new DistrictResource($district->load('city.province'));
    }

    public function show(District $district)
    {
        return new DistrictResource($district->load('city.province'));
    }

    public function update(DistrictRequest $request, District $district)
    {
        $district->update($request->validated());

        return new DistrictResource($district->load('city.province'));
    }

    public function destroy(District $district)
    {
        $district->delete();

        return response()->noContent();
    }

    // admin memulihkan kecamatan yang sudah dihapus
    public function restore(int $id)
    {
        $district = District::onlyTrashed()->findOrFail($id);

        // kecamatan tidak boleh aktif kalau kotanya masih terhapus
        abort_if(
            City::onlyTrashed()->whereKey($district->city_id)->exists(),
            409,
            'City is deleted.'
        );

        $district->restore();

        return new DistrictResource($district->load('city.province'));
    }
}
