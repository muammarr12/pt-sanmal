<?php

namespace App\Http\Controllers;

use App\Enums\ExportRequestStatus;
use App\Models\AuditLog;
use App\Models\ExportRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportCenterController extends Controller
{
    public function index(Request $request): View
    {
        $exports = ExportRequest::query()
            ->where('user_id', $request->user()->id)
            ->latest()
            ->paginate(15);

        return view('pages::ekspor.index', compact('exports'));
    }

    public function download(Request $request, ExportRequest $exportRequest): StreamedResponse
    {
        $user = $request->user();
        abort_unless($exportRequest->user_id === $user->id || $user->isSuperadmin(), 403);
        abort_if($exportRequest->isExpired(), 410, 'File export sudah kedaluwarsa. Silakan buat ulang export.');
        abort_unless($exportRequest->status === ExportRequestStatus::Ready && $exportRequest->file_path !== null, 404);
        abort_unless(Storage::disk('local')->exists($exportRequest->file_path), 404);

        $exportRequest->update(['downloaded_at' => now()]);

        AuditLog::record(
            auditable: $exportRequest,
            action: 'export.downloaded',
            newValues: [
                'report_type' => $exportRequest->report_type,
                'file_name' => $exportRequest->file_name,
            ],
            userId: $user->id,
        );

        $response = Storage::disk('local')->download(
            $exportRequest->file_path,
            $exportRequest->file_name ?? 'sanmal-export.xlsx',
        );
        $response->headers->set('Cache-Control', 'private, no-store, no-cache, must-revalidate');

        return $response;
    }

    public function destroy(Request $request, ExportRequest $exportRequest): RedirectResponse
    {
        $user = $request->user();
        abort_unless($exportRequest->user_id === $user->id || $user->isSuperadmin(), 403);

        if ($exportRequest->file_path !== null && Storage::disk('local')->exists($exportRequest->file_path)) {
            Storage::disk('local')->delete($exportRequest->file_path);
        }

        $exportRequest->delete();

        return to_route('ekspor.index')->with('status', 'Riwayat export berhasil dihapus.');
    }
}
