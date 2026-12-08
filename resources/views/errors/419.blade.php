@extends('errors.layout', [
    'code' => '419',
    'title' => 'Sesi formulir kedaluwarsa',
    'message' => 'Halaman ini sudah terlalu lama tidak aktif sehingga token keamanan tidak lagi berlaku. Muat ulang halaman lalu kirim ulang formulir Anda.',
    'tone' => 'amber',
    'primary' => 'reload',
    'primaryLabel' => 'Muat ulang halaman',
    'secondary' => 'home',
    'secondaryLabel' => 'Kembali ke dashboard',
])
