@extends('layouts.customer')
@section('title', ['beranda' => 'Beranda', 'mutasi' => 'Mutasi', 'ringkasan' => 'Ringkasan', 'akun' =>
    'Akun'][$activeView])
@section('shell')
    @php
        $user = auth()->user();
        $firstName = explode(' ', trim($user->name))[0];
        $initials = mb_strtoupper(mb_substr($user->name, 0, 1));
    @endphp
    <div class="app-shell">
        <aside class="sidebar">
            <x-brand />
            <div class="sidebar-label">RUANG PERSONAL</div>
            <nav class="desktop-nav" aria-label="Navigasi utama">@include('customer-ui.navigation')</nav>
            <div class="sidebar-bottom">
                <div class="sidebar-note"><x-icon name="shield" /><strong>Langkah kecil hari ini.<br>Masa depan lebih
                        berarti.</strong>
                    <p>Mulai kebiasaan baik bersama DanaCeria.</p>
                </div>
                <button class="nav-item" type="button" data-dialog="bantuan"><x-icon name="help" /><span>Pusat
                        bantuan</span></button>
                <form method="POST" action="{{ route('logout') }}">@csrf<button class="nav-item" type="submit"><x-icon
                            name="logout" /><span>Keluar</span></button></form>
            </div>
        </aside>
        <div class="main-shell">
            <header class="topbar">
                <div class="desktop-breadcrumb">Personal banking <span>/</span>
                    <strong>{{ ['beranda' => 'Beranda', 'mutasi' => 'Mutasi', 'ringkasan' => 'Ringkasan', 'akun' => 'Akun'][$activeView] }}</strong>
                </div>
                <div class="mobile-brand"><x-brand /></div>
                <div class="topbar-actions"><button class="icon-button help-button" type="button" data-dialog="bantuan"
                        aria-label="Pusat bantuan"><x-icon name="help" /></button><span class="topbar-divider"></span><a
                        href="{{ route('home', ['view' => 'akun']) }}" class="profile-link"
                        aria-label="Lihat akun {{ $user->name }}"><span class="avatar">{{ $initials }}</span><span
                            class="profile-name">{{ $user->name }}<small>Akun personal</small></span><x-icon
                            name="chevron" :size="16" /></a></div>
            </header>
            <main id="main-content" class="main-content">
                @if (session('success'))
                    <div class="notice success" role="status"><x-icon name="check" />{{ session('success') }}</div>
                @endif
                @if ($errors->any())
                    <div class="notice" role="alert">{{ $errors->first() }}</div>
                @endif
                @if ($activeView === 'beranda')
                    <section class="page-heading">
                        <div>
                            <div class="eyebrow">SELAMAT DATANG KEMBALI</div>
                            <h1>Halo, {{ $firstName }} <span class="greeting-dot"></span></h1>
                            <p>Langkah baik dimulai dari tabungan Anda.</p>
                        </div><span class="date-label"><x-icon name="calendar"
                                :size="17" />{{ now()->locale('id')->translatedFormat('l, d F Y') }}</span>
                    </section>
                    <div class="overview-grid">
                        <section class="balance-card" aria-label="Saldo tabungan">
                            <div class="balance-top"><span><x-icon name="wallet" :size="19" />Tabungan
                                    DanaCeria</span><span class="account-badge">PERSONAL</span></div>
                            <div class="balance-label">Saldo tersedia <button type="button" class="balance-toggle"
                                    data-toggle-balance aria-label="Sembunyikan nominal" aria-pressed="false"><span
                                        data-eye><x-icon name="eye" :size="18" /></span><span data-eye-off
                                        hidden><x-icon name="eye-off" :size="18" /></span></button></div>
                            <div class="balance-amount" data-private>Rp {{ number_format($balance, 0, ',', '.') }}</div>
                            <div class="balance-bottom"><span><span class="status-dot"></span>Akun personal</span><span
                                    class="balance-owner">{{ $user->name }}</span></div>
                            <div class="card-orbit orbit-one"></div>
                            <div class="card-orbit orbit-two"></div>
                        </section>
                        <section class="quick-actions panel">
                            <div class="section-heading">
                                <h2>Akses cepat</h2><span class="small-muted">Layanan Anda</span>
                            </div>
                            <div class="action-grid">
                                @foreach (['setor' => ['arrow-down', 'Setor tunai', 'mint'], 'tarik' => ['arrow-up', 'Tarik tunai', 'peach'], 'transfer' => ['transfer', 'Transfer', 'lavender']] as $key => [$icon, $label, $color])
                                    <button type="button" class="quick-action" data-dialog="{{ $key }}"><span
                                            class="action-icon {{ $color }}"><x-icon
                                                :name="$icon" /></span><span>{{ $label }}</span></button>
                                @endforeach
                                <a class="quick-action" href="{{ route('home', ['view' => 'mutasi']) }}"><span
                                        class="action-icon blue"><x-icon name="history" /></span><span>Mutasi</span></a>
                            </div>
                            <p class="quick-footnote"><x-icon name="bank" :size="15" />Transaksi tunai & transfer
                                dibantu oleh teller.</p>
                        </section>
                    </div>
                    <div class="totals-grid">@include('customer-ui.totals')</div>
                    <div class="detail-grid">
                        <section class="panel transaction-panel">
                            <div class="section-heading">
                                <div>
                                    <h2>Transaksi terbaru</h2>
                                    <p>Aktivitas terakhir tabungan Anda.</p>
                                </div><a class="text-link" href="{{ route('home', ['view' => 'mutasi']) }}">Lihat
                                    semua<x-icon name="arrow-right" :size="16" /></a>
                            </div>@include('customer-ui.transactions', ['rows' => $transactions->take(5)])
                        </section>
                        @include('customer-ui.chart')
                    </div>
                    <section class="saving-banner"><span class="banner-icon"><x-icon name="spark"
                                :size="28" /></span>
                        <div><span class="eyebrow">KEBIASAAN KECIL, DAMPAK BESAR</span>
                            <h2>Menabung hari ini, tenang di kemudian hari.</h2>
                            <p>Pantau tabungan secara rutin dan bangun kebiasaan baik Anda.</p>
                        </div><a href="{{ route('home', ['view' => 'ringkasan']) }}" class="banner-link">Lihat
                            ringkasan<x-icon name="arrow-right" :size="18" /></a>
                    </section>
                @elseif($activeView === 'mutasi')
                    <section class="page-heading">
                        <div>
                            <div class="eyebrow">AKTIVITAS TABUNGAN</div>
                            <h1>Mutasi rekening</h1>
                            <p>Setiap transaksi, tercatat dengan jelas.</p>
                        </div><span class="count-badge">{{ $transactions->total() }} transaksi</span>
                    </section>
                    <section class="panel history-panel">
                        <form method="GET" action="{{ route('home') }}" class="filter-form"><input type="hidden"
                                name="view" value="mutasi">
                            <div class="search-input"><x-icon name="search" :size="20" /><input type="search"
                                    name="q" value="{{ $filters['q'] }}" placeholder="Cari judul atau keterangan"
                                    aria-label="Cari transaksi" maxlength="100"></div><label class="filter-select"><span
                                    class="sr-only">Jenis transaksi</span><select name="type">
                                    <option value="">Semua transaksi</option>
                                    <option value="in" @selected($filters['type'] === 'in')>Uang masuk</option>
                                    <option value="out" @selected($filters['type'] === 'out')>Uang keluar</option>
                                </select></label><button type="submit" class="primary-button">Terapkan</button>
                            @if ($filters['q'] || $filters['type'])
                                <a class="text-link" href="{{ route('home', ['view' => 'mutasi']) }}">Reset</a>
                            @endif
                        </form>
                        @include('customer-ui.transactions', [
                            'rows' => $transactions,
                            'filtered' => (bool) ($filters['q'] || $filters['type']),
                        ])
                        @if ($transactions->total())
                            <div class="pagination-footer"><span>Menampilkan
                                    {{ $transactions->firstItem() }}–{{ $transactions->lastItem() }} dari
                                    {{ $transactions->total() }} transaksi</span>
                                <nav class="pagination" aria-label="Halaman transaksi">
                                    @if ($transactions->previousPageUrl())
                                        <a href="{{ $transactions->previousPageUrl() }}" rel="prev"
                                            aria-label="Halaman sebelumnya">←</a>
                                    @endif
                                    <span>
                                        {{ $transactions->currentPage() }} / {{ $transactions->lastPage() }}</span>
                                    @if ($transactions->nextPageUrl())
                                        <a href="{{ $transactions->nextPageUrl() }}" rel="next"
                                            aria-label="Halaman berikutnya">→</a>
                                    @endif
                                </nav>
                            </div>
                        @endif
                    </section>
                @elseif($activeView === 'ringkasan')
                    <section class="page-heading">
                        <div>
                            <div class="eyebrow">GAMBARAN KEUANGAN ANDA</div>
                            <h1>Ringkasan tabungan</h1>
                            <p>Kenali aktivitas tabungan Anda dari waktu ke waktu.</p>
                        </div>
                    </section>
                    <div class="totals-grid">@include('customer-ui.totals')</div>
                    <div class="detail-grid summary-grid">@include('customer-ui.chart')<section
                            class="panel summary-balance"><span class="action-icon mint"><x-icon name="wallet" /></span>
                            <h2>Total saldo tabungan</h2><strong data-private>Rp
                                {{ number_format($balance, 0, ',', '.') }}</strong>
                            <p>Dihitung dari seluruh uang masuk dikurangi seluruh uang keluar.</p>
                            <div class="update-note"><x-icon name="history" :size="18" /><span>Transaksi
                                    terakhir<br><strong>{{ $lastUpdated?->locale('id')->translatedFormat('d F Y, H:i') ?? 'Belum ada transaksi' }}</strong></span>
                            </div>
                        </section>
                    </div>
                @else
                    <section class="page-heading">
                        <div>
                            <div class="eyebrow">RUANG PERSONAL</div>
                            <h1>Akun saya</h1>
                            <p>Informasi akun dan akses layanan Anda.</p>
                        </div>
                    </section>
                    <div class="account-grid">
                        <section class="panel account-panel"><span class="avatar avatar-large">{{ $initials }}</span>
                            <h2>{{ $user->name }}</h2><span class="count-badge">Akun personal</span>
                            <dl>
                                <div>
                                    <dt>Nama lengkap</dt>
                                    <dd>{{ $user->name }}</dd>
                                </div>
                                <div>
                                    <dt>Alamat email</dt>
                                    <dd>{{ $user->email }}</dd>
                                </div>
                            </dl>
                            <p class="small-muted">Untuk memperbarui data akun, hubungi petugas teller.</p>
                        </section>
                        <section class="panel account-options">
                            <h2>Layanan & keamanan</h2><button class="settings-row" type="button"
                                data-dialog="bantuan"><span class="action-icon mint"><x-icon
                                        name="help" /></span><span><strong>Pusat bantuan</strong><small>Informasi
                                        layanan tabungan</small></span><x-icon name="chevron"
                                    :size="18" /></button><button class="settings-row" type="button"
                                data-dialog="keamanan"><span class="action-icon blue"><x-icon
                                        name="shield" /></span><span><strong>Keamanan akun</strong><small>Jaga akses akun
                                        Anda</small></span><x-icon name="chevron" :size="18" /></button>
                            @if ($user->role === 'admin')
                                <a class="settings-row" href="{{ route('teller') }}"><span
                                        class="action-icon lavender"><x-icon name="bank" /></span><span><strong>Ruang
                                            teller</strong><small>Akses khusus petugas</small></span><x-icon name="chevron"
                                        :size="18" /></a>
                            @endif
                            <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit"
                                    class="settings-row logout-row"><span class="action-icon peach"><x-icon
                                            name="logout" /></span><span><strong>Keluar dari akun</strong><small>Akhiri
                                            sesi pada perangkat ini</small></span><x-icon name="chevron"
                                        :size="18" /></button></form>
                        </section>
                    </div>
                @endif
                <footer class="app-footer"><span>© {{ now()->year }} DanaCeria</span><span><x-icon name="shield"
                            :size="14" />Tabungan Anda, dalam genggaman.</span></footer>
            </main>
        </div>
        <nav class="bottom-nav" aria-label="Navigasi mobile">@include('customer-ui.navigation')</nav>
    </div>
    @include('customer-ui.dialogs')
@endsection
