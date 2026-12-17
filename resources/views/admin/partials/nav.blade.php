<div class="admin-shell-header">
    <div class="admin-shell-title-row">
        <div>
            <h1 class="admin-page-title">{{ $title ?? 'Panel Admin BARANTAU' }}</h1>
            @if (!empty($subtitle))
                <p class="admin-page-subtitle">{{ $subtitle }}</p>
            @endif
        </div>
        <a href="{{ route('beranda') }}" class="button-outline admin-back-catalog-btn">
            Lihat Katalog Publik
        </a>
    </div>

    <nav class="admin-tabs-nav" aria-label="Navigasi Panel Admin">
        <a href="{{ route('admin.dashboard') }}" class="admin-tab-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
            Dashboard
        </a>
        <a href="{{ route('admin.kategori.index') }}" class="admin-tab-link {{ request()->routeIs('admin.kategori.*') ? 'active' : '' }}">
            Kategori
        </a>
        <a href="{{ route('admin.wilayah.index') }}" class="admin-tab-link {{ request()->routeIs('admin.wilayah.*') ? 'active' : '' }}">
            Wilayah &amp; Koordinat
        </a>
        <a href="{{ route('admin.barang.index') }}" class="admin-tab-link {{ request()->routeIs('admin.barang.*') ? 'active' : '' }}">
            Moderasi Barang
        </a>
        @php
            $adminPendingReportsCount = \App\Models\LaporanBarang::where('status', 'menunggu')->count()
                + \App\Models\LaporanPesan::where('status', 'menunggu')->count();
        @endphp
        <a href="{{ route('admin.laporan.index') }}" class="admin-tab-link {{ request()->routeIs('admin.laporan.*') ? 'active' : '' }}">
            <span>Laporan Iklan</span>
            @if ($adminPendingReportsCount > 0)
                <span class="chat-unread-pill" style="margin-left: 0.4rem;">{{ $adminPendingReportsCount }}</span>
            @endif
        </a>
        <a href="{{ route('admin.pengguna.index') }}" class="admin-tab-link {{ request()->routeIs('admin.pengguna.*') ? 'active' : '' }}">
            Pengguna
        </a>
    </nav>
</div>

@if (session('status'))
    <div class="alert alert-success" role="status">
        {{ session('status') }}
    </div>
@endif

@if (session('error'))
    <div class="alert alert-error" role="alert">
        {{ session('error') }}
    </div>
@endif

@if ($errors->any())
    <div class="alert alert-error" role="alert">
        <ul style="margin: 0; padding-left: 1.15rem;">
            @foreach ($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
@endif
