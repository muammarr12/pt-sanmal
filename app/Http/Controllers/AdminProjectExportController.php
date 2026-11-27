<?php

namespace App\Http\Controllers;

use App\Enums\ProjectStatus;
use App\Enums\ProjectType;
use App\Exports\ProjectDirectoryExport;
use App\Models\Project;
use App\Services\Reporting\ProjectTimesheetReportBuilder;
use App\Support\Reporting\EmptyExportGuard;
use App\Support\Reporting\ReportFileName;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AdminProjectExportController extends Controller
{
    public function directory(Request $request): BinaryFileResponse|RedirectResponse
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
            'client_id' => ['nullable', 'integer', 'exists:clients,id'],
            'location_id' => ['nullable', 'integer', 'exists:locations,id'],
            'project_type' => ['nullable', 'string', Rule::enum(ProjectType::class)],
            'status' => ['nullable', 'string', Rule::enum(ProjectStatus::class)],
            'overdue' => ['nullable', 'boolean'],
        ]);

        $term = trim((string) ($validated['q'] ?? ''));

        $projects = Project::query()
            ->with(['client', 'location'])
            ->withCount('attendanceRecords')
            ->when($term !== '', function (Builder $query) use ($term): void {
                $query->where(fn (Builder $q) => $q
                    ->where('code', 'like', '%'.$term.'%')
                    ->orWhere('name', 'like', '%'.$term.'%')
                    ->orWhereHas('client', fn (Builder $client) => $client->where('name', 'like', '%'.$term.'%'))
                    ->orWhereHas('location', fn (Builder $loc) => $loc->where('name', 'like', '%'.$term.'%')));
            })
            ->when($validated['client_id'] ?? null, fn (Builder $query, int $clientId) => $query->where('client_id', $clientId))
            ->when($validated['location_id'] ?? null, fn (Builder $query, int $locationId) => $query->where('location_id', $locationId))
            ->when($validated['project_type'] ?? null, fn (Builder $query, string $type) => $query->where('project_type', $type))
            ->when($validated['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->when($request->boolean('overdue'), fn (Builder $query) => $query->overdue())
            ->orderByDesc('created_at')
            ->get();

        if ($emptyRedirect = EmptyExportGuard::redirectIfEmpty($projects->count())) {
            return $emptyRedirect;
        }

        $response = Excel::download(
            ProjectDirectoryExport::workbook($projects),
            ReportFileName::admin('daftar-proyek', 'semua'),
        );
        $response->headers->set('Cache-Control', 'private, no-store, no-cache, must-revalidate');

        return $response;
    }

    public function timesheet(Request $request, Project $project, ProjectTimesheetReportBuilder $builder): BinaryFileResponse|RedirectResponse
    {
        $validated = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ], [
            'to.after_or_equal' => 'Tanggal akhir tidak boleh sebelum tanggal awal.',
        ]);

        $timezone = (string) config('sanmal.reporting_timezone');
        $start = isset($validated['from']) ? Carbon::parse($validated['from'], $timezone)->startOfDay() : null;
        $end = isset($validated['to']) ? Carbon::parse($validated['to'], $timezone)->startOfDay() : null;

        if ($start !== null && $end === null) {
            $end = $start->copy();
        } elseif ($end !== null && $start === null) {
            $start = $end->copy();
        }

        $period = $start !== null && $end !== null
            ? ReportFileName::period($start, $end)
            : 'semua-periode';

        $slug = Str::slug($project->code ?: $project->name) ?: 'proyek-'.$project->id;
        $workbook = $builder->build($project, $start, $end);

        $detailRowsCount = max(0, count(iterator_to_array($workbook->sheets()[1]->generator())) - 1);
        if ($emptyRedirect = EmptyExportGuard::redirectIfEmpty($detailRowsCount)) {
            return $emptyRedirect;
        }

        $response = Excel::download(
            $workbook,
            ReportFileName::admin('timesheet-'.$slug, $period),
        );
        $response->headers->set('Cache-Control', 'private, no-store, no-cache, must-revalidate');

        return $response;
    }
}
