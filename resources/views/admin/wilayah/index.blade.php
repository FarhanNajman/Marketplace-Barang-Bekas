@extends('layouts.app')

@section('title', 'Kelola Wilayah & Koordinat - Admin')
@section('description', 'Kelola master wilayah Provinsi, Kabupaten/Kota, Kecamatan, dan koordinat perkiraan peta COD.')

@section('content')
    @include('admin.partials.nav', [
        'title' => 'Manajemen Master Wilayah & Titik Peta',
        'subtitle' => 'Kelola data bertingkat Provinsi, Kabupaten/Kota, dan Kecamatan beserta perkiraan koordinat latitude/longitude.',
    ])

    <!-- Form Tambah Wilayah Baru -->
    <section class="admin-panel-card" style="margin-bottom: 1.5rem;">
        <h2 class="admin-section-title" style="margin-bottom: 0.9rem;">Tambah Wilayah Baru</h2>
        <form method="POST" action="{{ route('admin.wilayah.store') }}" class="admin-wilayah-create-grid" id="form-tambah-wilayah">
            @csrf
            <div class="form-group">
                <label for="tambah-jenis-wilayah" class="form-label">Tingkat Wilayah</label>
                <select id="tambah-jenis-wilayah" name="jenis_wilayah" class="form-control" required onchange="syncWilayahParentSelect()">
                    <option value="provinsi" {{ old('jenis_wilayah') === 'provinsi' ? 'selected' : '' }}>Provinsi</option>
                    <option value="kabupaten_kota" {{ old('jenis_wilayah') === 'kabupaten_kota' ? 'selected' : '' }}>Kabupaten / Kota</option>
                    <option value="kecamatan" {{ old('jenis_wilayah', 'kecamatan') === 'kecamatan' ? 'selected' : '' }}>Kecamatan</option>
                </select>
            </div>

            <div class="form-group" id="wrap-induk-wilayah">
                <label for="tambah-id-induk" class="form-label">Wilayah Induk</label>
                <select id="tambah-id-induk" name="id_induk" class="form-control">
                    <option value="">Pilih Wilayah Induk</option>
                    @foreach ($provinsiList as $prov)
                        <option value="{{ $prov->id }}" data-parent-type="provinsi" {{ (int) old('id_induk') === $prov->id ? 'selected' : '' }}>
                            [Provinsi] {{ $prov->nama_wilayah }}
                        </option>
                    @endforeach
                    @foreach ($kabupatenList as $kab)
                        <option value="{{ $kab->id }}" data-parent-type="kabupaten_kota" {{ (int) old('id_induk') === $kab->id ? 'selected' : '' }}>
                            [Kab/Kota] {{ $kab->nama_wilayah }} ({{ $kab->induk?->nama_wilayah ?? '-' }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="form-group">
                <label for="tambah-nama-wilayah" class="form-label">Nama Wilayah</label>
                <input
                    type="text"
                    id="tambah-nama-wilayah"
                    name="nama_wilayah"
                    class="form-control"
                    value="{{ old('nama_wilayah') }}"
                    maxlength="100"
                    required
                >
            </div>

            <div class="form-group">
                <label for="tambah-latitude" class="form-label">Latitude (Opsional)</label>
                <input
                    type="number"
                    step="0.0000001"
                    id="tambah-latitude"
                    name="latitude"
                    class="form-control"
                    value="{{ old('latitude') }}"
                >
            </div>

            <div class="form-group">
                <label for="tambah-longitude" class="form-label">Longitude (Opsional)</label>
                <input
                    type="number"
                    step="0.0000001"
                    id="tambah-longitude"
                    name="longitude"
                    class="form-control"
                    value="{{ old('longitude') }}"
                >
            </div>

            <div class="form-group" style="display: flex; align-items: flex-end;">
                <button type="submit" class="btn" style="width: 100%;">Tambah Wilayah</button>
            </div>
        </form>
    </section>

    <!-- Filter & Daftar Wilayah -->
    <section class="admin-panel-card">
        <div class="admin-panel-card-head" style="margin-bottom: 1rem; flex-wrap: wrap; gap: 0.75rem;">
            <h2 class="admin-section-title">Daftar Wilayah ({{ $wilayahList->total() }})</h2>

            <form method="GET" action="{{ route('admin.wilayah.index') }}" class="admin-inline-search" style="flex-wrap: wrap;">
                <select name="jenis" class="form-control" aria-label="Filter tingkat wilayah">
                    <option value="">Semua Tingkat</option>
                    <option value="provinsi" {{ $jenisFilter === 'provinsi' ? 'selected' : '' }}>Provinsi</option>
                    <option value="kabupaten_kota" {{ $jenisFilter === 'kabupaten_kota' ? 'selected' : '' }}>Kabupaten / Kota</option>
                    <option value="kecamatan" {{ $jenisFilter === 'kecamatan' ? 'selected' : '' }}>Kecamatan</option>
                </select>
                <input
                    type="search"
                    name="q"
                    class="form-control"
                    value="{{ $kataKunci }}"
                    aria-label="Cari nama wilayah"
                >
                <button type="submit" class="btn">Filter</button>
                @if ($kataKunci !== '' || $jenisFilter !== '')
                    <a href="{{ route('admin.wilayah.index') }}" class="button-outline">Reset</a>
                @endif
            </form>
        </div>

        @if ($wilayahList->isEmpty())
            <p class="helper-text">Tidak ada data wilayah yang cocok.</p>
        @else
            <div class="admin-list-stack">
                @foreach ($wilayahList as $wil)
                    <div class="admin-wilayah-row">
                        <form method="POST" action="{{ route('admin.wilayah.update', $wil) }}" class="admin-wilayah-edit-form">
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="q" value="{{ $kataKunci }}">
                            <input type="hidden" name="jenis" value="{{ $jenisFilter }}">
                            <input type="hidden" name="page" value="{{ $wilayahList->currentPage() }}">

                            <div class="admin-wilayah-meta-col">
                                <span class="admin-role-badge">
                                    {{ $wil->jenis_wilayah === 'kabupaten_kota' ? 'Kab/Kota' : ucfirst($wil->jenis_wilayah) }}
                                </span>
                                <span class="admin-compact-meta">
                                    @if ($wil->jenis_wilayah === 'kecamatan')
                                        Induk: {{ $wil->induk?->nama_wilayah ?? '-' }}, {{ $wil->induk?->induk?->nama_wilayah ?? '-' }}
                                    @elseif ($wil->jenis_wilayah === 'kabupaten_kota')
                                        Induk: {{ $wil->induk?->nama_wilayah ?? '-' }}
                                    @else
                                        Tingkat Provinsi
                                    @endif
                                </span>
                                <span class="admin-compact-meta">
                                    {{ $wil->sub_wilayah_count }} sub-wilayah &bull; {{ $wil->barang_count }} barang
                                </span>
                            </div>

                            <div class="admin-wilayah-inputs-col">
                                <div class="form-group">
                                    <label class="form-label" style="font-size: 0.72rem;">Nama Wilayah</label>
                                    <input
                                        type="text"
                                        name="nama_wilayah"
                                        class="form-control"
                                        value="{{ $wil->nama_wilayah }}"
                                        maxlength="100"
                                        required
                                    >
                                </div>
                                <div class="form-group">
                                    <label class="form-label" style="font-size: 0.72rem;">Latitude</label>
                                    <input
                                        type="number"
                                        step="0.0000001"
                                        name="latitude"
                                        class="form-control"
                                        value="{{ $wil->latitude }}"
                                    >
                                </div>
                                <div class="form-group">
                                    <label class="form-label" style="font-size: 0.72rem;">Longitude</label>
                                    <input
                                        type="number"
                                        step="0.0000001"
                                        name="longitude"
                                        class="form-control"
                                        value="{{ $wil->longitude }}"
                                    >
                                </div>
                            </div>

                            <div class="admin-row-actions">
                                <button type="submit" class="button-outline admin-btn-sm">Simpan</button>
                            </div>
                        </form>

                        <form
                            method="POST"
                            action="{{ route('admin.wilayah.destroy', $wil) }}"
                            onsubmit="return confirm('Hapus wilayah {{ addslashes($wil->nama_wilayah) }}?');"
                        >
                            @csrf
                            @method('DELETE')
                            <button
                                type="submit"
                                class="admin-btn-danger admin-btn-sm"
                                {{ ($wil->sub_wilayah_count > 0 || $wil->barang_count > 0) ? 'disabled' : '' }}
                            >
                                Hapus
                            </button>
                        </form>
                    </div>
                @endforeach
            </div>

            <div class="pagination-wrapper" style="margin-top: 1.25rem;">
                {{ $wilayahList->links() }}
            </div>
        @endif
    </section>

    <script>
        function syncWilayahParentSelect() {
            const jenisSelect = document.getElementById('tambah-jenis-wilayah');
            const indukSelect = document.getElementById('tambah-id-induk');
            const wrapInduk = document.getElementById('wrap-induk-wilayah');
            if (!jenisSelect || !indukSelect || !wrapInduk) return;

            const jenis = jenisSelect.value;
            if (jenis === 'provinsi') {
                indukSelect.value = '';
                indukSelect.disabled = true;
                wrapInduk.style.opacity = '0.55';
                return;
            }

            indukSelect.disabled = false;
            wrapInduk.style.opacity = '1';
            const neededParentType = jenis === 'kabupaten_kota' ? 'provinsi' : 'kabupaten_kota';

            Array.from(indukSelect.options).forEach(function (opt) {
                if (!opt.value) return;
                const match = opt.getAttribute('data-parent-type') === neededParentType;
                opt.hidden = !match;
                opt.disabled = !match;
            });

            const selectedOpt = indukSelect.options[indukSelect.selectedIndex];
            if (selectedOpt && selectedOpt.value && selectedOpt.disabled) {
                indukSelect.value = '';
            }
        }

        document.addEventListener('DOMContentLoaded', syncWilayahParentSelect);
    </script>
@endsection
