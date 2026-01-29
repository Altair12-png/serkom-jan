<?php

namespace App\Http\Controllers;

use App\Models\Pelanggan;
use App\Models\Tarif;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;

/**
 * @OA\Tag(
 * name="Pelanggan",
 * description="Endpoints untuk mengelola data pelanggan. Akses terbatas untuk Admin."
 * )
 */
class PelangganController extends Controller
{

    /**
     * @OA\Get(
     * path="/admin/pelanggans",
     * operationId="getPelanggansList",
     * tags={"Pelanggan"},
     * summary="Menampilkan daftar pelanggan",
     * description="Mengembalikan halaman dengan daftar semua pelanggan yang dipaginasi. Endpoint ini hanya bisa diakses oleh Admin dan Petugas.",
     * security={{"bearerAuth":{}}},
     * @OA\Response(
     * response=200,
     * description="Operasi Berhasil. Menampilkan halaman daftar pelanggan.",
     * @OA\MediaType(
     * mediaType="text/html"
     * )
     * ),
     * @OA\Response(
     * response=403,
     * description="Akses Ditolak (Forbidden)"
     * )
     * )
     */
    public function index()
    {   // (with('tarif')) optimalkan kecepatan query database agar tidak terjadi pemanggilan data berulang-ulang/berurutan
        $pelanggans = Pelanggan::with('tarifs')->orderBy('created_at', 'asc')->paginate(10); //membatasi halaman data per pelanggan

        if (Auth::guard('web')->check() && Auth::guard('web')->user()->level_id == 1) { // Admin
            return view('admin.pelanggans.index', compact('pelanggans'));
        } elseif (Auth::guard('web')->check() && Auth::guard('web')->user()->level_id == 2) { // Petugas
            return view('petugas.pelanggans.index', compact('pelanggans'));
        }

        abort(403, 'Akses tidak diizinkan untuk melihat data pelanggan');
    }

    /**
     * @OA\Get(
     * path="/admin/pelanggans/create",
     * operationId="createPelangganForm",
     * tags={"Pelanggan"},
     * summary="Menampilkan form tambah pelanggan",
     * description="Menampilkan halaman form untuk membuat data pelanggan baru. Hanya bisa diakses oleh Admin.",
     * security={{"bearerAuth":{}}},
     * @OA\Response(
     * response=200,
     * description="Operasi Berhasil. Menampilkan form tambah.",
     * @OA\MediaType(
     * mediaType="text/html"
     * )
     * ),
     * @OA\Response(
     * response=403,
     * description="Akses Ditolak (Forbidden)"
     * )
     * )
     */
    public function create()
    {
        if (Auth::guard('web')->check() && Auth::guard('web')->user()->level_id == 1) { // Hanya Admin
            $tarifs = Tarif::orderBy('daya')->get();
            return view('admin.pelanggans.create', compact('tarifs'));
        }
        abort(403, 'Akses Dilarang. Hanya Admin yang dapat menambah pelanggan.');
    }

