<?php

namespace App\Support;

class TellerValidation
{
    public const MESSAGES = [
        'required' => ':attribute wajib diisi.',
        'string' => ':attribute harus berupa teks.',
        'integer' => ':attribute harus berupa bilangan bulat.',
        'email' => 'Masukkan alamat email yang valid.',
        'unique' => ':attribute sudah digunakan oleh akun lain.',
        'exists' => ':attribute tidak ditemukan atau bukan akun customer.',
        'in' => 'Pilihan :attribute tidak valid.',
        'uuid' => 'Formulir tidak valid. Muat ulang halaman dan coba kembali.',
        'timezone' => 'Zona waktu tidak valid. Muat ulang halaman dan coba kembali.',
        'date' => ':attribute tidak valid.',
        'date_format' => ':attribute harus menggunakan format tanggal yang benar.',
        'after_or_equal' => 'Tanggal akhir harus sama atau setelah tanggal awal.',
        'before_or_equal' => 'Tanggal transaksi tidak boleh berada di masa depan.',
        'different' => 'Pengirim dan penerima harus berbeda.',
        'confirmed' => 'Konfirmasi kata sandi tidak sesuai.',
        'amount.min' => 'Nominal transaksi minimal Rp 1.',
        'amount.max' => 'Nominal transaksi maksimal Rp 1.000.000.000.000.',
        'password.min' => 'Kata sandi minimal 8 karakter.',
        'password.max' => 'Kata sandi maksimal 72 karakter.',
        'name.max' => 'Nama lengkap maksimal 255 karakter.',
        'email.max' => 'Alamat email maksimal 255 karakter.',
        'title.max' => 'Judul transaksi maksimal 100 karakter.',
        'description.max' => 'Keterangan maksimal 500 karakter.',
        'q.max' => 'Pencarian maksimal 100 karakter.',
    ];

    public const ATTRIBUTES = [
        'name' => 'Nama lengkap', 'email' => 'Alamat email', 'password' => 'Kata sandi',
        'user_id' => 'Customer', 'from_user_id' => 'Pengirim', 'to_user_id' => 'Penerima',
        'amount' => 'Nominal transaksi', 'title' => 'Judul transaksi', 'description' => 'Keterangan',
        'timezone' => 'Zona waktu', 'transacted_at' => 'Tanggal transaksi', 'from' => 'Tanggal awal', 'to' => 'Tanggal akhir',
        'type' => 'jenis transaksi', 'view' => 'halaman', 'action' => 'layanan',
        'edit' => 'Customer', 'q' => 'Pencarian', 'request_token' => 'Token formulir',
    ];
}
