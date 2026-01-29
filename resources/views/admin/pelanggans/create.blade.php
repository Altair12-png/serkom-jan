@extends('layouts.app')

@section('title', 'Tambah Pelanggan Baru')

@section('content')
<style>
    body {
        background: linear-gradient(to right, #e5fbee, #f3f4f6);
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }
</style>

<div class="bg-white p-8 rounded-2xl shadow-xl w-full max-w-lg mx-auto border border-green-100">
    <h1 class="text-3xl font-extrabold text-green-700 mb-6 text-center">Tambah Pelanggan Baru</h1>

    <form action="{{ route('admin.pelanggans.store') }}" method="POST" id="formPelanggan">
        @csrf

        {{-- Nama Pelanggan --}}
        <div class="mb-4">
            <label for="nama_pelanggan" class="block text-gray-700 font-medium mb-2">Nama Pelanggan:</label>
            <input type="text" id="nama_pelanggan" name="nama_pelanggan" class="w-full border border-green-200 rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-green-500 @error('nama_pelanggan') border-red-500 @enderror" value="{{ old('nama_pelanggan') }}" required>
            @error('nama_pelanggan')
                <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
            @enderror
        </div>

        {{-- Username --}}
        <div class="mb-4">
            <label for="username" class="block text-gray-700 font-medium mb-2">Username:</label>
            <input type="text" id="username" name="username" class="w-full border border-green-200 rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-green-500 @error('username') border-red-500 @enderror" value="{{ old('username') }}" required>
            
            {{-- Feedback Username --}}
            <small id="username-feedback" class="block mt-1 text-sm font-bold"></small>

            @error('username')
                <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
            @enderror
        </div>

        {{-- Password --}}
        <div class="mb-4">
            <label for="password" class="block text-gray-700 font-medium mb-2">Password:</label>
            <input type="password" id="password" name="password" class="w-full border border-green-200 rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-green-500 @error('password') border-red-500 @enderror" required>
            
            {{-- Feedback Password --}}
            <small id="password-feedback" class="block mt-1 text-sm font-bold"></small>
            
            @error('password')
                <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
            @enderror
        </div>

        {{-- Alamat --}}
        <div class="mb-4">
            <label for="alamat" class="block text-gray-700 font-medium mb-2">Alamat:</label>
            <textarea id="alamat" name="alamat" rows="3" class="w-full border border-green-200 rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-green-500 @error('alamat') border-red-500 @enderror" required>{{ old('alamat') }}</textarea>
            @error('alamat')
                <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
            @enderror
        </div>

        {{-- Nomor KWH --}}
        <div class="mb-4">
            <label for="nomor_kwh" class="block text-gray-700 font-medium mb-2">Nomor KWH:</label>
            <input 
                type="text" 
                inputmode="numeric" 
                id="nomor_kwh" 
                name="nomor_kwh" 
                class="w-full border border-green-200 rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-green-500 @error('nomor_kwh') border-red-500 @enderror" 
                value="{{ old('nomor_kwh') }}" 
                required
                 {{-- mmebatasi input hanya angka --}}
                oninput="this.value = this.value.replace(/[^0-9]/g, '')" 
            > 
            <p class="text-xs text-gray-500 mt-1">Hanya boleh diisi angka.</p>
            @error('nomor_kwh')
                <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
            @enderror
        </div>

        {{-- Pilih Tarif --}}
        <div class="mb-6">
            <label for="tarif_id" class="block text-gray-700 font-medium mb-2">Pilih Tarif:</label>
            <select id="tarif_id" name="tarif_id" class="w-full border border-green-200 rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-green-500 @error('tarif_id') border-red-500 @enderror" required>
                <option value="">-- Pilih Tarif --</option>
                @foreach($tarifs as $tarif)
                    <option value="{{ $tarif->id }}" {{ old('tarif_id') == $tarif->id ? 'selected' : '' }}>
                        {{ number_format($tarif->daya, 0, ',', '.') }} VA - Rp {{ number_format($tarif->tarif_perkwh, 2, ',', '.') }}/kWh
                    </option>
                @endforeach
            </select>
            @error('tarif_id')
                <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
            @enderror
        </div>

        {{-- Tombol --}}
        <div class="flex items-center justify-between">
            <button type="submit" id="btnSimpan" disabled class="bg-green-600 hover:bg-green-700 text-white font-bold py-2 px-4 rounded-lg transition focus:outline-none focus:ring-2 focus:ring-green-400 disabled:opacity-50 disabled:cursor-not-allowed transform hover:scale-105">
                Simpan Pelanggan
            </button>
            <a href="{{ route('admin.pelanggans.index') }}" class="text-sm text-gray-600 hover:text-green-700 font-semibold">
                Batal
            </a>
        </div>
    </form>
</div>

{{-- skrip feedback--}}
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const btnSimpan = document.getElementById('btnSimpan');
        
        // Elemen Username
        const usernameInput = document.getElementById('username');
        const usernameFeedback = document.getElementById('username-feedback');
        
        // Elemen Password
        const passwordInput = document.getElementById('password');
        const passwordFeedback = document.getElementById('password-feedback');
        
        // Ambil semua elemen yang wajib diisi
        const allRequiredInputs = document.querySelectorAll('input[required], textarea[required], select[required]');
        
        // Status validasi
        let isUsernameAvailable = false;
        let isPasswordValid = false;

        // --- FUNGSI UTAMA: CEK TOMBOL ---
        function checkFormValidity() {
            let allFilled = true;
            
            // Cek apakah semua field required sudah terisi
            allRequiredInputs.forEach(input => {
                if (!input.value.trim()) {
                    allFilled = false;
                }
            });

            // Logika Tombol: Username Valid (AJAX) && Semua Terisi && Password Cukup
            if (isUsernameAvailable && allFilled && isPasswordValid) {
                btnSimpan.removeAttribute('disabled');
                btnSimpan.classList.remove('opacity-50', 'cursor-not-allowed');
            } else {
                btnSimpan.setAttribute('disabled', 'true');
                btnSimpan.classList.add('opacity-50', 'cursor-not-allowed');
            }
        }

        // --- VALIDASI PASSWORD (VISUAL) ---
        passwordInput.addEventListener('input', function() {
            const val = this.value;
            
            if (val.length < 6) {
                passwordFeedback.textContent = 'Password minimal 6 karakter!';
                passwordFeedback.className = 'block mt-1 text-sm font-bold text-red-600';
                passwordInput.classList.add('border-red-500');
                passwordInput.classList.remove('border-green-500');
                isPasswordValid = false;
            } else {
                passwordFeedback.textContent = 'Password valid';
                passwordFeedback.className = 'block mt-1 text-sm font-bold text-green-600';
                passwordInput.classList.remove('border-red-500');
                passwordInput.classList.add('border-green-500');
                isPasswordValid = true;
            }
            checkFormValidity();
        });

        // --- VALIDASI USERNAME (AJAX) ---
        usernameInput.addEventListener('input', function() {
            const username = this.value.trim();
            
            // Reset state
            usernameFeedback.textContent = '';
            usernameInput.classList.remove('border-green-500', 'border-red-500');
            usernameInput.classList.add('border-green-200'); // kembali default
            isUsernameAvailable = false;
            checkFormValidity();

            if (username.length < 3) return; // Jangan cek jika terlalu pendek

            // Panggil Server
            fetch("{{ route('check.username') }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({ username: username })
            })
            .then(res => res.json())
            .then(data => {
                if (data.exists) {
                    // Gagal
                    usernameFeedback.textContent = 'Username terpakai';
                    usernameFeedback.className = 'block mt-1 text-sm font-bold text-red-600';
                    usernameInput.classList.add('border-red-500');
                    isUsernameAvailable = false;
                } else {
                    // Sukses
                    usernameFeedback.textContent = 'Username tersedia';
                    usernameFeedback.className = 'block mt-1 text-sm font-bold text-green-600';
                    usernameInput.classList.add('border-green-500');
                    isUsernameAvailable = true;
                }
                checkFormValidity();
            })
            .catch(err => console.error(err));
        });

        // --- PASANG LISTENER KE SEMUA INPUT ---
        allRequiredInputs.forEach(input => {
            input.addEventListener('input', checkFormValidity);
            input.addEventListener('change', checkFormValidity); // Untuk select option
        });
    });
</script>
@endsection