<?php

namespace App\Http\Controllers\Admin\Pengajuan;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Redirect halaman indeks per tab ke halaman pengajuan utama dengan tab aktif.
 * Digantikan inline closure di routes/web.php agar rute dikuasai oleh controller.
 */
class AdminPengajuanTabRedirectController extends Controller
{
    /**
     * @param  'koreksi-absensi'|'lembur'|'permohonan'|'reset-password'  $tab
     */
    public function __invoke(Request $request, string $tab): RedirectResponse
    {
        return redirect()->route('admin.pengajuan', array_merge(['tab' => $tab], $request->except('_token')));
    }
}
