<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CityRequest;
use App\Http\Resources\CityResource;
use App\Models\City;
use App\Models\Province;
use Dedoc\Scramble\Attributes\QueryParameter;
use Dedoc\Scramble\Attributes\Response;

class CityController extends Controller
{
    /**
     * Daftar city
     *
     * Semua user yang login boleh membaca. Diurutkan berdasarkan kode, 10 data per halaman.
     */
    #[QueryParameter('page', description: 'Nomor halaman', type: 'int', default: 1)]
    public function index()
    {
        return CityResource::collection(
            City::with('province')->orderBy('code')->paginate(10)
        );
    }

    /**
     * Daftar city dalam satu province
     *
     * Semua user yang login boleh membaca. 404 jika province tidak ada atau sudah dihapus.
     */
    #[QueryParameter('page', description: 'Nomor halaman', type: 'int', default: 1)]
    public function byProvince(Province $province)
    {
        return CityResource::collection(
            $province->cities()->with('province')->orderBy('code')->paginate(10)
        );
    }

    /**
     * Tambah city
     *
     * Hanya admin dan operator. Province harus ada dan belum dihapus, kode city harus unik.
     */
    public function store(CityRequest $request)
    {
        $city = City::create($request->validated());

        return (new CityResource($city->load('province')))->response()->setStatusCode(201);
    }

    /**
     * Detail city
     *
     * Semua user yang login boleh membaca. 404 jika city tidak ada atau sudah dihapus.
     */
    public function show(City $city)
    {
        return new CityResource($city->load('province'));
    }

    /**
     * Ubah city
     *
     * Hanya admin dan operator. PUT wajib mengirim semua field, PATCH boleh sebagian.
     */
    public function update(CityRequest $request, City $city)
    {
        $city->update($request->validated());

        return new CityResource($city->load('province'));
    }

    /**
     * Hapus city
     *
     * Hanya admin dan operator. Data tidak benar-benar dihapus (soft delete).
     * City yang masih punya district tidak bisa dihapus.
     */
    #[Response(409, 'City still has districts.', type: 'array{message: string}')]
    public function destroy(City $city)
    {
        // kota yang masih punya kecamatan tidak boleh dihapus
        abort_if($city->districts()->exists(), 409, 'City still has districts.');

        $city->delete();

        return response()->noContent();
    }

    /**
     * Pulihkan city
     *
     * Hanya admin. City yang sudah dihapus dikembalikan. 409 jika province-nya masih terhapus.
     */
    #[Response(404, 'Data not found.', type: 'array{message: string}')]
    #[Response(409, 'Province is deleted.', type: 'array{message: string}')]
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
