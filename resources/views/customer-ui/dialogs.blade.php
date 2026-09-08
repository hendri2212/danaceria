@php
    $dialogs = [
        'setor' => [
            'arrow-down',
            'Setor tunai',
            'Tambah tabungan Anda melalui teller.',
            [
                'Kunjungi petugas teller dan sampaikan bahwa Anda ingin melakukan setoran.',
                'Siapkan uang tunai dan informasi akun Anda untuk verifikasi petugas.',
                'Setelah teller mencatat setoran, cek saldo dan mutasi Anda.',
            ],
        ],
        'tarik' => [
            'arrow-up',
            'Tarik tunai',
            'Penarikan tabungan dilayani oleh teller.',
            [
                'Kunjungi petugas teller dan sampaikan nominal penarikan.',
                'Petugas akan memverifikasi akun dan ketersediaan saldo Anda.',
                'Periksa nominal yang diterima dan catatan pada mutasi Anda.',
            ],
        ],
        'transfer' => [
            'transfer',
            'Transfer tabungan',
            'Transfer antar-customer diproses oleh teller.',
            [
                'Sampaikan akun penerima dan nominal transfer kepada petugas teller.',
                'Pastikan kembali nama penerima dan nominal sebelum diproses.',
                'Cek transaksi keluar pada mutasi setelah transfer dicatat.',
            ],
        ],
        'bantuan' => [
            'help',
            'Ada yang bisa kami bantu?',
            'Petugas teller siap membantu kebutuhan tabungan Anda.',
            [
                'Setoran, penarikan, dan transfer diproses melalui petugas teller.',
                'Untuk koreksi data atau transaksi, siapkan tanggal dan keterangan transaksi terkait.',
                'Jangan berikan kata sandi akun kepada siapa pun, termasuk petugas.',
            ],
        ],
        'keamanan' => [
            'shield',
            'Jaga keamanan akun Anda',
            'Kebiasaan sederhana untuk melindungi akses tabungan.',
            [
                'Gunakan kata sandi unik dan jangan membagikannya kepada siapa pun.',
                'Pastikan Anda mengakses alamat aplikasi yang benar.',
                'Keluar dari akun setelah menggunakan perangkat bersama.',
            ],
        ],
    ];
@endphp
@foreach ($dialogs as $id => [$icon, $title, $description, $steps])
    <dialog id="dialog-{{ $id }}" class="service-dialog" aria-labelledby="dialog-title-{{ $id }}">
        <div class="dialog-header"><span class="action-icon mint"><x-icon :name="$icon" /></span><button type="button"
                class="icon-button" data-close-dialog aria-label="Tutup"><x-icon name="close" /></button></div>
        <h2 id="dialog-title-{{ $id }}">{{ $title }}</h2>
        <p>{{ $description }}</p>
        <ol class="service-steps">
            @foreach ($steps as $step)
                <li>{{ $step }}</li>
            @endforeach
        </ol><button class="primary-button full-width" type="button" data-close-dialog>Mengerti</button>
    </dialog>
@endforeach
