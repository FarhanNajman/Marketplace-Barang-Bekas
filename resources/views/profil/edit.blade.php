@extends('layouts.app')

@section('title', 'Edit Profil')
@section('description', 'Perbarui informasi profil, username, foto profil, dan bio Anda.')

@section('content')
    <div class="auth-wrapper" style="max-width: 680px;">
        <div class="auth-header">
            <h1>Edit Profil</h1>
            <p>Atur username, foto profil, dan bio yang akan ditampilkan pada halaman profil penjual Anda.</p>
        </div>

        <section class="card">
            <form method="POST" action="{{ route('profil.update') }}" enctype="multipart/form-data" id="form-edit-profil">
                @csrf
                @method('PUT')

                <div class="profile-edit-photo-row">
                    <div class="profile-avatar" style="width: 84px; height: 84px; font-size: 1.75rem;">
                        @if ($user->urlFotoProfil())
                            <img src="{{ $user->urlFotoProfil() }}" alt="Foto profil {{ $user->name }}">
                        @else
                            <span>{{ $user->inisial() }}</span>
                        @endif
                    </div>
                    <div style="flex: 1; min-width: 200px;">
                        <label for="foto_profil" style="display: block; font-size: 0.8rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.08em; margin-bottom: 0.45rem;">
                            Foto Profil
                        </label>
                        <div class="image-upload-box" data-image-upload-box>
                            <input
                                type="file"
                                id="foto_profil"
                                name="foto_profil"
                                class="image-upload-input"
                                accept="image/jpeg,image/png,image/webp"
                            >
                            <span class="image-upload-arrow" aria-hidden="true">
                                <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M12 4v13"/>
                                    <path d="m6 12 6 6 6-6"/>
                                </svg>
                            </span>
                            <span class="image-upload-title">Pilih Gambar</span>
                            <span class="image-upload-filename" data-upload-filename></span>
                        </div>
                        @error('foto_profil')
                            <span class="text-error" role="alert">{{ $message }}</span>
                        @enderror
                        <div class="helper-text">Format JPG, PNG, atau WEBP (Maksimal 2MB).</div>
                    </div>
                </div>

                <div class="form-group">
                    <label for="name">Nama Lengkap</label>
                    <input
                        type="text"
                        id="name"
                        name="name"
                        class="form-control"
                        value="{{ old('name', $user->name) }}"
                        required
                    >
                    @error('name')
                        <span class="text-error" role="alert">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="username">Username</label>
                    <input
                        type="text"
                        id="username"
                        name="username"
                        class="form-control"
                        value="{{ old('username', $user->username) }}"
                        required
                    >
                    @error('username')
                        <span class="text-error" role="alert">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="wilayah_id">Wilayah Domisili (Kabupaten / Kota)</label>
                    <select
                        id="wilayah_id"
                        name="wilayah_id"
                        class="form-control"
                        data-searchable-wilayah
                        data-wilayah-label="wilayah"
                    >
                        <option value="">Belum dipilih (tampilkan semua wilayah)</option>
                        @foreach (($wilayahKelompok ?? collect()) as $namaProvinsi => $daftarKab)
                            <optgroup label="{{ $namaProvinsi }}">
                                @foreach ($daftarKab as $kab)
                                    <option
                                        value="{{ $kab->id }}"
                                        data-provinsi="{{ $namaProvinsi }}"
                                        {{ (int) old('wilayah_id', $user->wilayah_id) === $kab->id ? 'selected' : '' }}
                                    >
                                        {{ $kab->nama_wilayah }}
                                    </option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                    @error('wilayah_id')
                        <span class="text-error" role="alert">{{ $message }}</span>
                    @enderror
                    <div class="helper-text">Ketik nama kota/kabupaten atau provinsi untuk mengubah wilayah prioritas katalog Anda.</div>
                </div>

                <div class="form-group">
                    <label for="bio">Bio Singkat</label>
                    <textarea
                        id="bio"
                        name="bio"
                        rows="4"
                        class="form-control"
                    >{{ old('bio', $user->bio) }}</textarea>
                    @error('bio')
                        <span class="text-error" role="alert">{{ $message }}</span>
                    @enderror
                    <div class="helper-text">Maksimal 500 karakter.</div>
                </div>

                <div style="display: flex; gap: 0.75rem; margin-top: 1.75rem;">
                    <button type="submit" class="btn" id="btn-simpan-profil" style="flex: 1;">
                        Simpan Perubahan
                    </button>
                    <a href="{{ route('profil.show', ['username' => $user->username]) }}" class="button-outline">
                        Batal
                    </a>
                </div>
            </form>
        </section>
    </div>
@endsection

