@extends('layouts.app')

@section('title', 'Laporan Iklan - Admin')
@section('description', 'Tinjau dan tindak lanjuti laporan postingan barang dari pengguna BARANTAU.')

@section('content')
    @include('admin.partials.nav', [
        'title' => 'Laporan Iklan Pengguna',
        'subtitle' => 'Tinjau postingan yang dilaporkan pengguna berdasarkan alasan pelaporan, lalu turunkan iklan atau abaikan laporan.',
    ])

    <section class="admin-panel-card">
        <form method="GET" action="{{ route('admin.laporan.index') }}" class="admin-filter-bar" style="grid-template-columns: 1.5fr 1fr 1fr auto;">
            <div class="form-group">
                <label for="admin-laporan-q" class="form-label">Cari Barang, Pelapor, atau Keterangan</label>
                <input
                    type="search"
                    id="admin-laporan-q"
                    name="q"
                    class="form-control"
                    value="{{ $kataKunci }}"
                >
            </div>

            <div class="form-group">
                <label for="admin-laporan-alasan" class="form-label">Alasan Laporan</label>
                <select id="admin-laporan-alasan" name="alasan" class="form-control">
                    <option value="">Semua Alasan</option>
                    @foreach ($daftarAlasan as $kodeAlasan => $labelAlasan)
                        <option value="{{ $kodeAlasan }}" {{ $alasanFilter === $kodeAlasan ? 'selected' : '' }}>
                            {{ $labelAlasan }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="form-group">
                <label for="admin-laporan-status" class="form-label">Status Tinjauan</label>
                <select id="admin-laporan-status" name="status" class="form-control">
                    <option value="">Semua Status</option>
                    <option value="menunggu" {{ $statusFilter === 'menunggu' ? 'selected' : '' }}>Menunggu ({{ $jumlahMenunggu }})</option>
                    <option value="ditindaklanjuti" {{ $statusFilter === 'ditindaklanjuti' ? 'selected' : '' }}>Ditindaklanjuti</option>
                    <option value="diabaikan" {{ $statusFilter === 'diabaikan' ? 'selected' : '' }}>Diabaikan</option>
                </select>
            </div>

            <div class="admin-filter-actions">
                <button type="submit" class="btn">Filter</button>
                @if ($kataKunci !== '' || $statusFilter !== '' || $alasanFilter !== '')
                    <a href="{{ route('admin.laporan.index') }}" class="button-outline">Reset</a>
                @endif
            </div>
        </form>

        @if ($daftarLaporan->isEmpty())
            <p class="helper-text" style="margin-top: 1rem;">Belum ada laporan iklan yang sesuai filter.</p>
        @else
            <div class="admin-list-stack" style="margin-top: 1.15rem;">
                @foreach ($daftarLaporan as $laporan)
                    @php
                        $barang = $laporan->barang;
                        $sudahDihapus = $barang && $barang->trashed();
                    @endphp
                    <article class="admin-laporan-card">
                        <div class="admin-laporan-top">
                            <div class="admin-barang-title-line">
                                <span class="admin-role-badge">{{ $laporan->labelAlasan() }}</span>
                                <span class="status-pill {{ $laporan->status === 'menunggu' ? 'sold' : 'available' }}">
                                    {{ $laporan->labelStatus() }}
                                </span>
                                @if ($sudahDihapus)
                                    <span class="status-pill sold">Iklan Sudah Diturunkan</span>
                                @endif
                            </div>
                            <time class="admin-compact-meta" datetime="{{ $laporan->created_at?->toIso8601String() }}">
                                Dilaporkan {{ $laporan->created_at?->format('d M Y, H:i') }}
                            </time>
                        </div>

                        <div class="admin-laporan-body">
                            @if ($barang)
                                <div class="admin-laporan-barang-info">
                                    <strong>
                                        @if (! $sudahDihapus)
                                            <a href="{{ route('barang.show', $barang) }}" class="admin-compact-title">
                                                {{ $barang->nama_barang }}
                                            </a>
                                        @else
                                            {{ $barang->nama_barang }}
                                        @endif
                                    </strong>
                                    <span class="admin-compact-meta">
                                        {{ $barang->hargaRupiah() }} &bull;
                                        Penjual: {{ $barang->penjual?->name ?? 'Pengguna' }} ({{ '@' . ($barang->penjual?->username ?? '-') }})
                                    </span>
                                </div>
                            @endif

                            <p class="admin-compact-meta">
                                Pelapor: <strong>{{ $laporan->pelapor?->name ?? 'Pengguna' }}</strong> ({{ '@' . ($laporan->pelapor?->username ?? '-') }})
                            </p>

                            @if ($laporan->keterangan)
                                <p class="admin-laporan-note">
                                    "{{ $laporan->keterangan }}"
                                </p>
                            @endif

                            @if ($laporan->catatan_admin)
                                <p class="admin-compact-meta">
                                    Catatan Admin: <strong>{{ $laporan->catatan_admin }}</strong>
                                    @if ($laporan->penangan)
                                        ({{ $laporan->penangan->name }}, {{ $laporan->ditangani_pada?->format('d M Y H:i') }})
                                    @endif
                                </p>
                            @endif
                        </div>

                        @if ($laporan->status === 'menunggu')
                            <div class="admin-laporan-actions">
                                @if ($barang && ! $sudahDihapus)
                                    <a href="{{ route('barang.show', $barang) }}" class="button-outline admin-btn-sm">
                                        Lihat Iklan
                                    </a>
                                @endif

                                <form
                                    method="POST"
                                    action="{{ route('admin.laporan.abaikan', $laporan) }}"
                                    onsubmit="return confirm('Abaikan laporan ini dan biarkan iklan tetap tayang?');"
                                >
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="button-outline admin-btn-sm">
                                        Abaikan Laporan
                                    </button>
                                </form>

                                <form
                                    method="POST"
                                    action="{{ route('admin.laporan.tindaklanjuti', $laporan) }}"
                                    onsubmit="return confirm('Turunkan (take down) listing ini dan tandai laporan ditindaklanjuti?');"
                                >
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="admin-btn-danger admin-btn-sm">
                                        Turunkan Iklan
                                    </button>
                                </form>
                            </div>
                        @endif
                    </article>
                @endforeach
            </div>

            <div class="pagination-wrapper" style="margin-top: 1.25rem;">
                {{ $daftarLaporan->links() }}
            </div>
        @endif
    </section>

    <!-- Daftar Laporan Pesan Chat -->
    <section class="admin-panel-card" style="margin-top: 1.5rem;">
        <div class="admin-panel-card-head" style="margin-bottom: 1rem;">
            <h2 class="admin-section-title">Laporan Pesan Chat ({{ $jumlahLaporanPesanMenunggu ?? 0 }} menunggu)</h2>
        </div>

        @if (($daftarLaporanPesan ?? collect())->isEmpty())
            <p class="helper-text">Belum ada laporan pesan chat dari pengguna.</p>
        @else
            <div class="admin-list-stack">
                @foreach ($daftarLaporanPesan as $lp)
                    <article class="admin-laporan-card">
                        <div class="admin-laporan-top">
                            <div class="admin-barang-title-line">
                                <span class="admin-role-badge">{{ $lp->labelAlasan() }}</span>
                                <span class="status-pill {{ $lp->status === 'menunggu' ? 'sold' : 'available' }}">
                                    {{ $lp->labelStatus() }}
                                </span>
                            </div>
                            <time class="admin-compact-meta" datetime="{{ $lp->created_at?->toIso8601String() }}">
                                Dilaporkan {{ $lp->created_at?->format('d M Y, H:i') }}
                            </time>
                        </div>

                        <div class="admin-laporan-body">
                            <p class="admin-compact-meta">
                                Terlapor: <strong>{{ $lp->terlapor?->name ?? 'Pengguna' }}</strong> ({{ '@' . ($lp->terlapor?->username ?? '-') }})
                                &bull; Pelapor: <strong>{{ $lp->pelapor?->name ?? 'Pengguna' }}</strong> ({{ '@' . ($lp->pelapor?->username ?? '-') }})
                            </p>
                            @if ($lp->cuplikan_pesan)
                                <p class="admin-laporan-note">
                                    Isi Pesan: "{{ $lp->cuplikan_pesan }}"
                                </p>
                            @endif
                            @if ($lp->keterangan)
                                <p class="admin-compact-meta">
                                    Keterangan Pelapor: {{ $lp->keterangan }}
                                </p>
                            @endif
                        </div>

                        @if ($lp->status === 'menunggu')
                            <div class="admin-laporan-actions">
                                <form method="POST" action="{{ route('admin.laporan-pesan.abaikan', $lp) }}" onsubmit="return confirm('Abaikan laporan pesan ini?');">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="button-outline admin-btn-sm">Abaikan</button>
                                </form>

                                <form method="POST" action="{{ route('admin.laporan-pesan.tindaklanjuti', $lp) }}" onsubmit="return confirm('Nonaktifkan akun pengirim pesan ini?');">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="admin-btn-danger admin-btn-sm">Nonaktifkan Pengirim</button>
                                </form>
                            </div>
                        @endif
                    </article>
                @endforeach
            </div>
        @endif
    </section>
@endsection
