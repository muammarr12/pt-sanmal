@extends('errors.layout', [
    'code' => '429',
    'title' => 'Terlalu banyak permintaan',
    'message' => 'Anda mengirim terlalu banyak permintaan dalam waktu singkat. Tunggu beberapa saat sebelum mencoba kembali.',
    'tone' => 'amber',
    'primary' => 'reload',
    'primaryLabel' => 'Coba lagi',
    'secondary' => 'home',
    'secondaryLabel' => 'Kembali ke dashboard',
])
