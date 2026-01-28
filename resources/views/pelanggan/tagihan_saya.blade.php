@extends('layouts.app')

@section('title', 'Tagihan')

@section('content')
<div class="bg-white p-6 rounded-lg shadow-md">
    <h1 class="text-3xl font-bold text-green-700 mb-6">Daftar Tagihan</h1>

    {{-- Form Filter dan Sort --}}
    <form method="GET" class="mb-4 flex gap-2 flex-wrap">
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari Bulan/Tahun"
            class="px-3 py-2 border border-gray-300 rounded bg-gray-50 text-sm focus:outline-none focus:ring-2 focus:ring-green-500">
        
        <select name="sort" class="px-3 py-2 border border-gray-300 rounded bg-gray-50 text-sm">
            <option value="tahun" {{ request('sort') == 'tahun' ? 'selected' : '' }}>Tahun</option>
        </select>
        
        <select name="direction" class="px-3 py-2 border border-gray-300 rounded bg-gray-50 text-sm">
            <option value="desc" {{ request('direction') == 'desc' ? 'selected' : '' }}>Terbaru</option>
            <option value="asc" {{ request('direction') == 'asc' ? 'selected' : '' }}>Terlama</option>
        </select>
        
        <button type="submit"
            class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded text-sm">
            Cari / Sort
        </button>
    </form>

    {{-- Tabel Tagihan --}}
    <div class="overflow-x-auto">
        <table class="min-w-full bg-white border border-gray-200 text-sm">
            <thead class="bg-green-100 text-green-800">
                <tr>
                    <th class="py-2 px-4 border-b text-left">No</th>
                    <th class="py-2 px-4 border-b text-left">Periode</th>
                    <th class="py-2 px-4 border-b text-left">Jumlah Meter</th>
                    <th class="py-2 px-4 border-b text-left">Total Tagihan</th>
                    <th class="py-2 px-4 border-b text-left">Status</th>
                    <th class="py-2 px-4 border-b text-center">Aksi / Detail</th>
                </tr>
            </thead>
            <tbody>
                @forelse($tagihans as $tagihan)
                    <tr class="hover:bg-gray-50">
                        <td class="py-2 px-4 border-b">{{ $loop->iteration }}</td>
                        <td class="py-2 px-4 border-b">{{ $tagihan->bulan }} {{ $tagihan->tahun }}</td>
                        <td class="py-2 px-4 border-b">{{ number_format($tagihan->jumlah_meter, 0, ',', '.') }}</td>
                        <td class="py-2 px-4 border-b">Rp {{ number_format($tagihan->total_tagihan, 2, ',', '.') }}</td>
                        <td class="py-2 px-4 border-b">
                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full
                                {{ $tagihan->status_tagihan == 'Sudah Dibayar' ? 'bg-green-100 text-green-800' : 'bg-gray-200 text-gray-700' }}">
                                {{ $tagihan->status_tagihan }}
                            </span>
                        </td>
                        <td class="py-2 px-4 border-b text-center">
                            @if ($tagihan->status_tagihan == 'Sudah Dibayar')
                                {{-- PERBAIKAN DI SINI: Menggunakan Null Safe Operator (?->) --}}
                                <button
                                    onclick="showPaymentDetail(
                                        '{{ $tagihan->pembayaran?->tanggal_pembayaran ? \Carbon\Carbon::parse($tagihan->pembayaran->tanggal_pembayaran)->format('d M Y') : '-' }}',
                                        'Rp {{ number_format($tagihan->total_tagihan, 2, ',', '.') }}',
                                        'Rp {{ number_format($tagihan->pembayaran?->biaya_admin ?? 0, 2, ',', '.') }}',
                                        'Rp {{ number_format($tagihan->pembayaran?->total_bayar ?? 0, 2, ',', '.') }}',
                                        '{{ $tagihan->pembayaran?->user?->nama_admin ?? 'Dibayar Oleh Pelanggan' }}'
                                    )"
                                   class="bg-gradient-to-r from-green-600 via-green-500 to-green-400 hover:brightness-110 text-white text-sm py-1 px-3 rounded-md shadow-md transition duration-200">
                                    Lihat Pembayaran
                                </button>
                            @else
                                {{-- Tombol Bayar via WhatsApp --}}
                                @php
                                    $biayaAdmin = 2500;
                                    $totalBayar = $tagihan->total_tagihan + $biayaAdmin;
                                    $nomorAdmin = '6281383225419';
                                    
                                    $pesan = "Halo Admin, saya ingin membayar tagihan listrik.\n\n" .
                                             "Nama: " . ($tagihan->pelanggan->nama_pelanggan ?? 'Pelanggan') . "\n" .
                                             "No KWH: " . ($tagihan->pelanggan->nomor_kwh ?? '-') . "\n" .
                                             "Periode: " . $tagihan->bulan . " " . $tagihan->tahun . "\n" .
                                             "Total Bayar: Rp " . number_format($totalBayar, 0, ',', '.') . "\n\n" .
                                             "Mohon info nomor rekening tujuan. Terima kasih.";
                                    
                                    $linkWA = "https://wa.me/$nomorAdmin?text=" . urlencode($pesan);
                                @endphp
                                
                                <a href="{{ $linkWA }}" target="_blank"
                                   class="inline-flex items-center bg-green-500 hover:bg-green-600 text-white text-sm py-1 px-3 rounded-md shadow-md transition duration-200">
                                    <svg class="w-4 h-4 mr-1" fill="currentColor" viewBox="0 0 24 24"><path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981zm11.387-5.464c-.074-.124-.272-.198-.57-.347-.297-.149-1.758-.868-2.031-.967-.272-.099-.47-.149-.669.149-.198.297-.768.967-.941 1.165-.173.198-.347.223-.644.074-.297-.149-1.255-.462-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.297-.347.446-.521.151-.172.2-.296.3-.495.099-.198.05-.372-.025-.521-.075-.148-.669-1.611-.916-2.206-.242-.579-.487-.501-.669-.51l-.57-.01c-.198 0-.52.074-.792.372s-1.04 1.016-1.04 2.479 1.065 2.876 1.213 3.074c.149.198 2.095 3.2 5.076 4.487.709.306 1.263.489 1.694.626.712.226 1.36.194 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.695.248-1.29.173-1.414z"/></svg>
                                    Bayar via WA
                                </a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="py-4 px-4 text-center text-gray-500">Belum ada tagihan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Pagination --}}
    @if ($tagihans->hasPages())
        <div class="mt-6 flex justify-center">
            {{ $tagihans->onEachSide(1)->links('vendor.pagination.tailwind-hijau') }}
        </div>
    @endif
