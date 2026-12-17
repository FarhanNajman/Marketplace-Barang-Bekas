@extends('layouts.app')

@php
    $barang = $roomChat->barang;
    $userId = (int) auth()->id();
    $namaLawan = $lawanBicara?->name ?? 'Pengguna';
    $usernameLawan = $lawanBicara?->username;
    $isBarangTerjual = $barang && $barang->status === 'terjual';
@endphp

@section('title', 'Chat dengan ' . $namaLawan . ($barang ? ' — ' . $barang->nama_barang : ''))
@section('description', 'Percakapan koordinasi COD mengenai ' . ($barang?->nama_barang ?? 'barang') . ' di BARANTAU.')
@section('custom_back_bar', '1')

{{-- Kosongkan header utama karena Room Chat tampil full atas-bawah dengan navbar khusus di dalam kartu --}}
@section('chat_room_header')
@endsection

@section('fullbleed')
    <div class="chat-fullscreen-backdrop" id="chat-fullscreen-backdrop">
        <div class="chat-widget-card chat-widget-fullscreen">
            <!-- Navbar Khusus Room Chat: Tombol Kembali, Logo BARANTAU, & Listing Terkait -->
            <div class="chat-widget-topbar">
                <div class="chat-navbar-left">
                    <a
                        href="{{ route('chat.index') }}"
                        data-fallback="{{ route('chat.index') }}"
                        onclick="return goBackBarantau(event, this)"
                        class="btn-back-barantau chat-widget-back-btn"
                        id="btn-kembali-room-chat"
                        aria-label="Kembali ke daftar chat"
                        title="Kembali"
                    >
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M19 12H5M12 19l-7-7 7-7"/>
                        </svg>
                    </a>

                    <a href="{{ route('beranda') }}" class="brand-logo chat-navbar-brand" id="nav-brand-chat" title="Ke Katalog BARANTAU" aria-label="BARANTAU - Ke Halaman Katalog">
                        <img
                            src="{{ asset('Assets/LOGO/LOGO BARANTAU V1 RMV.png') }}"
                            alt="Logo BARANTAU"
                            class="brand-logo-img logo-light"
                        >
                        <img
                            src="{{ asset('Assets/LOGO/LOGO BARANTAU V2 RMV.png') }}"
                            alt="Logo BARANTAU"
                            class="brand-logo-img logo-dark"
                        >
                        <span class="brand-wordmark" aria-hidden="true">BA<span class="brand-r">R</span><span class="brand-after-r">ANTAU</span></span>
                    </a>
                </div>

                @if ($barang)
                    <a
                        href="{{ route('barang.show', $barang) }}"
                        class="chat-navbar-item-summary chat-widget-item-pill"
                        id="link-ringkasan-barang-chat"
                        title="Lihat halaman detail {{ $barang->nama_barang }}"
                        aria-label="Lihat detail barang {{ $barang->nama_barang }}"
                    >
                        <div class="chat-navbar-item-photo">
                            @if ($barang->urlFotoUtama())
                                <img src="{{ $barang->urlFotoUtama() }}" alt="{{ $barang->nama_barang }}">
                            @else
                                <span>Foto</span>
                            @endif
                        </div>
                        <div class="chat-navbar-item-text">
                            <span class="chat-navbar-item-name">{{ $barang->nama_barang }}</span>
                            <span class="chat-navbar-item-meta">
                                <strong>{{ $barang->hargaRupiah() }}</strong>
                                @if ($isBarangTerjual)
                                    <span class="card-status-tag sold" style="padding: 0.1rem 0.45rem; font-size: 0.65rem;">Terjual</span>
                                @endif
                            </span>
                        </div>
                        <span class="chat-navbar-item-arrow" aria-hidden="true">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M5 12h14M13 6l6 6-6 6"/>
                            </svg>
                        </span>
                    </a>
                @endif
            </div>

            <!-- Header Widget Chat Bertema BARANTAU -->
            <div class="chat-widget-header">
                <div class="chat-widget-partner">
                    <div class="chat-widget-avatar">
                        @if ($lawanBicara && $lawanBicara->urlFotoProfil())
                            <img src="{{ $lawanBicara->urlFotoProfil() }}" alt="Foto profil {{ $lawanBicara->username }}">
                        @else
                            <span>{{ $lawanBicara ? $lawanBicara->inisial() : 'U' }}</span>
                        @endif
                    </div>
                    <div class="chat-widget-partner-meta">
                        <h1 class="chat-widget-name">{{ $namaLawan }}</h1>
                        <p class="chat-widget-subtitle">
                            {{ $peranLawanBicara }}
                            @if ($usernameLawan)
                                &bull; {{ '@' . $usernameLawan }}
                            @endif
                            @if ($barang && $barang->kecamatan)
                                &bull; Kec. {{ $barang->kecamatan->nama_wilayah }}
                            @endif
                        </p>
                    </div>
                </div>

                <div class="chat-widget-menu-wrap" id="chat-widget-menu-wrap">
                    <button
                        type="button"
                        class="chat-widget-menu-btn"
                        id="btn-chat-widget-menu"
                        aria-haspopup="true"
                        aria-expanded="false"
                        aria-controls="chat-widget-menu-dropdown"
                        aria-label="Menu pintasan room chat"
                        onclick="toggleChatWidgetMenu(event)"
                    >
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                            <circle cx="12" cy="5" r="2"/>
                            <circle cx="12" cy="12" r="2"/>
                            <circle cx="12" cy="19" r="2"/>
                        </svg>
                    </button>
                    <div class="chat-widget-menu-dropdown" id="chat-widget-menu-dropdown" role="menu">
                        <a href="{{ route('chat.index') }}" class="chat-widget-menu-item" role="menuitem">
                            Semua Daftar Chat
                        </a>
                        @if ($usernameLawan)
                            <a href="{{ route('profil.show', ['username' => $usernameLawan]) }}" class="chat-widget-menu-item" role="menuitem">
                                Profil {{ $peranLawanBicara }}
                            </a>
                        @endif
                        @if ($barang)
                            <a href="{{ route('barang.show', $barang) }}" class="chat-widget-menu-item" role="menuitem">
                                Detail Barang Terkait
                            </a>
                        @endif
                    </div>
                </div>
            </div>

            @if (session('status'))
                <div class="alert alert-success" role="status" id="alert-status" style="margin: 0.65rem 1rem 0;">
                    {{ session('status') }}
                </div>
            @endif

            @if (session('error'))
                <div class="alert alert-error" role="alert" id="alert-error" style="margin: 0.65rem 1rem 0;">
                    {{ session('error') }}
                </div>
            @endif

            <!-- Panduan Singkat Transaksi COD -->
            <div class="chat-cod-banner chat-widget-cod-banner" role="note">
                <strong>Koordinasi COD Aman:</strong> Sepakati titik temu di tempat publik area kecamatan dan cek barang sebelum membayar di tempat.
            </div>

            <!-- Area Riwayat Pesan (Mengisi Ruang Vertikal Atas ke Bawah) -->
            <div class="chat-messages-container chat-widget-messages" id="chat-messages-box" aria-live="polite">
                @if ($daftarPesan->isEmpty())
                    <div class="chat-empty-conversation">
                        <p style="font-weight: 700; color: var(--text); font-size: 0.96rem;">
                            Belum ada pesan di room chat ini.
                        </p>
                        <p style="margin-top: 0.35rem; font-size: 0.84rem; color: var(--muted);">
                            Kirim pesan pertama Anda di bawah untuk menanyakan detail barang atau menyepakati jadwal serta lokasi COD.
                        </p>
                    </div>
                @else
                    @foreach ($daftarPesan as $pesan)
                        @php
                            $milikSendiri = (int) $pesan->pengirim_id === $userId;
                            $namaPengirim = $milikSendiri
                                ? auth()->user()->name
                                : ($pesan->pengirim?->name ?? 'Pengguna');
                        @endphp
                        <div
                            class="chat-bubble-row {{ $milikSendiri ? 'is-mine' : 'is-theirs' }}"
                            id="pesan-{{ $pesan->id }}"
                            data-msg-id="{{ $pesan->id }}"
                            data-is-mine="{{ $milikSendiri ? '1' : '0' }}"
                            data-is-read="{{ $pesan->dibaca_pada ? '1' : '0' }}"
                            data-sender-name="{{ $namaPengirim }}"
                            data-msg-preview="{{ \Illuminate\Support\Str::limit($pesan->cuplikanRingkas(), 80) }}"
                            data-msg-text="{{ (string) $pesan->isi_pesan }}"
                        >
                            <div class="chat-bubble-stack">
                                @if (! $milikSendiri)
                                    <span class="chat-bubble-sender">{{ $namaPengirim }}</span>
                                @endif
                                <div class="chat-bubble">
                                    @if ($pesan->replyTo)
                                        <button
                                            type="button"
                                            class="chat-bubble-reply-quote"
                                            onclick="scrollToChatMessage({{ $pesan->replyTo->id }})"
                                        >
                                            <span class="chat-reply-quote-author">{{ $pesan->replyTo->pengirim?->name ?? 'Pengguna' }}</span>
                                            <span class="chat-reply-quote-text">{{ \Illuminate\Support\Str::limit($pesan->replyTo->cuplikanRingkas(), 80) }}</span>
                                        </button>
                                    @endif
                                    @if ($pesan->urlLampiran())
                                        <div class="chat-bubble-media">
                                            @if ($pesan->lampiran_tipe === 'video')
                                                <video class="chat-bubble-media-video" controls playsinline preload="metadata">
                                                    <source src="{{ $pesan->urlLampiran() }}">
                                                </video>
                                            @else
                                                <a href="{{ $pesan->urlLampiran() }}" target="_blank" rel="noopener noreferrer" class="chat-bubble-media-link" title="Buka gambar ukuran penuh">
                                                    <img src="{{ $pesan->urlLampiran() }}" alt="Lampiran gambar chat" class="chat-bubble-media-img">
                                                </a>
                                            @endif
                                        </div>
                                    @endif
                                    @if (trim((string) $pesan->isi_pesan) !== '')
                                        {{-- formatPesanHtml() meng-escape seluruh teks terlebih dahulu lalu menautkan URL http/https secara aman --}}
                                        <div class="chat-bubble-text">{!! $pesan->formatPesanHtml() !!}</div>
                                    @endif
                                </div>
                                <div class="chat-bubble-meta-footer">
                                    <time class="chat-bubble-time" datetime="{{ $pesan->created_at?->toIso8601String() }}">
                                        {{ $pesan->created_at?->format('H:i') }}
                                    </time>
                                    @if ($milikSendiri)
                                        <span
                                            class="chat-bubble-status {{ $pesan->dibaca_pada ? 'is-read' : '' }}"
                                            title="{{ $pesan->dibaca_pada ? 'Dibaca' : 'Terkirim' }}"
                                            aria-label="{{ $pesan->dibaca_pada ? 'Dibaca' : 'Terkirim' }}"
                                        >
                                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <path d="M18 6 7 17l-5-5"/>
                                                <path d="m22 10-7.5 7.5L13 16"/>
                                            </svg>
                                        </span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                @endif
            </div>

            <!-- Form Kirim Pesan (Teks, Link, Emoji, Gambar & Video) -->
            <form method="POST" action="{{ route('chat.pesan.store', $roomChat->id) }}" enctype="multipart/form-data" class="chat-compose-form chat-widget-composer" id="form-kirim-pesan">
                @csrf
                <input type="hidden" name="chat_actor_token" value="{{ $chatActorToken ?? '' }}">
                <input type="hidden" name="reply_to_id" id="input-reply-to-id" value="">

                <div class="chat-reply-preview-bar" id="chat-reply-preview-bar" style="display: none;">
                    <div class="chat-reply-preview-content">
                        <strong id="chat-reply-preview-author"></strong>
                        <span id="chat-reply-preview-text"></span>
                    </div>
                    <button type="button" class="chat-attachment-remove-btn" onclick="clearChatReply()" aria-label="Batalkan balasan">&times;</button>
                </div>

                <div class="chat-attachment-preview-bar" id="chat-attachment-preview-bar" style="display: none;">
                    <span class="chat-attachment-preview-name" id="chat-attachment-preview-name"></span>
                    <button type="button" class="chat-attachment-remove-btn" onclick="clearChatAttachment()" aria-label="Hapus lampiran">&times;</button>
                </div>

                <div class="chat-compose-box">
                    <div class="chat-emoji-popover" id="chat-emoji-popover" role="dialog" aria-label="Pilih emoji">
                        @foreach (['😊', '😂', '👍', '🙏', '🤝', '👌', '😅', '🙌', '❤️', '🔥', '✅', '📍', '🕒', '📦', '💸', '💬'] as $emojiItem)
                            <button type="button" class="chat-emoji-item" onclick="insertChatEmoji('{{ $emojiItem }}')">{{ $emojiItem }}</button>
                        @endforeach
                    </div>

                    <label for="isi_pesan" class="sr-only">
                        Tulis pesan untuk {{ $namaLawan }}
                    </label>
                    <textarea
                        id="isi_pesan"
                        name="isi_pesan"
                        rows="2"
                        maxlength="1000"
                        class="chat-compose-input-clean"
                        aria-label="Tulis pesan untuk {{ $namaLawan }}"
                    >{{ old('isi_pesan') }}</textarea>

                    <div class="chat-compose-box-footer">
                        <div class="chat-compose-tools">
                            <button
                                type="button"
                                class="chat-compose-tool-btn"
                                id="btn-chat-emoji"
                                onclick="toggleChatEmojiPopover(event)"
                                aria-label="Sisipkan emoji"
                                title="Sisipkan emoji"
                            >
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <circle cx="12" cy="12" r="10"/>
                                    <path d="M8 14s1.5 2 4 2 4-2 4-2"/>
                                    <line x1="9" y1="9" x2="9.01" y2="9"/>
                                    <line x1="15" y1="9" x2="15.01" y2="9"/>
                                </svg>
                            </button>

                            <label
                                for="input-chat-lampiran"
                                class="chat-compose-tool-btn"
                                title="Kirim gambar atau video"
                                aria-label="Kirim gambar atau video"
                            >
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <rect x="3" y="3" width="18" height="18" rx="2" ry="2"/>
                                    <circle cx="8.5" cy="8.5" r="1.5"/>
                                    <polyline points="21 15 16 10 5 21"/>
                                </svg>
                            </label>
                            <input
                                type="file"
                                id="input-chat-lampiran"
                                name="lampiran"
                                accept="image/jpeg,image/png,image/webp,image/gif,video/mp4,video/webm,video/quicktime"
                                hidden
                            >

                            <span class="chat-compose-hint">Tulis pesan untuk {{ $namaLawan }}</span>
                        </div>

                        <button type="submit" class="chat-compose-send-circle" id="btn-kirim-pesan" aria-label="Kirim pesan" title="Kirim pesan">
                            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M12 19V5"/>
                                <path d="m5 12 7-7 7 7"/>
                            </svg>
                        </button>
                    </div>
                </div>
                @error('isi_pesan')
                    <span class="text-error" role="alert" style="display: block; margin-top: 0.4rem;">{{ $message }}</span>
                @enderror
                @error('lampiran')
                    <span class="text-error" role="alert" style="display: block; margin-top: 0.4rem;">{{ $message }}</span>
                @enderror
                <span class="text-error" id="chat-ajax-error" role="alert" style="display: none; margin-top: 0.4rem;"></span>
            </form>
        </div>
    </div>

    <!-- Menu Konteks Kustom Pesan (Klik Kanan Laptop / Tahan Lama HP) -->
    <div class="chat-context-menu" id="chat-message-context-menu" role="menu" aria-label="Opsi pesan">
        <button type="button" class="chat-context-menu-item" id="ctx-action-reply" role="menuitem">
            <span>Balas Pesan</span>
        </button>
        <button type="button" class="chat-context-menu-item" id="ctx-action-copy" role="menuitem">
            <span>Salin Teks</span>
        </button>
        <button type="button" class="chat-context-menu-item is-danger" id="ctx-action-delete-me" role="menuitem">
            <span>Hapus untuk Saya</span>
        </button>
        <button type="button" class="chat-context-menu-item is-danger" id="ctx-action-delete-all" role="menuitem">
            <span>Hapus untuk Semua</span>
        </button>
        <button type="button" class="chat-context-menu-item is-danger" id="ctx-action-report" role="menuitem">
            <span>Laporkan Pesan</span>
        </button>
    </div>

    <!-- Modal Laporkan Pesan -->
    <div
        class="report-modal-backdrop"
        id="modal-laporan-pesan"
        role="dialog"
        aria-modal="true"
        aria-labelledby="heading-modal-laporan-pesan"
        onclick="if (event.target === this) closeReportMessageModal()"
    >
        <div class="report-modal-card">
            <div class="report-modal-header">
                <h2 id="heading-modal-laporan-pesan" class="report-modal-title">Laporkan Pesan</h2>
                <button type="button" class="report-modal-close" onclick="closeReportMessageModal()" aria-label="Tutup form laporan pesan">&times;</button>
            </div>
            <p class="report-modal-desc" id="report-pesan-preview-desc"></p>

            <form id="form-laporan-pesan" class="report-modal-form">
                <input type="hidden" id="report-pesan-id" value="">
                <div class="report-reasons-list" role="radiogroup" aria-label="Alasan laporan pesan">
                    @foreach (\App\Models\LaporanPesan::DAFTAR_ALASAN as $kode => $label)
                        <label class="report-reason-option">
                            <input type="radio" name="alasan_pesan" value="{{ $kode }}" {{ $kode === 'penipuan_transfer' ? 'checked' : '' }} required>
                            <span>{{ $label }}</span>
                        </label>
                    @endforeach
                </div>

                <div class="form-group" style="margin-top: 0.9rem;">
                    <label for="report-pesan-keterangan" class="form-label">Keterangan Tambahan (Opsional)</label>
                    <textarea id="report-pesan-keterangan" rows="3" maxlength="500" class="form-control"></textarea>
                </div>

                <span class="text-error" id="report-pesan-error" role="alert" style="display: none; margin-top: 0.5rem;"></span>

                <div class="report-modal-actions">
                    <button type="button" class="button-outline" onclick="closeReportMessageModal()">Batal</button>
                    <button type="submit" class="btn" id="btn-submit-laporan-pesan">Kirim Laporan</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function toggleChatWidgetMenu(event) {
            if (event) event.stopPropagation();
            const menu = document.getElementById('chat-widget-menu-dropdown');
            const btn = document.getElementById('btn-chat-widget-menu');
            if (!menu || !btn) return;
            const isOpen = menu.classList.toggle('open');
            btn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        }

        function toggleChatEmojiPopover(event) {
            if (event) event.stopPropagation();
            const pop = document.getElementById('chat-emoji-popover');
            if (!pop) return;
            pop.classList.toggle('open');
        }

        function insertChatEmoji(emojiChar) {
            const textarea = document.getElementById('isi_pesan');
            if (!textarea) return;
            const start = textarea.selectionStart || textarea.value.length;
            const end = textarea.selectionEnd || textarea.value.length;
            const before = textarea.value.slice(0, start);
            const after = textarea.value.slice(end);
            textarea.value = before + emojiChar + after;
            const nextPos = start + emojiChar.length;
            textarea.focus();
            textarea.setSelectionRange(nextPos, nextPos);
        }

        function clearChatReply() {
            const input = document.getElementById('input-reply-to-id');
            const bar = document.getElementById('chat-reply-preview-bar');
            const authorEl = document.getElementById('chat-reply-preview-author');
            const textEl = document.getElementById('chat-reply-preview-text');
            if (input) input.value = '';
            if (authorEl) authorEl.textContent = '';
            if (textEl) textEl.textContent = '';
            if (bar) bar.style.display = 'none';
        }

        function setChatReply(msgId, senderName, previewText) {
            const input = document.getElementById('input-reply-to-id');
            const bar = document.getElementById('chat-reply-preview-bar');
            const authorEl = document.getElementById('chat-reply-preview-author');
            const textEl = document.getElementById('chat-reply-preview-text');
            const textarea = document.getElementById('isi_pesan');
            if (!input || !bar || !authorEl || !textEl) return;
            input.value = String(msgId);
            authorEl.textContent = 'Membalas ' + senderName;
            textEl.textContent = previewText || '[Lampiran]';
            bar.style.display = 'flex';
            if (textarea) textarea.focus();
        }

        function scrollToChatMessage(msgId) {
            const target = document.getElementById('pesan-' + msgId);
            if (!target) return;
            target.scrollIntoView({ behavior: 'smooth', block: 'center' });
            target.classList.add('is-highlighted');
            setTimeout(function () {
                target.classList.remove('is-highlighted');
            }, 1600);
        }

        function closeReportMessageModal() {
            const modal = document.getElementById('modal-laporan-pesan');
            if (modal) modal.classList.remove('open');
        }

        function clearChatAttachment() {
            const fileInput = document.getElementById('input-chat-lampiran');
            const previewBar = document.getElementById('chat-attachment-preview-bar');
            const previewName = document.getElementById('chat-attachment-preview-name');
            if (fileInput) fileInput.value = '';
            if (previewName) previewName.textContent = '';
            if (previewBar) previewBar.style.display = 'none';
        }

        document.addEventListener('click', function (event) {
            const wrap = document.getElementById('chat-widget-menu-wrap');
            const menu = document.getElementById('chat-widget-menu-dropdown');
            const btn = document.getElementById('btn-chat-widget-menu');
            if (wrap && menu && !wrap.contains(event.target)) {
                menu.classList.remove('open');
                if (btn) btn.setAttribute('aria-expanded', 'false');
            }

            const emojiPop = document.getElementById('chat-emoji-popover');
            const emojiBtn = document.getElementById('btn-chat-emoji');
            if (emojiPop && emojiBtn && !emojiPop.contains(event.target) && !emojiBtn.contains(event.target)) {
                emojiPop.classList.remove('open');
            }
        });

        window.barantauActiveRoomChatId = {{ (int) $roomChat->id }};
        window.barantauEchoReadyQueue = window.barantauEchoReadyQueue || [];

        document.addEventListener('DOMContentLoaded', function () {
            const roomChatId = {{ (int) $roomChat->id }};
            const currentUserId = {{ (int) auth()->id() }};
            const currentUserName = @json(auth()->user()->name);
            const chatActorToken = @json($chatActorToken ?? '');
            const markReadUrl = @json(route('chat.baca', $roomChat->id));
            const incrementalMessagesUrl = @json(route('chat.pesan.baru', $roomChat->id));
            let highestMessageId = {{ (int) ($daftarPesan->last()?->id ?? 0) }};
            const box = document.getElementById('chat-messages-box');
            const form = document.getElementById('form-kirim-pesan');
            const textarea = document.getElementById('isi_pesan');
            const fileInput = document.getElementById('input-chat-lampiran');
            const previewBar = document.getElementById('chat-attachment-preview-bar');
            const previewName = document.getElementById('chat-attachment-preview-name');
            const submitBtn = document.getElementById('btn-kirim-pesan');
            const errorEl = document.getElementById('chat-ajax-error');
            const csrfMeta = document.querySelector('meta[name="csrf-token"]');
            const csrfToken = csrfMeta ? csrfMeta.getAttribute('content') : '';

            if (fileInput && previewBar && previewName) {
                fileInput.addEventListener('change', function () {
                    const selectedFile = fileInput.files && fileInput.files[0];
                    if (selectedFile) {
                        const sizeMb = (selectedFile.size / (1024 * 1024)).toFixed(2);
                        previewName.textContent = selectedFile.name + ' (' + sizeMb + ' MB)';
                        previewBar.style.display = 'flex';
                    } else {
                        clearChatAttachment();
                    }
                });
            }

            /**
             * Render teks pesan secara aman (anti-XSS) dengan mengubah URL http/https menjadi tautan yang dapat diklik.
             */
            function renderSafeChatTextWithLinks(container, rawText) {
                const text = String(rawText || '');
                const urlRegex = /\bhttps?:\/\/[^\s<>"']+/gi;
                let lastIndex = 0;
                let match;

                while ((match = urlRegex.exec(text)) !== null) {
                    if (match.index > lastIndex) {
                        container.appendChild(document.createTextNode(text.slice(lastIndex, match.index)));
                    }

                    const rawUrl = match[0];
                    const cleanUrl = rawUrl.replace(/[.,;!?\)]+$/, '');
                    const trailing = rawUrl.slice(cleanUrl.length);

                    const linkEl = document.createElement('a');
                    linkEl.href = cleanUrl;
                    linkEl.target = '_blank';
                    linkEl.rel = 'noopener noreferrer nofollow';
                    linkEl.className = 'chat-bubble-link';
                    linkEl.textContent = cleanUrl;
                    container.appendChild(linkEl);

                    if (trailing) {
                        container.appendChild(document.createTextNode(trailing));
                    }

                    lastIndex = urlRegex.lastIndex;
                }

                if (lastIndex < text.length) {
                    container.appendChild(document.createTextNode(text.slice(lastIndex)));
                }
            }

            function scrollChatToBottom() {
                if (box) {
                    box.scrollTop = box.scrollHeight;
                }
            }

            scrollChatToBottom();

            /**
             * Tambahkan bubble pesan baru ke area percakapan secara aman (tanpa duplikasi & tanpa menjalankan HTML/script).
             */
            function appendChatMessageBubble(msg, isMine) {
                if (!box || !msg || !msg.id) return;

                const msgId = Number(msg.id);
                if (msgId > highestMessageId) {
                    highestMessageId = msgId;
                }

                // Cegah pesan tampil dua kali pada pengirim maupun penerima
                const existingBubble = document.getElementById('pesan-' + msgId);
                if (existingBubble) {
                    return;
                }

                const emptyState = box.querySelector('.chat-empty-conversation');
                if (emptyState) {
                    emptyState.remove();
                }

                const row = document.createElement('div');
                row.className = 'chat-bubble-row ' + (isMine ? 'is-mine' : 'is-theirs');
                row.id = 'pesan-' + msgId;
                row.dataset.msgId = String(msgId);
                row.dataset.isMine = isMine ? '1' : '0';
                row.dataset.isRead = msg.dibaca ? '1' : '0';
                row.dataset.senderName = isMine ? currentUserName : (msg.pengirim_nama || 'Pengguna');
                row.dataset.msgPreview = (msg.isi_pesan && String(msg.isi_pesan).trim() !== '')
                    ? String(msg.isi_pesan).trim().slice(0, 80)
                    : (msg.lampiran_tipe === 'video' ? '[Mengirim Video]' : '[Mengirim Gambar]');
                row.dataset.msgText = String(msg.isi_pesan || '');

                const stack = document.createElement('div');
                stack.className = 'chat-bubble-stack';

                if (!isMine) {
                    const sender = document.createElement('span');
                    sender.className = 'chat-bubble-sender';
                    sender.textContent = msg.pengirim_nama || 'Pengguna';
                    stack.appendChild(sender);
                }

                const bubble = document.createElement('div');
                bubble.className = 'chat-bubble';

                if (msg.reply_to && msg.reply_to.id) {
                    const quoteBtn = document.createElement('button');
                    quoteBtn.type = 'button';
                    quoteBtn.className = 'chat-bubble-reply-quote';
                    quoteBtn.onclick = function () {
                        scrollToChatMessage(msg.reply_to.id);
                    };

                    const quoteAuthor = document.createElement('span');
                    quoteAuthor.className = 'chat-reply-quote-author';
                    quoteAuthor.textContent = msg.reply_to.pengirim_nama || 'Pengguna';

                    const quoteText = document.createElement('span');
                    quoteText.className = 'chat-reply-quote-text';
                    quoteText.textContent = msg.reply_to.cuplikan || '';

                    quoteBtn.appendChild(quoteAuthor);
                    quoteBtn.appendChild(quoteText);
                    bubble.appendChild(quoteBtn);
                }

                if (msg.lampiran_url) {
                    const mediaWrap = document.createElement('div');
                    mediaWrap.className = 'chat-bubble-media';

                    if (msg.lampiran_tipe === 'video') {
                        const videoEl = document.createElement('video');
                        videoEl.className = 'chat-bubble-media-video';
                        videoEl.controls = true;
                        videoEl.playsInline = true;
                        videoEl.preload = 'metadata';

                        const sourceEl = document.createElement('source');
                        sourceEl.src = msg.lampiran_url;
                        videoEl.appendChild(sourceEl);
                        mediaWrap.appendChild(videoEl);
                    } else {
                        const imgLink = document.createElement('a');
                        imgLink.href = msg.lampiran_url;
                        imgLink.target = '_blank';
                        imgLink.rel = 'noopener noreferrer';
                        imgLink.className = 'chat-bubble-media-link';

                        const imgEl = document.createElement('img');
                        imgEl.src = msg.lampiran_url;
                        imgEl.alt = 'Lampiran gambar chat';
                        imgEl.className = 'chat-bubble-media-img';
                        imgLink.appendChild(imgEl);
                        mediaWrap.appendChild(imgLink);
                    }

                    bubble.appendChild(mediaWrap);
                }

                if (msg.isi_pesan && String(msg.isi_pesan).trim() !== '') {
                    const textEl = document.createElement('div');
                    textEl.className = 'chat-bubble-text';
                    renderSafeChatTextWithLinks(textEl, msg.isi_pesan);
                    bubble.appendChild(textEl);
                }

                const footerMeta = document.createElement('div');
                footerMeta.className = 'chat-bubble-meta-footer';

                const timeEl = document.createElement('time');
                timeEl.className = 'chat-bubble-time';
                if (msg.created_at_iso) {
                    timeEl.setAttribute('datetime', msg.created_at_iso);
                    const dt = new Date(msg.created_at_iso);
                    if (!Number.isNaN(dt.getTime())) {
                        timeEl.textContent = dt.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', hour12: false }).replace('.', ':');
                    } else {
                        timeEl.textContent = msg.waktu_format || 'Baru saja';
                    }
                } else {
                    timeEl.textContent = msg.waktu_format || 'Baru saja';
                }
                footerMeta.appendChild(timeEl);

                if (isMine) {
                    const statusEl = document.createElement('span');
                    statusEl.className = 'chat-bubble-status' + (msg.dibaca ? ' is-read' : '');
                    statusEl.title = msg.dibaca ? 'Dibaca' : 'Terkirim';
                    statusEl.setAttribute('aria-label', msg.dibaca ? 'Dibaca' : 'Terkirim');
                    statusEl.innerHTML = '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 7 17l-5-5"/><path d="m22 10-7.5 7.5L13 16"/></svg>';
                    footerMeta.appendChild(statusEl);
                }

                stack.appendChild(bubble);
                stack.appendChild(footerMeta);
                row.appendChild(stack);
                box.appendChild(row);
                scrollChatToBottom();
            }

            // Kirim pesan via AJAX agar pesan langsung tampil tanpa reload halaman
            if (form && textarea && submitBtn) {
                let isSending = false;

                textarea.addEventListener('keydown', function (e) {
                    if (e.key === 'Enter' && !e.shiftKey) {
                        e.preventDefault();
                        form.requestSubmit ? form.requestSubmit() : form.dispatchEvent(new Event('submit', { cancelable: true }));
                    }
                });

                form.addEventListener('submit', async function (e) {
                    e.preventDefault();
                    if (isSending) return;

                    const text = textarea.value.trim();
                    const hasFile = Boolean(fileInput && fileInput.files && fileInput.files.length > 0);
                    if (!text && !hasFile) {
                        if (errorEl) {
                            errorEl.textContent = 'Tulis pesan atau pilih gambar/video terlebih dahulu.';
                            errorEl.style.display = 'block';
                        }
                        return;
                    }

                    if (errorEl) {
                        errorEl.textContent = '';
                        errorEl.style.display = 'none';
                    }

                    isSending = true;
                    submitBtn.disabled = true;

                    try {
                        const socketId = (window.Echo && typeof window.Echo.socketId === 'function')
                            ? (window.Echo.socketId() || '')
                            : '';

                        const formData = new FormData(form);
                        const response = await fetch(form.action, {
                            method: 'POST',
                            headers: {
                                'Accept': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                                'X-CSRF-TOKEN': csrfToken,
                                'X-Socket-ID': socketId,
                            },
                            body: formData,
                        });

                        const data = await response.json().catch(function () { return null; });

                        if (!response.ok || !data || !data.pesan) {
                            const errMsg = (data && data.errors && data.errors.isi_pesan && data.errors.isi_pesan[0])
                                || (data && data.message)
                                || 'Gagal mengirim pesan. Silakan coba lagi.';
                            if (errorEl) {
                                errorEl.textContent = errMsg;
                                errorEl.style.display = 'block';
                            }
                            return;
                        }

                        textarea.value = '';
                        clearChatAttachment();
                        clearChatReply();
                        const emojiPop = document.getElementById('chat-emoji-popover');
                        if (emojiPop) emojiPop.classList.remove('open');
                        appendChatMessageBubble(data.pesan, true);
                    } catch (err) {
                        form.submit();
                    } finally {
                        isSending = false;
                        submitBtn.disabled = false;
                        textarea.focus();
                    }
                });
            }

            // Fungsi berlangganan ke private channel room-chat.{id} melalui Laravel Echo & Reverb
            function subscribeToRoomEcho(echoInstance) {
                if (!echoInstance || typeof echoInstance.private !== 'function') return;

                echoInstance.private('room-chat.' + roomChatId)
                    .listen('.PesanChatTerkirim', function (payload) {
                        if (!payload || Number(payload.room_chat_id) !== roomChatId) {
                            return;
                        }

                        const isMine = Number(payload.pengirim_id) === currentUserId;
                        appendChatMessageBubble(payload, isMine);

                        // Jika pesan berasal dari lawan bicara saat room sedang dibuka, tandai sudah dibaca & perbarui badge
                        if (!isMine && markReadUrl) {
                            fetch(markReadUrl, {
                                method: 'POST',
                                headers: {
                                    'Accept': 'application/json',
                                    'X-Requested-With': 'XMLHttpRequest',
                                    'X-CSRF-TOKEN': csrfToken,
                                    'X-Chat-Actor-Token': chatActorToken,
                                },
                            })
                                .then(function (res) { return res.ok ? res.json() : null; })
                                .then(function (data) {
                                    if (data && typeof data.unread_count !== 'undefined' && typeof window.updateBarantauUnreadBadges === 'function') {
                                        window.updateBarantauUnreadBadges(data.unread_count);
                                    }
                                })
                                .catch(function () {});
                        }
                    })
                    .listen('.PesanChatDihapus', function (payload) {
                        if (!payload || Number(payload.room_chat_id) !== roomChatId) return;
                        const targetRow = document.getElementById('pesan-' + Number(payload.id));
                        if (targetRow) {
                            targetRow.remove();
                        }
                    });
            }

            if (window.Echo && typeof window.Echo.private === 'function') {
                subscribeToRoomEcho(window.Echo);
            } else {
                window.barantauEchoReadyQueue.push(subscribeToRoomEcho);
            }

            // Sinkronisasi inkremental otomatis (memastikan pesan baru & status "Dibaca" tetap muncul real-time
            // meskipun koneksi WebSocket terputus atau terhambat ekstensi browser, tanpa pernah menduplikasi pesan)
            let isCheckingNew = false;
            setInterval(function () {
                if (document.hidden || isCheckingNew || !incrementalMessagesUrl) return;
                isCheckingNew = true;

                fetch(incrementalMessagesUrl + '?after_id=' + encodeURIComponent(highestMessageId), {
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-Chat-Actor-Token': chatActorToken,
                    },
                })
                    .then(function (res) { return res.ok ? res.json() : null; })
                    .then(function (data) {
                        if (!data) return;

                        if (Array.isArray(data.pesan) && data.pesan.length > 0) {
                            data.pesan.forEach(function (msg) {
                                const isMine = Number(msg.pengirim_id) === currentUserId;
                                appendChatMessageBubble(msg, isMine);
                            });
                        }

                        if (Array.isArray(data.read_message_ids)) {
                            data.read_message_ids.forEach(function (readId) {
                                const rowEl = document.getElementById('pesan-' + readId);
                                if (rowEl) {
                                    rowEl.dataset.isRead = '1';
                                    const statusEl = rowEl.querySelector('.chat-bubble-status');
                                    if (statusEl) {
                                        statusEl.classList.add('is-read');
                                        statusEl.title = 'Dibaca';
                                        statusEl.setAttribute('aria-label', 'Dibaca');
                                    }
                                }
                            });
                        }

                        if (typeof data.unread_count !== 'undefined' && typeof window.updateBarantauUnreadBadges === 'function') {
                            window.updateBarantauUnreadBadges(data.unread_count);
                        }
                    })
                    .catch(function () {})
                    .finally(function () {
                        isCheckingNew = false;
                    });
            }, 2000);

            // Menu Konteks Kustom pada Bubble Pesan (Klik Kanan Laptop / Tahan Lama HP)
            const contextMenu = document.getElementById('chat-message-context-menu');
            const ctxReplyBtn = document.getElementById('ctx-action-reply');
            const ctxCopyBtn = document.getElementById('ctx-action-copy');
            const ctxDeleteMeBtn = document.getElementById('ctx-action-delete-me');
            const ctxDeleteAllBtn = document.getElementById('ctx-action-delete-all');
            const ctxReportBtn = document.getElementById('ctx-action-report');
            const deleteBaseUrl = @json(url('/chat/' . $roomChat->id . '/pesan'));
            let activeContextRow = null;
            let longPressTimer = null;

            function hideChatContextMenu() {
                if (contextMenu) {
                    contextMenu.classList.remove('open');
                }
                activeContextRow = null;
            }

            function openChatContextMenu(rowEl, clientX, clientY) {
                if (!contextMenu || !rowEl) return;
                activeContextRow = rowEl;

                const isMine = rowEl.dataset.isMine === '1';
                const isRead = rowEl.dataset.isRead === '1';
                const msgText = (rowEl.dataset.msgText || '').trim();

                if (ctxCopyBtn) ctxCopyBtn.style.display = msgText !== '' ? 'flex' : 'none';
                if (ctxDeleteMeBtn) ctxDeleteMeBtn.style.display = 'flex';
                if (ctxDeleteAllBtn) ctxDeleteAllBtn.style.display = (isMine && !isRead) ? 'flex' : 'none';
                if (ctxReportBtn) ctxReportBtn.style.display = !isMine ? 'flex' : 'none';

                contextMenu.classList.add('open');
                const menuRect = contextMenu.getBoundingClientRect();
                const maxLeft = Math.max(8, window.innerWidth - menuRect.width - 8);
                const maxTop = Math.max(8, window.innerHeight - menuRect.height - 8);

                contextMenu.style.left = Math.min(Math.max(8, clientX), maxLeft) + 'px';
                contextMenu.style.top = Math.min(Math.max(8, clientY), maxTop) + 'px';
            }

            if (box) {
                box.addEventListener('contextmenu', function (e) {
                    const bubble = e.target.closest('.chat-bubble');
                    const rowEl = e.target.closest('.chat-bubble-row');
                    if (!bubble || !rowEl) return;
                    e.preventDefault();
                    openChatContextMenu(rowEl, e.clientX, e.clientY);
                });

                box.addEventListener('touchstart', function (e) {
                    const bubble = e.target.closest('.chat-bubble');
                    const rowEl = e.target.closest('.chat-bubble-row');
                    if (!bubble || !rowEl || !e.touches || e.touches.length !== 1) return;
                    const touch = e.touches[0];
                    clearTimeout(longPressTimer);
                    longPressTimer = setTimeout(function () {
                        openChatContextMenu(rowEl, touch.clientX, touch.clientY);
                    }, 480);
                }, { passive: true });

                ['touchend', 'touchmove', 'touchcancel'].forEach(function (evtName) {
                    box.addEventListener(evtName, function () {
                        clearTimeout(longPressTimer);
                    }, { passive: true });
                });

                box.addEventListener('scroll', hideChatContextMenu, { passive: true });
            }

            document.addEventListener('click', function (e) {
                if (contextMenu && !contextMenu.contains(e.target)) {
                    hideChatContextMenu();
                }
            });

            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') {
                    hideChatContextMenu();
                    closeReportMessageModal();
                }
            });

            if (ctxReplyBtn) {
                ctxReplyBtn.addEventListener('click', function () {
                    if (!activeContextRow) return;
                    setChatReply(
                        activeContextRow.dataset.msgId,
                        activeContextRow.dataset.senderName || 'Pengguna',
                        activeContextRow.dataset.msgPreview || ''
                    );
                    hideChatContextMenu();
                });
            }

            if (ctxCopyBtn) {
                ctxCopyBtn.addEventListener('click', function () {
                    if (!activeContextRow) return;
                    const text = activeContextRow.dataset.msgText || '';
                    if (navigator.clipboard && text) {
                        navigator.clipboard.writeText(text).catch(function () {});
                    }
                    hideChatContextMenu();
                });
            }

            async function performChatDelete(mode) {
                if (!activeContextRow) return;
                const rowToDelete = activeContextRow;
                const msgId = rowToDelete.dataset.msgId;
                hideChatContextMenu();

                const confirmMsg = mode === 'saya'
                    ? 'Hapus pesan ini hanya dari tampilan Anda?'
                    : 'Hapus pesan ini untuk semua peserta? (Hanya bisa sebelum dibaca lawan bicara)';

                if (!confirm(confirmMsg)) {
                    return;
                }

                try {
                    const res = await fetch(deleteBaseUrl + '/' + encodeURIComponent(msgId) + '?mode=' + encodeURIComponent(mode), {
                        method: 'DELETE',
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': csrfToken,
                            'X-Chat-Actor-Token': chatActorToken,
                        },
                    });
                    const data = await res.json().catch(function () { return null; });
                    if (res.ok) {
                        rowToDelete.remove();
                    } else if (errorEl) {
                        errorEl.textContent = (data && data.message) || 'Pesan gagal dihapus.';
                        errorEl.style.display = 'block';
                    }
                } catch (err) {
                    if (errorEl) {
                        errorEl.textContent = 'Gagal terhubung ke server saat menghapus pesan.';
                        errorEl.style.display = 'block';
                    }
                }
            }

            if (ctxDeleteMeBtn) {
                ctxDeleteMeBtn.addEventListener('click', function () {
                    performChatDelete('saya');
                });
            }

            if (ctxDeleteAllBtn) {
                ctxDeleteAllBtn.addEventListener('click', function () {
                    performChatDelete('semua');
                });
            }

            const reportModal = document.getElementById('modal-laporan-pesan');
            const reportForm = document.getElementById('form-laporan-pesan');
            const reportMsgIdInput = document.getElementById('report-pesan-id');
            const reportPreviewDesc = document.getElementById('report-pesan-preview-desc');
            const reportNotesInput = document.getElementById('report-pesan-keterangan');
            const reportErrEl = document.getElementById('report-pesan-error');

            if (ctxReportBtn) {
                ctxReportBtn.addEventListener('click', function () {
                    if (!activeContextRow || !reportModal || !reportMsgIdInput) return;
                    reportMsgIdInput.value = activeContextRow.dataset.msgId || '';
                    if (reportPreviewDesc) {
                        reportPreviewDesc.textContent = 'Pesan dari ' + (activeContextRow.dataset.senderName || 'Pengguna') + ': "' + (activeContextRow.dataset.msgPreview || '') + '"';
                    }
                    if (reportNotesInput) reportNotesInput.value = '';
                    if (reportErrEl) {
                        reportErrEl.textContent = '';
                        reportErrEl.style.display = 'none';
                    }
                    hideChatContextMenu();
                    reportModal.classList.add('open');
                });
            }

            if (reportForm) {
                reportForm.addEventListener('submit', async function (e) {
                    e.preventDefault();
                    const msgId = reportMsgIdInput ? reportMsgIdInput.value : '';
                    const checkedReason = reportForm.querySelector('input[name="alasan_pesan"]:checked');
                    const alasan = checkedReason ? checkedReason.value : '';
                    const keterangan = reportNotesInput ? reportNotesInput.value.trim() : '';

                    try {
                        const res = await fetch(deleteBaseUrl + '/' + encodeURIComponent(msgId) + '/laporkan', {
                            method: 'POST',
                            headers: {
                                'Accept': 'application/json',
                                'Content-Type': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                                'X-CSRF-TOKEN': csrfToken,
                                'X-Chat-Actor-Token': chatActorToken,
                            },
                            body: JSON.stringify({ alasan: alasan, keterangan: keterangan }),
                        });
                        const data = await res.json().catch(function () { return null; });
                        if (res.ok) {
                            closeReportMessageModal();
                            alert((data && data.message) || 'Laporan pesan berhasil dikirim ke Admin BARANTAU.');
                        } else if (reportErrEl) {
                            reportErrEl.textContent = (data && data.message) || 'Gagal mengirim laporan pesan.';
                            reportErrEl.style.display = 'block';
                        }
                    } catch (err) {
                        if (reportErrEl) {
                            reportErrEl.textContent = 'Gagal terhubung ke server.';
                            reportErrEl.style.display = 'block';
                        }
                    }
                });
            }
        });
    </script>
@endsection
