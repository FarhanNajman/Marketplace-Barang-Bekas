@extends('layouts.app')

@section('title', 'Kelola Pengguna - Admin')
@section('description', 'Lihat daftar pengguna, statistik listing, dan kelola status aktif atau nonaktif akun.')

@section('content')
    @include('admin.partials.nav', [
        'title' => 'Manajemen Pengguna',
        'subtitle' => 'Pantau akun terdaftar beserta jumlah listing dan nonaktifkan akun yang melakukan pelanggaran.',
    ])

    <section class="admin-panel-card">
        <form method="GET" action="{{ route('admin.pengguna.index') }}" class="admin-filter-bar" style="grid-template-columns: 2fr 1fr auto;">
            <div class="form-group">
                <label for="admin-user-q" class="form-label">Cari Nama, Username, No HP, atau Email</label>
                <input
                    type="search"
                    id="admin-user-q"
                    name="q"
                    class="form-control"
                    value="{{ $kataKunci }}"
                >
            </div>

            <div class="form-group">
                <label for="admin-user-status" class="form-label">Status Akun</label>
                <select id="admin-user-status" name="status" class="form-control">
                    <option value="">Semua Status</option>
                    <option value="aktif" {{ $statusFilter === 'aktif' ? 'selected' : '' }}>Aktif</option>
                    <option value="nonaktif" {{ $statusFilter === 'nonaktif' ? 'selected' : '' }}>Nonaktif / Diblokir</option>
                </select>
            </div>

            <div class="admin-filter-actions">
                <button type="submit" class="btn">Filter</button>
                @if ($kataKunci !== '' || $statusFilter !== '')
                    <a href="{{ route('admin.pengguna.index') }}" class="button-outline">Reset</a>
                @endif
            </div>
        </form>

        @if ($daftarPengguna->isEmpty())
            <p class="helper-text" style="margin-top: 1rem;">Tidak ada pengguna yang cocok.</p>
        @else
            <div class="admin-list-stack" style="margin-top: 1.15rem;">
                @foreach ($daftarPengguna as $usr)
                    <article class="admin-user-row">
                        <div class="admin-user-identity">
                            <div class="admin-user-avatar">
                                @if ($usr->urlFotoProfil())
                                    <img src="{{ $usr->urlFotoProfil() }}" alt="{{ $usr->name }}">
                                @else
                                    <span>{{ $usr->inisial() }}</span>
                                @endif
                            </div>

                            <div class="admin-compact-main">
                                <div class="admin-barang-title-line">
                                    <a href="{{ route('profil.show', $usr->username) }}" class="admin-compact-title">
                                        {{ $usr->name }} ({{ '@' . $usr->username }})
                                    </a>
                                    @if ($usr->isAdmin())
                                        <span class="admin-role-badge">Admin</span>
                                    @endif
                                    <span class="status-pill {{ $usr->isActive() ? 'available' : 'sold' }}">
                                        {{ $usr->isActive() ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </div>
                                <p class="admin-compact-meta">
                                    No. HP: {{ $usr->no_hp ?? '-' }}
                                    @if ($usr->email)
                                        &bull; Email: {{ $usr->email }}
                                    @endif
                                </p>
                                <p class="admin-compact-meta">
                                    Total Listing: <strong>{{ $usr->barang_count }}</strong> ({{ $usr->barang_tersedia_count }} tersedia)
                                    &bull; Bergabung {{ $usr->created_at?->format('d M Y') ?? '-' }}
                                </p>
                            </div>
                        </div>

                        <div class="admin-row-actions">
                            <a href="{{ route('profil.show', $usr->username) }}" class="button-outline admin-btn-sm">
                                Profil
                            </a>
                            @if (! $usr->isAdmin() && (int) $usr->id !== (int) auth()->id())
                                <form
                                    method="POST"
                                    action="{{ route('admin.pengguna.toggle-status', $usr) }}"
                                    onsubmit="return confirm('{{ $usr->isActive() ? 'Nonaktifkan akun @' . addslashes($usr->username) . '?' : 'Aktifkan kembali akun @' . addslashes($usr->username) . '?' }}');"
                                >
                                    @csrf
                                    @method('PATCH')
                                    <button
                                        type="submit"
                                        class="{{ $usr->isActive() ? 'admin-btn-danger' : 'btn' }} admin-btn-sm"
                                    >
                                        {{ $usr->isActive() ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>
                                </form>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>

            <div class="pagination-wrapper" style="margin-top: 1.25rem;">
                {{ $daftarPengguna->links() }}
            </div>
        @endif
    </section>
@endsection
