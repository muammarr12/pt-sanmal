<?php

namespace App\Http\Controllers\Admin\Pengajuan;

use App\Actions\Attendance\ApproveAttendanceCorrection;
use App\Http\Controllers\Controller;
use App\Models\AttendanceCorrection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminAttendanceCorrectionController extends Controller
{
    public function show(AttendanceCorrection $attendanceCorrection): View
    {
        $this->authorize('view', $attendanceCorrection);

        $attendanceCorrection->load(['employee.user', 'attendanceRecord.approvedCorrection', 'sessionAnchor', 'generatedAttendanceRecords', 'reviewedBy']);

        return view('pages::admin.pengajuan.show.koreksi-absensi', ['correction' => $attendanceCorrection]);
    }

    public function attachment(AttendanceCorrection $attendanceCorrection): StreamedResponse
    {
        $this->authorize('viewAttachment', $attendanceCorrection);

        abort_unless($attendanceCorrection->attachment_path && Storage::disk('local')->exists($attendanceCorrection->attachment_path), 404);

        return Storage::disk('local')->download($attendanceCorrection->attachment_path);
    }

    public function decide(Request $request, AttendanceCorrection $attendanceCorrection, ApproveAttendanceCorrection $approveCorrection): RedirectResponse
    {
        $this->authorize('decide', $attendanceCorrection);

        $rules = [
            'decision' => ['required', 'in:approved,rejected'],
            'review_note' => ['nullable', 'string', 'max:2000'],
        ];

        if ($request->input('decision') === 'rejected') {
            $rules['review_note'][] = 'required';
            $rules['review_note'][] = 'min:5';
        }

        $data = $request->validate($rules);

        $summary = $approveCorrection->handle(
            correction: $attendanceCorrection,
            reviewer: $request->user(),
            decision: $data['decision'],
            reviewNote: $data['review_note'] ?? null,
        );

        $message = 'Keputusan koreksi absensi berhasil disimpan.';
        if ($summary['overtime_linked']) {
            $message .= ' Pengajuan lembur pada sesi ini ikut ditautkan ke Clock Out.';
        }
        if ($summary['finding_closed']) {
            $message .= ' Temuan sesi terbuka ditutup otomatis.';
        }
        if ($summary['session_date_moved']) {
            $message .= ' Tanggal sesi pada pengajuan lembur dipindahkan mengikuti koreksi.';
        }
        if ($summary['overtime_refinalized']) {
            $message .= ' Jam final lembur dihitung ulang mengikuti koreksi ini.';
        }

        return redirect()->route('admin.koreksi-absensi.show', $attendanceCorrection)
            ->with('status', $message);
    }
}