</div>

{{-- Modal Detail Pembayaran--}}
<div id="paymentDetailModal"
     class="fixed inset-0 z-50 hidden flex items-center justify-center bg-black/40 backdrop-blur-sm">
    <div class="bg-gradient-to-br from-green-100 via-white to-green-50 rounded-xl shadow-xl max-w-md w-full overflow-hidden animate-fade-in-down">
        
        {{-- Header Modal Gradasi Hijau --}}
        <div class="bg-gradient-to-r from-green-600 via-green-500 to-green-400 text-white px-6 py-4 flex items-center justify-between">
            <h3 class="text-lg font-semibold">Detail Pembayaran</h3>
        </div>

        <div class="p-6 text-gray-700 space-y-3 text-sm bg-green-50/60 backdrop-blur-sm rounded-b-xl">
            <div class="flex justify-between">
                <span class="font-medium">Tanggal Bayar:</span>
                <span id="modalTanggalBayar"></span>
            </div>
            <div class="flex justify-between">
                <span class="font-medium">Total Tagihan:</span>
                <span id="modalTotalTagihan"></span>
            </div>
            <div class="flex justify-between">
                <span class="font-medium">Biaya Admin:</span>
                <span id="modalBiayaAdmin"></span>
            </div>
            <div class="flex justify-between text-base font-semibold text-green-700">
                <span>Total Dibayar:</span>
                <span id="modalTotalDibayar"></span>
            </div>
            <div class="flex justify-between mt-3 border-t pt-3">
                <span class="font-medium">Dicatat Oleh:</span>
                <span id="modalDicatatOleh"></span>
            </div>
        </div>

        {{-- Tombol Tutup --}}
        <div class="px-6 pb-6">
            <button id="closeModalBottom"
                class="w-full py-2 bg-gradient-to-r from-green-600 via-green-500 to-green-400 hover:brightness-105 text-white rounded-md font-semibold transition duration-200">
                Tutup
            </button>
        </div>
    </div>
</div>

{{-- Script Modal--}}
<script>
    const paymentDetailModal = document.getElementById('paymentDetailModal');
    const closeModalButton = document.getElementById('closeModalBottom');

    function showPaymentDetail(tanggalBayar, totalTagihan, biayaAdmin, totalDibayar, dicatatOleh) {
        document.getElementById('modalTanggalBayar').textContent = tanggalBayar;
        document.getElementById('modalTotalTagihan').textContent = totalTagihan;
        document.getElementById('modalBiayaAdmin').textContent = biayaAdmin;
        document.getElementById('modalTotalDibayar').textContent = totalDibayar;
        document.getElementById('modalDicatatOleh').textContent = dicatatOleh;
        paymentDetailModal.classList.remove('hidden');
    }

    closeModalButton.onclick = function () {
        paymentDetailModal.classList.add('hidden');
    }

    window.onclick = function (event) {
        if (event.target == paymentDetailModal) {
            paymentDetailModal.classList.add('hidden');
        }
    }
</script>
@endsection