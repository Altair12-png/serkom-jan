<?php

namespace App\Http\Controllers;

use App\Models\Pembayaran;
use App\Models\Tagihan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PembayaranController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        // 1. Siapkan Query Dasar
        $query = Pembayaran::with(['tagihan.pelanggan', 'user']);

        // 2. Filter Pencarian (Nama Pelanggan atau Admin)
        if ($request->filled('q')) {
            $search = $request->q;
            $query->where(function($q) use ($search) {
                $q->whereHas('tagihan.pelanggan', function($subQ) use ($search) {
                    $subQ->where('nama_pelanggan', 'like', '%' . $search . '%');
                })
                ->orWhereHas('user', function($subQ) use ($search) {
                    $subQ->where('nama_admin', 'like', '%' . $search . '%');
                });
            });
        }

        // 3. Filter Tahun (Sesuai Request: Dropdown Tahun)
        if ($request->filled('tahun')) {
            $query->whereYear('tanggal_pembayaran', $request->tahun);
        }

        // 4. Filter Bulan (Sesuai Request: Dropdown Bulan)
        if ($request->filled('bulan')) {
            $query->whereMonth('tanggal_pembayaran', $request->bulan);
        }

        // 5. Filter Tanggal Spesifik (Jika ada input tanggal manual)
        if ($request->filled('tanggal')) {
            $query->whereDate('tanggal_pembayaran', $request->tanggal);
        }

        // 6. Eksekusi Data dengan Pagination
        $pembayarans = $query->latest('tanggal_pembayaran')->paginate(10)->withQueryString();

        // 7. Ambil Data Tahun untuk Dropdown
        // Hanya ambil tahun <= tahun sekarang agar tahun depan (data error) tidak muncul
        $years = Pembayaran::selectRaw('YEAR(tanggal_pembayaran) as year')
            ->whereYear('tanggal_pembayaran', '<=', date('Y'))
            ->distinct()
            ->orderBy('year', 'desc')
            ->pluck('year');

        return view('pembayaran.index', compact('pembayarans', 'years'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $tagihansBelumLunas = Tagihan::where('status_tagihan', 'Belum Dibayar')
            ->doesntHave('pembayaran')
            ->with('pelanggan.tarifs') // Load pelanggan dan tarifnya
            ->orderBy('tahun', 'desc')
            ->orderByRaw("FIELD(bulan, 
                'Januari','Februari','Maret','April','Mei','Juni',
                'Juli','Agustus','September','Oktober','November','Desember')")
            ->get();

        return view('pembayaran.create', compact('tagihansBelumLunas'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'tagihan_id' => 'required|exists:tagihan,id',
            'tanggal_pembayaran' => 'required|date|before_or_equal:today',
            'biaya_admin' => 'nullable|numeric|min:0',
        ], [
            'tagihan_id.required' => 'Tagihan wajib dipilih.',
            'tagihan_id.exists' => 'Tagihan tidak valid.',
            'tanggal_pembayaran.required' => 'Tanggal pembayaran wajib diisi.',
            'tanggal_pembayaran.date' => 'Format tanggal pembayaran tidak valid.',
            'tanggal_pembayaran.before_or_equal' => 'Tanggal pembayaran tidak boleh di masa depan.',
            'biaya_admin.numeric' => 'Biaya admin harus berupa angka.',
            'biaya_admin.min' => 'Biaya admin tidak boleh negatif.',
        ]);

        DB::beginTransaction();
        try {
            $tagihan = Tagihan::with('pelanggan.tarifs')->find($validated['tagihan_id']);

            if (!$tagihan) {
                DB::rollBack();
                return back()->with('error', 'Tagihan tidak ditemukan.')->withInput();
            }

            if ($tagihan->status_tagihan == 'Sudah Dibayar') {
                DB::rollBack();
                return back()->with('error', 'Tagihan ini sudah lunas dan tidak dapat dibayar lagi.')->withInput();
            }

            $biayaAdmin = $validated['biaya_admin'] ?? 0;
            $totalTagihan = $tagihan->total_tagihan; // Menggunakan accessor
            $totalBayar = $totalTagihan + $biayaAdmin;

            Pembayaran::create([
                'tagihan_id' => $tagihan->id,
                'pelanggan_id' => $tagihan->pelanggan_id,
                'user_id' => Auth::guard('web')->id(),
                'tanggal_pembayaran' => $validated['tanggal_pembayaran'],
                'biaya_admin' => $biayaAdmin,
                'total_bayar' => $totalBayar,
            ]);

            $tagihan->update(['status_tagihan' => 'Sudah Dibayar']);

            DB::commit();
            
            $route = Auth::guard('web')->user()->level_id == 1 ? 'admin.pembayarans.index' : 'petugas.pembayarans.index';
            return redirect()->route($route)->with('success', 'Pembayaran berhasil dicatat dan status tagihan diperbarui!');
            
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Terjadi kesalahan saat mencatat pembayaran: ' . $e->getMessage())->withInput();
        }
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Pembayaran $pembayaran)
    {
        $pembayaran->load('tagihan.pelanggan.tarifs', 'user');
        return view('pembayaran.edit', compact('pembayaran'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Pembayaran $pembayaran)
    {
        $validated = $request->validate([
            'tanggal_pembayaran' => 'required|date|before_or_equal:today',
            'biaya_admin' => 'nullable|numeric|min:0',
        ], [
            'tanggal_pembayaran.required' => 'Tanggal pembayaran wajib diisi.',
            'tanggal_pembayaran.date' => 'Format tanggal pembayaran tidak valid.',
            'tanggal_pembayaran.before_or_equal' => 'Tanggal pembayaran tidak boleh di masa depan.',
            'biaya_admin.numeric' => 'Biaya admin harus berupa angka.',
            'biaya_admin.min' => 'Biaya admin tidak boleh negatif.',
        ]);

        DB::beginTransaction();
        try {
            $tagihan = $pembayaran->tagihan->load('pelanggan.tarifs');
            $biayaAdmin = $validated['biaya_admin'] ?? 0;
            $totalTagihan = $tagihan->total_tagihan;
            $totalBayar = $totalTagihan + $biayaAdmin;

            $pembayaran->update([
                'tanggal_pembayaran' => $validated['tanggal_pembayaran'],
                'biaya_admin' => $biayaAdmin,
                'total_bayar' => $totalBayar,
            ]);

            DB::commit();
            
            $route = Auth::guard('web')->user()->level_id == 1 ? 'admin.pembayarans.index' : 'petugas.pembayarans.index';
            return redirect()->route($route)->with('success', 'Data pembayaran berhasil diperbarui!');
            
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Terjadi kesalahan saat memperbarui pembayaran: ' . $e->getMessage())->withInput();
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Pembayaran $pembayaran)
    {
        DB::beginTransaction();
        try {
            $tagihan = $pembayaran->tagihan;

            $pembayaran->delete();

            if ($tagihan) {
                $tagihan->update(['status_tagihan' => 'Belum Dibayar']);
            }

            DB::commit();
            
            $route = Auth::guard('web')->user()->level_id == 1 ? 'admin.pembayarans.index' : 'petugas.pembayarans.index';
            return redirect()->route($route)->with('success', 'Pembayaran berhasil dihapus dan status tagihan dikembalikan menjadi Belum Lunas!');
            
        } catch (\Exception $e) {
            DB::rollBack();
            $route = Auth::guard('web')->user()->level_id == 1 ? 'admin.pembayarans.index' : 'petugas.pembayarans.index';
            return redirect()->route($route)->with('error', 'Terjadi kesalahan saat menghapus pembayaran: ' . $e->getMessage());
        }
    }

    /**
     * Cetak Laporan PDF dengan Filter
     */
    public function cetakLaporan(Request $request)
    {
        $query = Pembayaran::with(['tagihan.pelanggan', 'user']);

        if ($request->filled('q')) {
            $search = $request->q;
            $query->where(function ($q) use ($search) {
                $q->whereHas('tagihan.pelanggan', function ($subQ) use ($search) {
                    $subQ->where('nama_pelanggan', 'like', '%' . $search . '%');
                })
                ->orWhereHas('user', function ($subQ) use ($search) {
                    $subQ->where('nama_admin', 'like', '%' . $search . '%');
                });
            });
        }

        if ($request->filled('tahun')) {
            $query->whereYear('tanggal_pembayaran', $request->tahun);
        }

        if ($request->filled('bulan')) {
            $query->whereMonth('tanggal_pembayaran', $request->bulan);
        }

        if ($request->filled('tanggal')) {
            $query->whereDate('tanggal_pembayaran', $request->tanggal);
        }

        // Ambil Semua Data Hasil Filter (Tanpa Paginate untuk Laporan)
        $pembayarans = $query->latest('tanggal_pembayaran')->get();

        // Kirim ke View Laporan
        return view('admin.laporan.pembayaran', compact('pembayarans'));
    }

    public function sort()
    {
        return view('pembayaran.sort');
    }

    public function show(Pembayaran $pembayaran)
    {
        $route = Auth::guard('web')->user()->level_id == 1 ? 'admin.pembayarans.index' : 'petugas.pembayarans.index';
        return redirect()->route($route);
    }
}