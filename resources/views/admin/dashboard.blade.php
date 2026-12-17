@extends('layouts.app')

@section('title', 'Dashboard Admin')
@section('description', 'Ringkasan statistik platform, kategori, wilayah aktif, dan moderasi BARANTAU.')

@section('content')
    @include('admin.partials.nav', [
        'title' => 'Dashboard Admin BARANTAU',
        'subtitle' => 'Pantau ringkasan pengguna, barang tayang, transaksi COD, kategori, dan wilayah aktif.',
    ])

    <!-- Kartu Statistik Utama -->
    <section class="admin-stats-grid" aria-label="Statistik Platform">
        <article class="admin-stat-card">
            <span class="admin-stat-label">Total Pengguna</span>
            <strong class="admin-stat-value">{{ number_format($totalPengguna, 0, ',', '.') }}</strong>
            <span class="admin-stat-meta">{{ $totalPenggunaAktif }} aktif &bull; {{ $totalPenggunaNonaktif }} nonaktif</span>
        </article>

        <article class="admin-stat-card">
            <span class="admin-stat-label">Barang Tersedia</span>
            <strong class="admin-stat-value">{{ number_format($totalBarangTersedia, 0, ',', '.') }}</strong>
            <span class="admin-stat-meta">Tayang di katalog publik</span>
        </article>

        <article class="admin-stat-card">
            <span class="admin-stat-label">Barang Terjual</span>
            <strong class="admin-stat-value">{{ number_format($totalBarangTerjual, 0, ',', '.') }}</strong>
            <span class="admin-stat-meta">Ditandai terjual oleh penjual</span>
        </article>

        <article class="admin-stat-card">
            <span class="admin-stat-label">Room Chat Aktif</span>
            <strong class="admin-stat-value">{{ number_format($totalRoomChat, 0, ',', '.') }}</strong>
            <span class="admin-stat-meta">{{ $totalKategori }} kategori &bull; {{ $jumlahLaporanMenunggu ?? 0 }} laporan menunggu</span>
        </article>
    </section>

    <!-- Grafik Diagram Statistik Platform -->
    @php
        $kategoriLabels = $topKategori->pluck('nama_kategori')->values()->all();
        $kategoriCounts = $topKategori->pluck('barang_count')->values()->all();
    @endphp
    <section class="admin-two-col-grid" style="margin-top: 1.5rem;" aria-label="Grafik Statistik Platform">
        <div class="admin-panel-card">
            <div class="admin-panel-card-head" style="flex-wrap: wrap; gap: 0.65rem;">
                <div>
                    <h2 class="admin-section-title">
                        Tren Aktivitas ({{ $pakaiRentangKalender ? $jumlahHariTerpilih . ' Hari Terpilih' : $durasiHari . ' Hari Terakhir' }})
                    </h2>
                    <span class="admin-compact-meta">
                        {{ \Carbon\Carbon::parse($tanggalMulaiIso)->translatedFormat('d M Y') }} &ndash; {{ \Carbon\Carbon::parse($tanggalSelesaiIso)->translatedFormat('d M Y') }}
                    </span>
                </div>

                <div class="admin-chart-controls">
                    <form method="GET" action="{{ route('admin.dashboard') }}" class="admin-chart-duration-form">
                        <select
                            name="durasi"
                            class="form-control admin-chart-input-sm"
                            aria-label="Pilih durasi cepat grafik"
                            onchange="this.form.submit()"
                        >
                            <option value="7" {{ ! $pakaiRentangKalender && $durasiHari === 7 ? 'selected' : '' }}>7 Hari</option>
                            <option value="14" {{ ! $pakaiRentangKalender && $durasiHari === 14 ? 'selected' : '' }}>14 Hari</option>
                            <option value="30" {{ ! $pakaiRentangKalender && $durasiHari === 30 ? 'selected' : '' }}>30 Hari</option>
                            <option value="90" {{ ! $pakaiRentangKalender && $durasiHari === 90 ? 'selected' : '' }}>90 Hari</option>
                        </select>
                    </form>

                    <form method="GET" action="{{ route('admin.dashboard') }}" class="admin-chart-calendar-form">
                        <input
                            type="date"
                            name="tanggal_mulai"
                            value="{{ $tanggalMulaiIso }}"
                            max="{{ $hariIniIso }}"
                            class="form-control admin-chart-input-sm"
                            aria-label="Tanggal mulai kalender"
                            required
                        >
                        <span class="admin-compact-meta">s/d</span>
                        <input
                            type="date"
                            name="tanggal_selesai"
                            value="{{ $tanggalSelesaiIso }}"
                            max="{{ $hariIniIso }}"
                            class="form-control admin-chart-input-sm"
                            aria-label="Tanggal selesai kalender"
                            required
                        >
                        <button type="submit" class="button-outline admin-btn-sm">Terapkan</button>
                    </form>
                </div>
            </div>
            <div class="admin-chart-box">
                <canvas id="chart-aktivitas-7-hari" aria-label="Grafik tren listing barang, barang terjual, room chat, dan akun baru"></canvas>
            </div>
        </div>

        <div class="admin-panel-card">
            <div class="admin-panel-card-head">
                <h2 class="admin-section-title">Distribusi Barang per Kategori</h2>
                <span class="admin-compact-meta">Top 5 Kategori</span>
            </div>
            <div class="admin-chart-box">
                <canvas id="chart-kategori-barang" aria-label="Diagram distribusi barang berdasarkan kategori"></canvas>
            </div>
        </div>
    </section>

    <!-- Ringkasan Kategori & Kecamatan Paling Aktif -->
    <section class="admin-two-col-grid" style="margin-top: 1.5rem;">
        <div class="admin-panel-card">
            <div class="admin-panel-card-head">
                <h2 class="admin-section-title">Kategori Terbanyak</h2>
                <a href="{{ route('admin.kategori.index') }}" class="admin-text-link">Kelola Kategori</a>
            </div>
            @if ($topKategori->isEmpty())
                <p class="helper-text">Belum ada data kategori.</p>
            @else
                <ul class="admin-ranking-list">
                    @foreach ($topKategori as $kat)
                        <li class="admin-ranking-item">
                            <span>{{ $kat->nama_kategori }}</span>
                            <strong>{{ $kat->barang_count }} barang</strong>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        <div class="admin-panel-card">
            <div class="admin-panel-card-head">
                <h2 class="admin-section-title">Kecamatan Paling Aktif</h2>
                <a href="{{ route('admin.wilayah.index') }}" class="admin-text-link">Kelola Wilayah</a>
            </div>
            @if ($topKecamatan->isEmpty())
                <p class="helper-text">Belum ada data kecamatan.</p>
            @else
                <ul class="admin-ranking-list">
                    @foreach ($topKecamatan as $kec)
                        <li class="admin-ranking-item">
                            <span>{{ $kec->labelLengkap() }}</span>
                            <strong>{{ $kec->barang_count }} barang</strong>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </section>

    <!-- Barang Terbaru & Pengguna Terbaru -->
    <section class="admin-two-col-grid" style="margin-top: 1.5rem;">
        <div class="admin-panel-card">
            <div class="admin-panel-card-head">
                <h2 class="admin-section-title">Listing Barang Terbaru</h2>
                <a href="{{ route('admin.barang.index') }}" class="admin-text-link">Moderasi Semua</a>
            </div>
            @if ($barangTerbaru->isEmpty())
                <p class="helper-text">Belum ada listing barang.</p>
            @else
                <div class="admin-list-stack">
                    @foreach ($barangTerbaru as $item)
                        <div class="admin-compact-row">
                            <div class="admin-compact-main">
                                <a href="{{ route('barang.show', $item) }}" class="admin-compact-title">
                                    {{ $item->nama_barang }}
                                </a>
                                <span class="admin-compact-meta">
                                    {{ $item->hargaRupiah() }} &bull;
                                    {{ $item->penjual?->name ?? 'Pengguna' }} &bull;
                                    {{ $item->kecamatan?->nama_wilayah ?? '-' }}
                                </span>
                            </div>
                            <span class="status-pill {{ $item->status === 'terjual' ? 'sold' : 'available' }}">
                                {{ $item->status === 'terjual' ? 'Terjual' : 'Tersedia' }}
                            </span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="admin-panel-card">
            <div class="admin-panel-card-head">
                <h2 class="admin-section-title">Pengguna Terbaru</h2>
                <a href="{{ route('admin.pengguna.index') }}" class="admin-text-link">Kelola Pengguna</a>
            </div>
            @if ($penggunaTerbaru->isEmpty())
                <p class="helper-text">Belum ada pengguna terdaftar.</p>
            @else
                <div class="admin-list-stack">
                    @foreach ($penggunaTerbaru as $usr)
                        <div class="admin-compact-row">
                            <div class="admin-compact-main">
                                <a href="{{ route('profil.show', $usr->username) }}" class="admin-compact-title">
                                    {{ $usr->name }} ({{ '@' . $usr->username }})
                                </a>
                                <span class="admin-compact-meta">
                                    {{ $usr->no_hp ?? '-' }} &bull; {{ $usr->barang_count }} barang
                                </span>
                            </div>
                            <span class="status-pill {{ $usr->isActive() ? 'available' : 'sold' }}">
                                {{ $usr->isActive() ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            if (typeof window.Chart === 'undefined') return;

            const rootStyles = getComputedStyle(document.documentElement);
            const textColor = rootStyles.getPropertyValue('--text').trim() || '#18130f';
            const mutedColor = rootStyles.getPropertyValue('--muted').trim() || '#6c635b';
            const borderColor = rootStyles.getPropertyValue('--border').trim() || 'rgba(24, 19, 15, 0.12)';
            const accentColor = rootStyles.getPropertyValue('--accent').trim() || '#d9541e';

            const aktivitasCanvas = document.getElementById('chart-aktivitas-7-hari');
            if (aktivitasCanvas) {
                new Chart(aktivitasCanvas, {
                    type: 'line',
                    data: {
                        labels: @json($labelGrafik),
                        datasets: [
                            {
                                label: 'Listing Baru',
                                data: @json($barangGrafik),
                                borderColor: accentColor,
                                backgroundColor: 'rgba(217, 84, 30, 0.14)',
                                borderWidth: 2.5,
                                tension: 0.35,
                                fill: true,
                                pointRadius: {{ $jumlahHariTerpilih > 14 ? 2 : 4 }},
                            },
                            {
                                label: 'Barang Terjual',
                                data: @json($barangTerjualGrafik),
                                borderColor: '#dc2626',
                                backgroundColor: 'rgba(220, 38, 38, 0.14)',
                                borderWidth: 2.5,
                                tension: 0.35,
                                fill: true,
                                pointRadius: {{ $jumlahHariTerpilih > 14 ? 2 : 4 }},
                            },
                            {
                                label: 'Room Chat Baru',
                                data: @json($chatGrafik),
                                borderColor: '#2b7a78',
                                backgroundColor: 'rgba(43, 122, 120, 0.10)',
                                borderWidth: 2.5,
                                tension: 0.35,
                                fill: true,
                                pointRadius: {{ $jumlahHariTerpilih > 14 ? 2 : 4 }},
                            },
                            {
                                label: 'Akun Baru',
                                data: @json($akunGrafik),
                                borderColor: '#9b5de5',
                                backgroundColor: 'rgba(155, 93, 229, 0.10)',
                                borderWidth: 2.5,
                                tension: 0.35,
                                fill: true,
                                pointRadius: {{ $jumlahHariTerpilih > 14 ? 2 : 4 }},
                            }
                        ]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                labels: { color: textColor, boxWidth: 12 }
                            }
                        },
                        scales: {
                            x: {
                                ticks: { color: mutedColor },
                                grid: { color: borderColor }
                            },
                            y: {
                                beginAtZero: true,
                                ticks: { color: mutedColor, precision: 0 },
                                grid: { color: borderColor }
                            }
                        }
                    }
                });
            }

            const kategoriCanvas = document.getElementById('chart-kategori-barang');
            if (kategoriCanvas) {
                new Chart(kategoriCanvas, {
                    type: 'doughnut',
                    data: {
                        labels: @json($kategoriLabels),
                        datasets: [{
                            data: @json($kategoriCounts),
                            backgroundColor: [
                                accentColor,
                                '#e08e45',
                                '#2b7a78',
                                '#5c6b73',
                                '#9b5de5'
                            ],
                            borderWidth: 2,
                            borderColor: rootStyles.getPropertyValue('--surface').trim() || '#ffffff',
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        cutout: '58%',
                        plugins: {
                            legend: {
                                position: 'bottom',
                                labels: { color: textColor, boxWidth: 12, padding: 14 }
                            }
                        }
                    }
                });
            }
        });
    </script>
@endsection
