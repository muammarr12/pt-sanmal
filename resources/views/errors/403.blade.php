@extends('errors.layout', [
    'code' => '403',
    'title' => 'Akses tidak tersedia',
    'message' => 'Akun Anda tidak memiliki izin untuk membuka halaman ini. Kembali ke dashboard atau hubungi administrator jika Anda memerlukan akses.',
    'tone' => 'amber',
    'primary' => 'home',
    'primaryLabel' => 'Kembali ke dashboard',
    'secondary' => 'back',
    'secondaryLabel' => 'Halaman sebelumnya',
])
