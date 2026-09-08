@extends('layouts.customer')
@section('title', 'Masuk')
@section('body-class', 'login-page')
@section('shell')
    <div class="login-shell">
        <section class="login-story"><x-brand />
            <div class="login-story-content"><span class="story-kicker"><span class="status-dot"></span>TEMAN TUMBUH TABUNGAN
                    ANDA</span>
                <h2>Langkah kecil.<br>Harapan besar.<br><em>Mulai dari sini.</em></h2>
                <p>Kelola dan pantau tabungan dalam satu genggaman. Untuk hari ini dan rencana baik di masa depan.</p>
                <div class="login-illustration" aria-hidden="true">
                    <div class="illustration-orbit"></div>
                    <div class="mini-bank-card"><span>DanaCeria <x-icon name="spark" /></span><small>TABUNGAN
                            PERSONAL</small><strong>Tumbuh bersama.</strong>
                        <div class="mini-card-bottom"><span>•••• &nbsp; •••• &nbsp; ••••</span><x-icon name="wallet" />
                        </div>
                    </div><span class="floating-badge"><x-icon name="check" :size="18" />Selangkah lebih dekat
                        dengan impian</span>
                </div>
            </div><span class="login-copyright">© {{ now()->year }} DanaCeria</span>
        </section>
        <main id="main-content" class="login-form-side">
            <div class="login-mobile-brand"><x-brand /></div>
            <div class="login-form-wrap"><span class="login-welcome-icon"><x-icon name="lock" :size="26" /></span>
                <div class="eyebrow">SELAMAT DATANG</div>
                <h1>Masuk ke DanaCeria</h1>
                <p class="login-intro">Akses tabungan Anda dan lanjutkan langkah baik hari ini.</p>
                <form method="POST" action="{{ route('login.process') }}" class="login-form">@csrf
                    <div class="field-group"><label for="email">Alamat email</label>
                        <div class="input-wrap @error('email') input-error @enderror"><x-icon name="mail"
                                :size="20" /><input type="email" id="email" name="email"
                                value="{{ old('email') }}" required autocomplete="username" placeholder="nama@email.com"
                                @error('email') aria-invalid="true" aria-describedby="email-error" @enderror></div>
                        @error('email')
                            <p class="field-error" id="email-error" role="alert">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="field-group"><label for="password">Kata sandi</label>
                        <div class="input-wrap @error('password') input-error @enderror"><x-icon name="lock"
                                :size="20" /><input type="password" id="password" name="password" required
                                autocomplete="current-password" placeholder="Masukkan kata sandi"
                                @error('password') aria-invalid="true" aria-describedby="password-error" @enderror><button
                                type="button" class="icon-button password-toggle" data-toggle-password
                                aria-label="Tampilkan kata sandi" aria-pressed="false"><span data-eye><x-icon name="eye"
                                        :size="19" /></span><span data-eye-off hidden><x-icon name="eye-off"
                                        :size="19" /></span></button></div>
                        @error('password')
                            <p class="field-error" id="password-error" role="alert">{{ $message }}</p>
                        @enderror
                    </div>
                    <label class="remember-field"><input type="checkbox" name="remember" value="1"
                            @checked(old('remember'))><span>Ingat saya di perangkat ini</span></label><button
                        type="submit" class="primary-button login-submit">Masuk ke akun<x-icon name="arrow-right"
                            :size="19" /></button>
                </form>
                <div class="login-help"><x-icon name="help" :size="18" />
                    <p>Kesulitan masuk? <button type="button" data-dialog="login-help">Lihat bantuan</button></p>
                </div>
                <div class="login-security"><x-icon name="shield" :size="17" /><span>Jaga kata sandi Anda. Jangan
                        bagikan kepada siapa pun.</span></div>
            </div>
            <div class="login-bottom">Tabungan Anda, dalam genggaman.</div>
        </main>
    </div>
    <dialog id="dialog-login-help" class="service-dialog" aria-labelledby="login-help-title">
        <div class="dialog-header"><span class="action-icon mint"><x-icon name="help" /></span><button type="button"
                class="icon-button" data-close-dialog aria-label="Tutup"><x-icon name="close" /></button></div>
        <h2 id="login-help-title">Bantuan masuk</h2>
        <p>Pastikan alamat email dan kata sandi sesuai dengan akun yang terdaftar. Jika lupa kata sandi atau belum memiliki
            akun, hubungi petugas teller untuk bantuan akses.</p><button type="button" class="primary-button full-width"
            data-close-dialog>Mengerti</button>
    </dialog>
@endsection
