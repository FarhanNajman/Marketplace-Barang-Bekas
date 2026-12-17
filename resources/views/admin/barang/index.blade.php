@extends('layouts.app')

@section('title', 'Moderasi Barang - Admin')
@section('description', 'Moderasi seluruh listing barang bekas di platform BARANTAU.')

@section('content')
    @include('admin.partials.nav', [
        'title' => 'Moderasi Listing Barang',
        'subtitle' => 'Tinjau semua listing dari seluruh penjual dan turunkan (take down) iklan yang melanggar aturan.',
    ])

    <section class="admin-panel-card">
        <form method="GET" action="{{ route('admin.barang.index') }}" class="admin-filter-bar">
            <div class="form-group">
                <label for="admin-barang-q" class="form-label">Cari Barang / Penjual</label>
                <input
                    type="search"
                    id="admin-barang-q"
                    name="q"
                    class="form-control"
                    value="{{ $kataKunci }}"
                >
            </div>

            <div class="form-group">
                <label for="admin-barang-status" class="form-label">Status</label>
                <select id="admin-barang-status" name="status" class="form-control">
                    <option value="">Semua Status</option>
                    <option value="tersedia" {{ $statusFilter === 'tersedia' ? 'selected' : '' }}>Tersedia</option>
                    <option value="terjual" {{ $statusFilter === 'terjual' ? 'selected' : '' }}>Terjual</option>
                </select>
            </div>

            <div class="form-group">
                <label for="admin-barang-kategori" class="form-label">Kategori</label>
                <select id="admin-barang-kategori" name="kategori_id" class="form-control">
                    <option value="">Semua Kategori</option>
                    @foreach ($kategoriList as $kat)
                        <option value="{{ $kat->id }}" {{ (int) $kategoriId === $kat->id ? 'selected' : '' }}>
                            {{ $kat->nama_kategori }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="form-group">
                <label for="admin-barang-kecamatan" class="form-label">Kecamatan</label>
                <select id="admin-barang-kecamatan" name="kecamatan_id" class="form-control">
                    <option value="">Semua Kecamatan</option>
                    @foreach ($kecamatanList as $kec)
                        <option value="{{ $kec->id }}" {{ (int) $kecamatanId === $kec->id ? 'selected' : '' }}>
                            {{ $kec->labelLengkap() }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="admin-filter-actions">
                <button type="submit" class="btn">Terapkan</button>
                @if ($kataKunci !== '' || $statusFilter !== '' || !empty($kategoriId) || !empty($kecamatanId))
                    <a href="{{ route('admin.barang.index') }}" class="button-outline">Reset</a>
                @endif
            </div>
        </form>

        @if ($daftarBarang->isEmpty())
            <p class="helper-text" style="margin-top: 1rem;">Tidak ada listing barang yang sesuai filter.</p>
        @else
            <div class="admin-list-stack" style="margin-top: 1.15rem;">
                @foreach ($daftarBarang as $barang)
                    <article class="admin-barang-row">
                        <a href="{{ route('barang.show', $barang) }}" class="admin-barang-thumb">
                            @if ($barang->urlFotoUtama())
                                <img src="{{ $barang->urlFotoUtama() }}" alt="{{ $barang->nama_barang }}">
                            @else
                                <span>Tanpa Foto</span>
                            @endif
                        </a>

                        <div class="admin-barang-info">
                            <div class="admin-barang-title-line">
                                <a href="{{ route('barang.show', $barang) }}" class="admin-compact-title">
                                    {{ $barang->nama_barang }}
                                </a>
                                <span class="status-pill {{ $barang->status === 'terjual' ? 'sold' : 'available' }}">
                                    {{ $barang->status === 'terjual' ? 'Terjual' : 'Tersedia' }}
                                </span>
                            </div>
                            <p class="admin-barang-price">{{ $barang->hargaRupiah() }}</p>
                            <p class="admin-compact-meta">
                                Penjual:
                                @if ($barang->penjual)
                                    <a href="{{ route('profil.show', $barang->penjual->username) }}" style="text-decoration: underline;">
                                        {{ $barang->penjual->name }} ({{ '@' . $barang->penjual->username }})
                                    </a>
                                @else
                                    -
                                @endif
                                &bull; {{ $barang->kategori?->nama_kategori ?? 'Umum' }}
                                &bull; {{ $barang->kecamatan?->labelLengkap() ?? '-' }}
                            </p>
                        </div>

                        <div class="admin-row-actions">
                            <a href="{{ route('barang.show', $barang) }}" class="button-outline admin-btn-sm">
                                Detail
                            </a>
                            <form
                                method="POST"
                                action="{{ route('admin.barang.destroy', $barang) }}"
                                onsubmit="return confirm('Turunkan listing {{ addslashes($barang->nama_barang) }} dari katalog BARANTAU?');"
                            >
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="admin-btn-danger admin-btn-sm">
                                    Take Down
                                </button>
                            </form>
                        </div>
                    </article>
                @endforeach
            </div>

            <div class="pagination-wrapper" style="margin-top: 1.25rem;">
                {{ $daftarBarang->links() }}
            </div>
        @endif
    </section>
@endsection
