@extends('layouts.customer')
@section('title', 'Teller · ' . ['dashboard' => 'Dashboard', 'transaksi' => 'Transaksi', 'riwayat' => 'Riwayat',
    'customers' => 'Customer'][$activeView])
@section('body-class', 'teller-page')
@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/teller.css') }}?v={{ filemtime(public_path('assets/teller.css')) }}">
@endpush
@push('scripts')
    <script src="{{ asset('assets/teller.js') }}?v={{ filemtime(public_path('assets/teller.js')) }}" defer></script>
@endpush
@section('shell')
    <div class="app-shell">
        <aside class="sidebar"><x-brand />
            <div class="workspace-badge"><span class="status-dot"></span>ADMIN WORKSPACE</div>
            <div class="sidebar-label">OPERASIONAL</div>
            <nav aria-label="Navigasi admin" class="desktop-nav">@include('teller-ui.navigation')</nav>
            <div class="sidebar-bottom">
                <div class="admin-sidebar-note"><x-icon name="bank" /><strong>Layanan yang baik,<br>dimulai dari
                        ketelitian.</strong>
                    <p>Pastikan data customer dan nominal sebelum mencatat transaksi.</p>
                </div><a class="nav-item" href="{{ route('home') }}"><x-icon name="wallet" /><span>Tampilan
                        customer</span></a>
                <form method="POST" action="{{ route('logout') }}">@csrf<button class="nav-item" type="submit"><x-icon
                            name="logout" /><span>Keluar</span></button></form>
            </div>
        </aside>
        <div class="main-shell">
            <header class="topbar">
                <div class="desktop-breadcrumb">Ruang teller
                    <span>/</span><strong>{{ ['dashboard' => 'Dashboard', 'transaksi' => 'Transaksi', 'riwayat' => 'Riwayat', 'customers' => 'Customer'][$activeView] }}</strong>
                </div>
                <div class="mobile-brand"><x-brand /></div>
                <div class="topbar-actions"><span class="admin-pill"><x-icon name="shield"
                            :size="14" />Admin</span><span class="topbar-divider"></span><span
                        class="profile-link"><span
                            class="avatar">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span><span
                            class="profile-name">{{ auth()->user()->name }}<small>Administrator</small></span></span>
                    <form method="POST" action="{{ route('logout') }}" class="mobile-logout">@csrf<button type="submit"
                            class="icon-button" aria-label="Keluar dari akun"><x-icon name="logout"
                                :size="19" /></button></form>
                </div>
            </header>
            <main id="main-content" class="main-content">
                @if (session('success'))
                    <div class="notice success" role="status"><x-icon
                            name="check" /><span>{{ session('success') }}</span></div>
                @endif
                @if ($errors->any())
                    <div class="notice error-notice" role="alert"><x-icon name="help" />
                        <div><strong>Periksa kembali data Anda</strong>
                            <ul>
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                @endif
                <section class="page-heading">
                    <div>
                        <div class="eyebrow">RUANG KERJA ADMIN</div>
                        <h1>{{ ['dashboard' => 'Operasional, lebih terarah.', 'transaksi' => 'Transaksi baru', 'riwayat' => 'Riwayat transaksi', 'customers' => 'Customer Anda'][$activeView] }}
                        </h1>
                        <p>{{ ['dashboard' => 'Kelola tabungan dan layani customer dari satu tempat.', 'transaksi' => 'Catat setoran, penarikan, atau transfer dengan mudah.', 'riwayat' => 'Telusuri setiap catatan tabungan customer.', 'customers' => 'Kelola informasi akun dan pantau saldo customer.'][$activeView] }}
                        </p>
                    </div>
                    @if ($activeView === 'dashboard')
                        <span class="date-label"><x-icon name="calendar"
                                :size="17" />{{ now()->locale('id')->translatedFormat('l, d F Y') }}</span>
                    @elseif($activeView === 'riwayat')
                        <a class="primary-button heading-action"
                            href="{{ route('teller', ['view' => 'transaksi']) }}"><x-icon name="transfer"
                                :size="18" />Transaksi baru</a>
                    @endif
                </section>
                @if ($activeView === 'dashboard')
                    <div class="admin-stats">
                        @foreach ([['wallet', 'mint', 'Saldo seluruh customer', $metrics['balance'], 'Total tabungan saat ini', true], ['arrow-down', 'mint', 'Uang masuk hari ini', $metrics['todayIn'], 'Termasuk transfer masuk', true], ['arrow-up', 'peach', 'Uang keluar hari ini', $metrics['todayOut'], 'Termasuk transfer keluar', true], ['user', 'lavender', 'Total customer', $metrics['customers'], 'Akun customer terdaftar', false]] as [$icon, $color, $label, $value, $note, $currency])
                            <section class="admin-stat"><span class="stat-icon {{ $color }}"><x-icon
                                        :name="$icon" :size="20" /></span>
                                <p>{{ $label }}</p>
                                <strong>{{ $currency ? 'Rp ' . number_format($value, 0, ',', '.') : number_format($value, 0, ',', '.') }}</strong><small>{{ $note }}</small>
                            </section>
                        @endforeach
                    </div>
                    <section class="admin-service-banner">
                        <div><span class="eyebrow">SIAP MELAYANI HARI INI</span>
                            <h2>Satu ruang. Semua layanan tabungan.</h2>
                            <p>Pilih layanan untuk mulai mencatat transaksi customer.</p>
                        </div><span class="hero-bank"><x-icon name="bank" :size="52" /></span>
                    </section>
                    <div class="admin-actions">
                        @foreach (['in' => ['arrow-down', 'mint', 'Setor tunai', 'Tambah saldo tabungan'], 'out' => ['arrow-up', 'peach', 'Tarik tunai', 'Layani penarikan dana'], 'transfer' => ['transfer', 'lavender', 'Transfer', 'Kirim antar-customer']] as $key => [$icon, $color, $label, $note])
                            <a href="{{ route('teller', ['view' => 'transaksi', 'action' => $key]) }}"
                                class="admin-action"><span class="action-icon {{ $color }}"><x-icon
                                        :name="$icon" /></span><span><strong>{{ $label }}</strong><small>{{ $note }}</small></span><x-icon
                                    name="arrow-right" :size="18" /></a>
                        @endforeach
                    </div>
                    <section class="panel admin-ledger">
                        <div class="section-heading">
                            <div>
                                <h2>Aktivitas terbaru</h2>
                                <p>{{ $metrics['todayCount'] }} catatan hari ini · Setiap transfer menghasilkan dua
                                    catatan.</p>
                            </div><a class="text-link" href="{{ route('teller', ['view' => 'riwayat']) }}">Lihat
                                semua<x-icon name="arrow-right" :size="16" /></a>
                        </div>@include('teller-ui.ledger')
                    </section>
                @elseif($activeView === 'transaksi')
                    @include('teller-ui.transaction-form')
                @elseif($activeView === 'riwayat')
                    <section class="panel admin-ledger">
                        <form class="ledger-filters" action="{{ route('teller') }}" method="GET"><input type="hidden"
                                name="view" value="riwayat">
                            <div class="admin-field search-field"><label for="history-q">Cari transaksi</label>
                                <div class="search-input"><x-icon name="search" :size="18" /><input id="history-q"
                                        type="search" name="q" value="{{ $filters['q'] }}"
                                        placeholder="Nama, email, atau keterangan" maxlength="100"></div>
                            </div>
                            <div class="admin-field"><label for="history-user">Customer</label><select id="history-user"
                                    name="user_id">
                                    <option value="">Semua customer</option>
                                    @foreach ($customerOptions as $customer)
                                        <option value="{{ $customer->id }}" @selected((string) $filters['user_id'] === (string) $customer->id)>
                                            {{ $customer->name }} · {{ $customer->email }}</option>
                                    @endforeach
                                </select></div>
                            <div class="admin-field"><label for="history-type">Jenis catatan</label><select
                                    id="history-type" name="type">
                                    <option value="">Semua jenis</option>
                                    <option value="in" @selected($filters['type'] === 'in')>Uang masuk</option>
                                    <option value="out" @selected($filters['type'] === 'out')>Uang keluar</option>
                                </select></div>
                            <div class="admin-field"><label for="history-from">Dari tanggal</label><input
                                    id="history-from" type="date" name="from" value="{{ $filters['from'] }}">
                            </div>
                            <div class="admin-field"><label for="history-to">Sampai tanggal</label><input id="history-to"
                                    type="date" name="to" value="{{ $filters['to'] }}"></div>
                            <div class="filter-buttons"><button type="submit" class="primary-button">Terapkan
                                    filter</button><a class="text-link"
                                    href="{{ route('teller', ['view' => 'riwayat']) }}">Reset</a></div>
                        </form>
                        <div class="section-heading">
                            <div>
                                <h2>Catatan transaksi</h2>
                                <p>Ketuk transaksi untuk melihat rinciannya.</p>
                            </div><span class="count-badge">{{ $transactions->total() }} catatan</span>
                        </div>@include('teller-ui.ledger')@include('teller-ui.pagination', ['paginator' => $transactions])
                    </section>
                @else
                    @include('teller-ui.customers')
                @endif
                <footer class="app-footer"><span>© {{ now()->year }} DanaCeria</span><span><x-icon name="shield"
                            :size="14" />Ruang teller · Khusus admin</span></footer>
            </main>
        </div>
        <nav class="bottom-nav" aria-label="Navigasi admin mobile">@include('teller-ui.navigation')</nav>
    </div>
@endsection
