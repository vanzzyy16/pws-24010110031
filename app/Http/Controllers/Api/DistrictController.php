<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\DistrictRequest;
use App\Http\Resources\DistrictResource;
use App\Models\City;
use App\Models\District;
use Dedoc\Scramble\Attributes\QueryParameter;
use Dedoc\Scramble\Attributes\Response;

class DistrictController extends Controller
{
    /**
     * Daftar district
     *
     * Semua user yang login boleh membaca. Diurutkan berdasarkan kode, 10 data per halaman.
     */
    #[QueryParameter('page', description: 'Nomor halaman', type: 'int', default: 1)]
    public function index()
    {
        return DistrictResource::collection(
            District::with('city.province')->orderBy('code')->paginate(10)
        );
    }

    /**
     * Daftar district dalam satu city
     *
     * Semua user yang login boleh membaca. 404 jika city tidak ada atau sudah dihapus.
     */
    #[QueryParameter('page', description: 'Nomor halaman', type: 'int', default: 1)]
    public function byCity(City $city)
    {
        return DistrictResource::collection(
            $city->districts()->with('city.province')->orderBy('code')->paginate(10)
        );
    }

    /**
     * Tambah district
     *
     * Hanya admin dan operator. City harus ada dan belum dihapus, kode district harus unik.
     */
    public function store(DistrictRequest $request)
    {
        $district = District::create($request->validated());

        return (new DistrictResource($district->load('city.province')))->response()->setStatusCode(201);
    }

    /**
     * Detail district
     *
     * Semua user yang login boleh membaca. 404 jika district tidak ada atau sudah dihapus.
     */
    public function show(District $district)
    {
        return new DistrictResource($district->load('city.province'));
    }

    /**
     * Ubah district
     *
     * Hanya admin dan operator. PUT wajib mengirim semua field, PATCH boleh sebagian.
     */
    public function update(DistrictRequest $request, District $district)
    {
        $district->update($request->validated());

        return new DistrictResource($district->load('city.province'));
    }

    /**
     * Hapus district
     *
     * Hanya admin dan operator. Data tidak benar-benar dihapus (soft delete).
     */
    public function destroy(District $district)
    {
        $district->delete();

        return response()->noContent();
    }

    /**
     * Pulihkan district
     *
     * Hanya admin. District yang sudah dihapus dikembalikan. 409 jika city-nya masih terhapus.
     */
    #[Response(404, 'Data not found.', type: 'array{message: string}')]
    #[Response(409, 'City is deleted.', type: 'array{message: string}')]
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
