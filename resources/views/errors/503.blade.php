@extends('errors.layout', [
    'code' => '503',
    'title' => 'Sedang dalam pemeliharaan',
    'message' => 'Layanan sedang menjalani pemeliharaan singkat untuk peningkatan sistem. Silakan muat ulang halaman beberapa menit lagi.',
    'tone' => 'amber',
    'primary' => 'reload',
    'primaryLabel' => 'Muat ulang halaman',
])