    /**
     * @OA\Post(
     * path="/admin/pelanggans",
     * operationId="storePelanggan",
     * tags={"Pelanggan"},
     * summary="Menyimpan pelanggan baru",
     * description="Menyimpan data pelanggan baru ke database. Hanya bisa diakses oleh Admin.",
     * security={{"bearerAuth":{}}},
     * @OA\RequestBody(
     * required=true,
     * description="Data pelanggan yang akan dibuat",
     * @OA\MediaType(
     * mediaType="application/x-www-form-urlencoded",
     * @OA\Schema(
     * required={"tarif_id", "nama_pelanggan", "username", "password", "alamat", "nomor_kwh"},
     * @OA\Property(property="tarif_id", type="integer", description="ID tarif yang dipilih", example=1),
     * @OA\Property(property="nama_pelanggan", type="string", description="Nama lengkap pelanggan", example="Budi Santoso"),
     * @OA\Property(property="username", type="string", description="Username untuk login pelanggan", example="budi.s"),
     * @OA\Property(property="password", type="string", format="password", description="Password login pelanggan (min 6 karakter)", example="123456"),
     * @OA\Property(property="alamat", type="string", description="Alamat rumah pelanggan", example="Jl. Sudirman No. 123"),
     * @OA\Property(property="nomor_kwh", type="string", description="Nomor unik KWH meter pelanggan", example="56789012345")
     * )
     * )
     * ),
     * @OA\Response(
     * response=302,
     * description="Redirect ke halaman index dengan pesan sukses."
     * ),
     * @OA\Response(
     * response=422,
     * description="Validation Error"
     * ),
     * @OA\Response(
     * response=403,
     * description="Akses Ditolak (Forbidden)"
     * )
     * )
     */
    public function store(Request $request)
    {

        //dd($request->all()); //untuk melihat teks yang dirulis oleh admin pada form tambah pelanggan

        if (!Auth::guard('web')->check() || Auth::guard('web')->user()->level_id != 1) {
            abort(403, 'Akses Dilarang. Hanya Admin yang dapat menyimpan pelanggan.');
        }
        
        $validated = $request->validate([
            'tarif_id' => 'required|exists:tarifs,id',
            'nama_pelanggan' => 'required|string|max:100',
            'username' => 'required|string|max:100|unique:pelanggan,username',
            'password' => 'required|string|min:6',
            'alamat' => 'required|string|max:200',
            'nomor_kwh' => 'required|numeric|digits_between:10,12|unique:pelanggan,nomor_kwh',
        ], [
            'tarif_id.required' => 'Tarif listrik wajib dipilih.',
            'tarif_id.exists' => 'Tarif listrik tidak valid.',
            'nama_pelanggan.required' => 'Nama pelanggan wajib diisi.',
            'username.required' => 'Username wajib diisi.',
            'username.unique' => 'Username ini sudah digunakan.',
            'password.required' => 'Password wajib diisi.', //validasi password wajib diisi
            'password.min' => 'Password minimal 6 karakter.',
            'alamat.required' => 'Alamat wajib diisi.',
            'nomor_kwh.required' => 'Nomor KWH wajib diisi.',
            'nomor_kwh.numeric' => 'Nomor KWH harus berupa angka.',
            'nomor_kwh.digits_between' => 'Nomor KWH harus berjumlah 10-12 digit.',
            'nomor_kwh.unique' => 'Nomor KWH ini sudah terdaftar.',
        ]);

        $validated['password'] = Hash::make($validated['password']);

        Pelanggan::create($validated);

        return redirect()->route('admin.pelanggans.index')->with('success', 'Data pelanggan berhasil ditambahkan!');
    }

    /**
     * @OA\Get(
     * path="/admin/pelanggans/{pelanggan}/edit",
     * operationId="editPelangganForm",
     * tags={"Pelanggan"},
     * summary="Menampilkan form edit pelanggan",
     * description="Menampilkan halaman form untuk mengedit data pelanggan yang ada. Hanya bisa diakses oleh Admin.",
     * security={{"bearerAuth":{}}},
     * @OA\Parameter(
     * name="pelanggan",
     * in="path",
     * required=true,
     * description="ID dari pelanggan",
     * @OA\Schema(type="integer")
     * ),
     * @OA\Response(
     * response=200,
     * description="Operasi Berhasil. Menampilkan form edit.",
     * @OA\MediaType(
     * mediaType="text/html"
     * )
     * ),
     * @OA\Response(
     * response=403,
     * description="Akses Ditolak (Forbidden)"
     * ),
     * @OA\Response(
     * response=404,
     * description="Data Tidak Ditemukan (Not Found)"
     * )
     * )
     */
    public function edit(Pelanggan $pelanggan)
    {
        //dd($pelanggan); //debugging,untuk admin melihat data pelanggan yang akan diedit

        if (Auth::guard('web')->check() && Auth::guard('web')->user()->level_id == 1) {
            $tarifs = Tarif::orderBy('daya')->get();
            return view('admin.pelanggans.edit', compact('pelanggan', 'tarifs'));
        }
        abort(403, 'Akses Dilarang. Hanya Admin yang dapat mengedit pelanggan.');
    }

