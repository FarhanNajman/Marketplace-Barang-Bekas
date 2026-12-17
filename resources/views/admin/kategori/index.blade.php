@extends('layouts.app')

@section('title', 'Kelola Kategori - Admin')
@section('description', 'Tambah, ubah, dan hapus master kategori barang BARANTAU.')

@section('content')
    @include('admin.partials.nav', [
        'title' => 'Manajemen Master Kategori',
        'subtitle' => 'Tambah, ubah nama, atau hapus kategori barang (kategori yang masih digunakan barang tidak dapat dihapus).',
    ])

    <section class="admin-two-col-grid">
        <!-- Form Tambah Kategori -->
        <div class="admin-panel-card">
            <h2 class="admin-section-title" style="margin-bottom: 0.9rem;">Tambah Kategori Baru</h2>
            <form method="POST" action="{{ route('admin.kategori.store') }}" class="admin-form-stack">
                @csrf
                <div class="form-group">
                    <label for="input-nama-kategori-baru" class="form-label">Nama Kategori</label>
                    <input
                        type="text"
                        id="input-nama-kategori-baru"
                        name="nama_kategori"
                        class="form-control"
                        value="{{ old('nama_kategori') }}"
                        maxlength="100"
                        required
                    >
                </div>
                <button type="submit" class="btn">Simpan Kategori</button>
            </form>
        </div>

        <!-- Pencarian & Daftar Kategori -->
        <div class="admin-panel-card">
            <div class="admin-panel-card-head" style="margin-bottom: 1rem;">
                <h2 class="admin-section-title">Daftar Kategori ({{ $kategoriList->count() }})</h2>
                <form method="GET" action="{{ route('admin.kategori.index') }}" class="admin-inline-search">
                    <input
                        type="search"
                        name="q"
                        class="form-control"
                        value="{{ $kataKunci }}"
                        aria-label="Cari nama kategori"
                    >
                    <button type="submit" class="btn">Cari</button>
                    @if ($kataKunci !== '')
                        <a href="{{ route('admin.kategori.index') }}" class="button-outline">Reset</a>
                    @endif
                </form>
            </div>

            @if ($kategoriList->isEmpty())
                <p class="helper-text">Tidak ada kategori yang ditemukan.</p>
            @else
                <div class="admin-list-stack">
                    @foreach ($kategoriList as $kategori)
                        <div class="admin-crud-row">
                            <form method="POST" action="{{ route('admin.kategori.update', $kategori) }}" class="admin-inline-edit-form">
                                @csrf
                                @method('PUT')
                                <div class="admin-inline-edit-fields">
                                    <input
                                        type="text"
                                        name="nama_kategori"
                                        class="form-control"
                                        value="{{ $kategori->nama_kategori }}"
                                        maxlength="100"
                                        aria-label="Nama kategori {{ $kategori->nama_kategori }}"
                                        required
                                    >
                                    <span class="admin-count-badge">{{ $kategori->barang_count }} barang</span>
                                </div>
                                <div class="admin-row-actions">
                                    <button type="submit" class="button-outline admin-btn-sm">Simpan</button>
                                </div>
                            </form>

                            <form
                                method="POST"
                                action="{{ route('admin.kategori.destroy', $kategori) }}"
                                onsubmit="return confirm('Hapus kategori {{ addslashes($kategori->nama_kategori) }}?');"
                            >
                                @csrf
                                @method('DELETE')
                                <button
                                    type="submit"
                                    class="admin-btn-danger admin-btn-sm"
                                    {{ $kategori->barang_count > 0 ? 'disabled' : '' }}
                                    title="{{ $kategori->barang_count > 0 ? 'Masih digunakan oleh listing barang' : 'Hapus kategori' }}"
                                >
                                    Hapus
                                </button>
                            </form>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </section>
@endsection
