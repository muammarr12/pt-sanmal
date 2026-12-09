<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Employee;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EmployeeDocumentController extends Controller
{
    public function __invoke(Request $request, Employee $employee, string $type): StreamedResponse
    {
        if ($request->user()->id !== $employee->user_id) {
            $this->authorize('manage', $employee);
        }

        $path = match ($type) {
            'ktp' => $employee->ktp_document_path,
            'npwp' => $employee->npwp_document_path,
            default => null,
        };

        abort_unless(is_string($path) && Storage::disk('local')->exists($path), 404);

        if ($request->user()->id !== $employee->user_id) {
            AuditLog::record(
                auditable: $employee,
                action: 'employee.document_downloaded',
                newValues: [
                    'type' => $type,
                    'downloaded_by' => $request->user()->id,
                ],
                userId: $request->user()->id,
            );
        }

        return Storage::disk('local')->download(
            $path,
            strtoupper($type).'.'.pathinfo($path, PATHINFO_EXTENSION),
            ['Cache-Control' => 'private, no-store'],
        );
    }
}