    /**
     * @OA\Put(
     * path="/admin/pelanggans/{pelanggan}",
     * operationId="updatePelanggan",
     * tags={"Pelanggan"},
     * summary="Memperbarui data pelanggan",
     * description="Memperbarui data pelanggan yang ada di database. Hanya bisa diakses oleh Admin.",
     * security={{"bearerAuth":{}}},
     * @OA\Parameter(
     * name="pelanggan",
     * in="path",
     * required=true,
     * description="ID dari pelanggan",
     * @OA\Schema(type="integer")
     * ),
     * @OA\RequestBody(
     * required=true,
     * description="Data pelanggan yang akan diperbarui",
     * @OA\MediaType(
     * mediaType="application/x-www-form-urlencoded",
     * @OA\Schema(
     * required={"tarif_id", "nama_pelanggan", "username", "alamat", "nomor_kwh"},
     * @OA\Property(property="tarif_id", type="integer", description="ID tarif yang dipilih", example=1),
     * @OA\Property(property="nama_pelanggan", type="string", description="Nama lengkap pelanggan", example="Budi Santoso"),
     * @OA\Property(property="username", type="string", description="Username untuk login pelanggan", example="budi.s"),
     * @OA\Property(property="password", type="string", format="password", description="Isi jika ingin mengubah password (min 6 karakter)", example=""),
     * @OA\Property(property="alamat", type="string", description="Alamat rumah pelanggan", example="Jl. Sudirman No. 123"),
     * @OA\Property(property="nomor_kwh", type="string", description="Nomor unik KWH meter pelanggan", example="56789012345")
     * )
     * )
     * ),
     * @OA\Response(
     * response=302,
     * description="Redirect ke halaman index dengan pesan sukses."
     * ),
     * @OA\Response(
     * response=422,
     * description="Validation Error"
     * ),
     * @OA\Response(
     * response=403,
     * description="Akses Ditolak (Forbidden)"
     * ),
     * @OA\Response(
     * response=404,
     * description="Data Tidak Ditemukan (Not Found)"
     * )
     * )
     */
    public function update(Request $request, Pelanggan $pelanggan)
    {
        if (!Auth::guard('web')->check() || Auth::guard('web')->user()->level_id != 1) {
            abort(403, 'Akses Dilarang. Hanya Admin yang dapat memperbarui pelanggan.');
        }

        $rules = [
            'tarif_id' => 'required|exists:tarifs,id',
            'nama_pelanggan' => 'required|string|max:100',
            'username' => 'required|string|max:100|unique:pelanggan,username,' . $pelanggan->id,
            'alamat' => 'required|string|max:200',
            'nomor_kwh' => 'required|numeric|digits_between:10,12|unique:pelanggan,nomor_kwh,' . $pelanggan->id,
        ];

        if ($request->filled('password')) {
            $rules['password'] = 'string|min:6';
        }

        $validated = $request->validate($rules, [ //validasi sistem input 
            'tarif_id.required' => 'Tarif listrik wajib dipilih.',
            'tarif_id.exists' => 'Tarif listrik tidak valid.',
            'nama_pelanggan.required' => 'Nama pelanggan wajib diisi.',
            'username.required' => 'Username wajib diisi.',
            'username.unique' => 'Username ini sudah digunakan.',
            'password.min' => 'Password minimal 6 karakter.',
            'alamat.required' => 'Alamat wajib diisi.',
            'nomor_kwh.required' => 'Nomor KWH wajib diisi.',
            'nomor_kwh.numeric' => 'Nomor KWH harus berupa angka.',
            'nomor_kwh.digits_between' => 'Nomor KWH harus berjumlah 10-12 digit.',
            'nomor_kwh.unique' => 'Nomor KWH ini sudah terdaftar.',
        ]);

        if ($request->filled('password')) {
            $validated['password'] = Hash::make($validated['password']);
        } else {
            unset($validated['password']);
        }

        $pelanggan->update($validated);

        return redirect()->route('admin.pelanggans.index')->with('success', 'Data pelanggan berhasil diperbarui!');
    }

    /**
     * @OA\Delete(
     * path="/admin/pelanggans/{pelanggan}",
     * operationId="deletePelanggan",
     * tags={"Pelanggan"},
     * summary="Menghapus data pelanggan",
     * description="Menghapus data pelanggan dari database. Hanya bisa diakses oleh Admin.",
     * security={{"bearerAuth":{}}},
     * @OA\Parameter(
     * name="pelanggan",
     * in="path",
     * required=true,
     * description="ID dari pelanggan yang akan dihapus",
     * @OA\Schema(type="integer")
     * ),
     * @OA\Response(
     * response=302,
     * description="Redirect ke halaman index dengan pesan sukses atau error."
     * ),
     * @OA\Response(
     * response=403,
     * description="Akses Ditolak (Forbidden)"
     * ),
     * @OA\Response(
     * response=404,
     * description="Data Tidak Ditemukan (Not Found)"
     * )
     * )
     */
    public function destroy(Pelanggan $pelanggan)
    {
        if (!Auth::guard('web')->check() || Auth::guard('web')->user()->level_id != 1) {
            abort(403, 'Akses Dilarang. Hanya Admin yang dapat menghapus pelanggan.');
        }

        try {
            $pelanggan->delete();
            return redirect()->route('admin.pelanggans.index')->with('success', 'Data pelanggan berhasil dihapus!');
        } catch (\Illuminate\Database\QueryException $e) {
            return redirect()->route('admin.pelanggans.index')->with('error', 'Tidak dapat menghapus pelanggan ini karena memiliki data terkait (penggunaan, tagihan, dll).');
        }
    }

    public function checkUsernameAvailability(Request $request)
    {
        $exists = \App\Models\Pelanggan::where('username', $request->username)->exists();
        return response()->json(['exists' => $exists]);
    }
}