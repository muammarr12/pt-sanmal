@extends('errors.layout', [
    'code' => '500',
    'title' => 'Terjadi gangguan pada server',
    'message' => 'Permintaan Anda belum dapat diproses saat ini karena kendala teknis. Muat ulang halaman atau coba kembali beberapa saat lagi.',
    'tone' => 'danger',
    'primary' => 'reload',
    'primaryLabel' => 'Muat ulang halaman',
    'secondary' => 'home',
    'secondaryLabel' => 'Kembali ke beranda',
])
