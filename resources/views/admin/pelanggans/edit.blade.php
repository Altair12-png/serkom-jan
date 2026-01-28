@extends('layouts.app')

@section('title', 'Edit Pelanggan')

@section('content')
<div class="min-h-screen bg-gradient-to-br from-green-100 via-abu-muda to-white py-12 px-4 sm:px-6 lg:px-8">
    <div class="bg-white bg-opacity-90 p-8 rounded-2xl shadow-xl w-full max-w-2xl mx-auto border border-green-200">
        <h1 class="text-3xl font-extrabold text-green-700 mb-8 text-center tracking-wide">Edit Data Pelanggan</h1>

        <form action="{{ route('admin.pelanggans.update', $pelanggan->id) }}" method="POST">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 gap-6">
                {{-- Nama --}}
                <div>
                    <label for="nama_pelanggan" class="block text-gray-700 font-semibold mb-1">Nama Pelanggan</label>
                    <input type="text" id="nama_pelanggan" name="nama_pelanggan" class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-green-400 @error('nama_pelanggan') border-red-500 @enderror" value="{{ old('nama_pelanggan', $pelanggan->nama_pelanggan) }}" required autofocus>
                    @error('nama_pelanggan')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Username --}}
                <div>
                    <label for="username" class="block text-gray-700 font-semibold mb-1">Username</label>
                    <input type="text" id="username" name="username" class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-green-400 @error('username') border-red-500 @enderror" value="{{ old('username', $pelanggan->username) }}" required>
                    
                    {{-- Feedback Username --}}
                    <small id="username-feedback" class="block mt-1 text-sm font-bold"></small>

                    @error('username')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Password (DENGAN FEEDBACK) --}}
                <div>
                    <label for="password" class="block text-gray-700 font-semibold mb-1">Password (opsional)</label>
                    <input type="password" id="password" name="password" class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-green-400 @error('password') border-red-500 @enderror" placeholder="">
                    
                    {{-- Tambahan: Feedback Password --}}
                    <small id="password-feedback" class="block mt-1 text-xs text-gray-500">
                        Kosongkan jika tidak ingin mengubah password.
                    </small>

                    @error('password')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Alamat --}}
                <div>
                    <label for="alamat" class="block text-gray-700 font-semibold mb-1">Alamat</label>
                    <textarea id="alamat" name="alamat" rows="3" class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-green-400 @error('alamat') border-red-500 @enderror" required>{{ old('alamat', $pelanggan->alamat) }}</textarea>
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
                        class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-green-400 @error('nomor_kwh') border-red-500 @enderror" 
                        value="{{ old('nomor_kwh', $pelanggan->nomor_kwh) }}" 
                        required
                        oninput="this.value = this.value.replace(/[^0-9]/g, '')"
                    >
                    <p class="text-xs text-gray-500 mt-1">Hanya boleh diisi angka.</p>
                    @error('nomor_kwh')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Pilih Tarif --}}
                <div>
                    <label for="tarif_id" class="block text-gray-700 font-semibold mb-1">Pilih Tarif</label>
                    <select id="tarif_id" name="tarif_id" class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-green-400 @error('tarif_id') border-red-500 @enderror" required>
                        <option value="">-- Pilih Tarif --</option>
                        @foreach($tarifs as $tarif)
                            <option value="{{ $tarif->id }}" {{ old('tarif_id', $pelanggan->tarif_id) == $tarif->id ? 'selected' : '' }}>
                                {{ number_format($tarif->daya, 0, ',', '.') }} VA - Rp {{ number_format($tarif->tarif_perkwh, 2, ',', '.') }}/kWh
                            </option>
                        @endforeach
                    </select>
                    @error('tarif_id')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            {{-- Tombol --}}
            <div class="mt-8 flex justify-between items-center">
                <button type="submit" id="btnSimpan" class="bg-green-500 hover:bg-green-600 text-white font-semibold px-6 py-2 rounded-lg shadow transition duration-200 disabled:opacity-50 disabled:cursor-not-allowed">
                    Simpan Perubahan
                </button>
                <a href="{{ route('admin.pelanggans.index') }}" class="text-gray-600 hover:underline hover:text-gray-800">
                    Batal
                </a>
            </div>
        </form>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const btnSimpan = document.getElementById('btnSimpan');
        
        // Elemen Username
        const usernameInput = document.getElementById('username');
        const usernameFeedback = document.getElementById('username-feedback');
        
        // Elemen Password
        const passwordInput = document.getElementById('password');
        const passwordFeedback = document.getElementById('password-feedback');
        
        const originalUsername = "{{ $pelanggan->username }}";
        
        // Status Validasi
        let isUsernameValid = true; 
        let isPasswordValid = true; // Default true (karena opsional)

        function checkForm() {
            // Cek Input Wajib
            const requiredInputs = document.querySelectorAll('input[required], textarea[required], select[required]');
            let allFilled = true;
            requiredInputs.forEach(input => {
                if (!input.value.trim()) allFilled = false;
            });

            // Aktifkan Tombol jika Username OK, Password OK, dan Input Wajib Terisi
            if (isUsernameValid && isPasswordValid && allFilled) {
                btnSimpan.removeAttribute('disabled');
            } else {
                btnSimpan.setAttribute('disabled', 'true');
            }
        }

        // --- VALIDASI PASSWORD ---
        passwordInput.addEventListener('input', function() {
            const val = this.value;

            if (val.length === 0) {
                // Kosong = Valid (Tidak diubah)
                isPasswordValid = true;
                passwordFeedback.textContent = 'Kosongkan jika tidak ingin mengubah password.';
                passwordFeedback.className = 'block mt-1 text-xs text-gray-500';
                this.classList.remove('border-red-500', 'border-green-400');
            } else if (val.length < 6) {
                // Kurang dari 6 = Invalid
                isPasswordValid = false;
                passwordFeedback.textContent = 'Password minimal 6 karakter!';
                passwordFeedback.className = 'block mt-1 text-xs font-bold text-red-500';
                this.classList.add('border-red-500');
                this.classList.remove('border-green-400');
            } else {
                // Cukup = Valid
                isPasswordValid = true;
                passwordFeedback.textContent = 'Password valid';
                passwordFeedback.className = 'block mt-1 text-xs font-bold text-green-500';
                this.classList.remove('border-red-500');
                this.classList.add('border-green-400');
            }
            checkForm();
        });

        // --- VALIDASI USERNAME ---
        usernameInput.addEventListener('input', function() {
            const username = this.value.trim();
            
            if (username === originalUsername) {
                usernameFeedback.textContent = 'Username ini milik pengguna ini (Tidak berubah) ✅';
                usernameFeedback.className = 'block mt-1 text-sm font-bold text-gray-500';
                usernameInput.classList.remove('border-red-500');
                usernameInput.classList.add('border-green-400');
                isUsernameValid = true;
                checkForm();
                return;
            }

            if (username.length === 0) {
                isUsernameValid = false;
                checkForm();
                return;
            }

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
                    usernameFeedback.textContent = 'Username sudah terpakai';
                    usernameFeedback.className = 'block mt-1 text-sm font-bold text-red-600';
                    usernameInput.classList.add('border-red-500');
                    isUsernameValid = false;
                } else {
                    usernameFeedback.textContent = 'Username tersedia';
                    usernameFeedback.className = 'block mt-1 text-sm font-bold text-green-600';
                    usernameInput.classList.remove('border-red-500');
                    usernameInput.classList.add('border-green-400');
                    isUsernameValid = true;
                }
                checkForm();
            })
            .catch(err => console.error(err));
        });

        const inputs = document.querySelectorAll('input, textarea, select');
        inputs.forEach(input => {
            input.addEventListener('input', checkForm);
            input.addEventListener('change', checkForm);
        });
    });
</script>
@endsection