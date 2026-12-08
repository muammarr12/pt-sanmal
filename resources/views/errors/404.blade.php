@extends('errors.layout', [
    'code' => '404',
    'title' => 'Halaman tidak ditemukan',
    'message' => 'Alamat yang Anda tuju tidak tersedia atau sudah berpindah. Kembali ke dashboard untuk melanjutkan pekerjaan Anda.',
    'tone' => 'amber',
    'primary' => 'home',
    'primaryLabel' => 'Kembali ke dashboard',
    'secondary' => 'back',
    'secondaryLabel' => 'Halaman sebelumnya',
])
