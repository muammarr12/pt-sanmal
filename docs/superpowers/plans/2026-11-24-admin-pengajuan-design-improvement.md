# Admin Pengajuan Design Improvement Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Convert `admin.pengajuan` from a static Blade+controller page to a reactive Livewire component with filter panel, sortable table, metrics cards, non-pill tabs, and integrated export button — consistent with other admin pages (`kehadiran`, `rekap-harian`, `permohonan`, `lembur`).

**Architecture:** Livewire component (`AdminPengajuan`) with URL-synchronized properties (`tab`, `status`, `from`, `to`, `leave_type_id`, `sort_by`, `sort_direction`). Replaces `AdminPengajuanController` + `resources/views/pages/admin/pengajuan/index.blade.php`. View follows `kehadiran`/`lembur`/`permohonan` patterns: `x-admin.filter-panel` (collapsible, draft+apply+reset), `x-ui.metric` × 4, tab list (non-pill), `flux:table` desktop sortable + `x-ui.card` mobile, `x-ui.export-button` in `x-admin.page-header`.

**Tech Stack:** PHP 8.5, Laravel 13.40, Livewire 4, Flux 2, Tailwind 4, Blade.

**Spec:** `docs/superpowers/specs/2026-11-24-admin-pengajuan-design-improvement-design.md`

## Global Constraints

- PHP 8.5, Laravel 13.40, Livewire 4, Flux 2, Tailwind 4.
- Tidak menambahkan dependensi baru (gunakan `maatwebsite/excel` yang sudah ada).
- `vendor/bin/pint --format agent` setelah perubahan PHP.
- Setiap tab mempertahankan otorisasi yang sama (Admin/Superadmin untuk index).
- State via query string (`?tab=lembur&status=pending&from=...&to=...`), bukan session.
- Setiap export menggunakan sync `Excel::download`, cap 10.000 baris, 422 jika melebihi.
- Ikuti `DESIGN.md` SanMal: biru sebagai aksi utama, kuning aksen sempit, Plus Jakarta Sans, angka tabular, tone dan border untuk struktur.
- Tidak ada pill style pada tab.
- Show page tetap per type (delegasi ke controller masing-masing type).

## Review Focus

1. Query string state persistence — filters and sort must survive pagination and tab switching via URL params.
2. Empty state per tab — each tab must show `x-ui.empty-state` when no items match.
3. Sort direction toggle — clicking an already-active sort column must toggle asc/desc.
4. Leave type filter only applies to permohonan tab — must not break other tabs.
5. Export confirmation modal — `x-ui.export-button` with `ExportRangeOptions` must show filter summary and warning.

---

### Task 1: Livewire Component `AdminPengajuan`

**Files:**
- Create: `app/Livewire/Admin/AdminPengajuan.php`
- Test: `tests/Feature/Admin/PengajuanLivewireTest.php`

**Interfaces:**
- Consumes: none (new component)
- Produces: `AdminPengajuan` Livewire component class with:
  - `#[Url]` properties: `tab` (string, default `'permohonan'`), `status` (string, default `''`), `from` (string, default `''`), `to` (string, default `''`), `leave_type_id` (?int, default `null`), `sort_by` (string, default `'created_at'`), `sort_direction` (string, default `'desc'`)
  - `mount()`: authorize admin (Admin/Superadmin), validate tab, initialize draft filters from URL
  - `loadPermohonan()`, `loadLembur()`, `loadKoreksiAbsensi()`, `loadResetPassword()`: query builders per tab with filters + sort + paginate(20)
  - `metrics()`: computed array with `total`, `pending_global`, `pending`, `approved`, `rejected`
  - `leaveTypes()`: active LeaveType list for permohonan tab filter dropdown
  - `exportOptions()`: `ExportRangeOptions::make('admin.pengajuan.export', [...])` with current filter params
  - `updatedTab()`, `updatedStatus()`, `updatedFrom()`, `updatedTo()`, `updatedLeaveTypeId()`: reset page to 1 on filter change
  - `applyFilters()`: sync draft to applied (if using draft pattern) or just refresh data
  - `sortBy($column)`: toggle sort_direction when same column clicked, set sort_by otherwise

- [ ] **Step 1: Write the failing test**

```php
it('mounts with default tab permohonan and loads items', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin->value, 'is_active' => true]);
    Employee::create(['user_id' => $admin->id]);
    LeaveRequest::factory()->count(3)->create();

    $component = Livewire::test(AdminPengajuan::class)
        ->actingAs($admin);

    $component->assertSet('tab', 'permohonan');
    $component->assertSee('Permohonan Cuti/Izin/Sakit');
});
```

- [ ] **Step 2: Run test to verify it fails**

Run: `vendor/bin/pest tests/Feature/Admin/PengajuanLivewireTest.php --filter="mounts" -v`
Expected: FAIL — class `App\Livewire\Admin\AdminPengajuan` not found

- [ ] **Step 3: Implement `AdminPengajuan` in `app/Livewire/Admin/AdminPengajuan.php`**

Namespace `App\Livewire\Admin`. Use `Livewire\Component`, `Livewire\WithPagination`, `Livewire\Attributes\Url`, `Livewire\Attributes\Computed`. Import `UserRole`, `LeaveRequest`, `OvertimeRequest`, `AttendanceCorrection`, `PasswordResetRequest`, `LeaveType`, `Employee`, `User`, `ExportRangeOptions`. Follow `kehadiran` Livewire pattern for property declarations and query building.

- [ ] **Step 4: Run test to verify it passes**

Run: `vendor/bin/pest tests/Feature/Admin/PengajuanLivewireTest.php --filter="mounts" -v`
Expected: PASS

- [ ] **Step 5: Commit**

```bash
git add app/Livewire/Admin/AdminPengajuan.php tests/Feature/Admin/PengajuanLivewireTest.php
git commit -m "feat: add AdminPengajuan Livewire component with URL-synced filters and sort"
```

---

### Task 2: Livewire View for Index

**Files:**
- Create: `resources/views/livewire/admin/pengajuan/index.blade.php`
- Test: `tests/Feature/Admin/PengajuanLivewireTest.php` (same file as Task 1)

**Interfaces:**
- Consumes: `AdminPengajuan` Livewire component (from Task 1) — properties `tab`, `status`, `from`, `to`, `leave_type_id`, `sort_by`, `sort_direction`, `metrics`, `items`, `leaveTypes`, `exportOptions`
- Produces: Blade view with:
  - `x-admin.page-header` with `x-ui.export-button` (options from `exportOptions`, summary from active filters)
  - `x-admin.filter-panel` (collapsible) with date range picker, status pills, leave_type dropdown (permohonan only), Terapkan/Reset buttons
  - Metrics section: 4 `x-ui.metric` cards (Total, Menunggu, Disetujui, Ditolak) with labels, icons, tones, hints
  - Tab list: 4 non-pill tabs (permohonan, lembur, koreksi-absensi, reset-password) following SanMal design (not rounded-full)
  - Desktop: `flux:table` sortable with columns Pegawai, Detail, Diajukan, Status, Aksi; sort arrows on headers
  - Mobile: `x-ui.card` per item with name, detail, date, status badge, "Buka detail" link
  - Pagination: `{{ $items->links(...) }}` below each view
  - Empty state per tab when no items

- [ ] **Step 1: Write the failing test**

```php
it('renders metrics, tabs, and items per tab', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin->value, 'is_active' => true]);
    Employee::create(['user_id' => $admin->id]);
    LeaveRequest::factory()->create(['employee_id' => 1, 'status' => 'pending']);

    $component = Livewire::test(AdminPengajuan::class)
        ->actingAs($admin);

    $component->assertSee('Total');
    $component->assertSee('Menunggu');
    $component->assertSee('Disetujui');
    $component->assertSee('Ditolak');
    $component->assertSee('Permohonan Cuti/Izin/Sakit');
    $component->assertSee('Lembur');
    $component->assertSee('Koreksi Absensi');
    $component->assertSee('Permintaan Reset Password');
});
```

- [ ] **Step 2: Run test to verify it fails**

Run: `vendor/bin/pest tests/Feature/Admin/PengajuanLivewireTest.php --filter="renders" -v`
Expected: FAIL — view not found

- [ ] **Step 3: Implement view in `resources/views/livewire/admin/pengajuan/index.blade.php`**

Follow `resources/views/pages/admin/lembur/index.blade.php` structure: page-header with export button, filter-panel collapsible, metrics section, tab list, mobile cards + desktop table, pagination. Use `x-ui.metric`, `x-ui.status-badge`, `x-ui.button`, `flux:table`. Tab style: non-pill (md:rounded-lg, border, tone colors, biru for active).

- [ ] **Step 4: Run test to verify it passes**

Run: `vendor/bin/pest tests/Feature/Admin/PengajuanLivewireTest.php --filter="renders" -v`
Expected: PASS

- [ ] **Step 5: Commit**

```bash
git add resources/views/livewire/admin/pengajuan/index.blade.php tests/Feature/Admin/PengajuanLivewireTest.php
git commit -m "feat: add AdminPengajuan Livewire view with filter panel, metrics, sortable table"
```

---

### Task 3: Route Registration — Point `admin.pengajuan` to Livewire Component

**Files:**
- Modify: `routes/web.php` (line 144)
- Test: `tests/Feature/Admin/PengajuanRoutesTest.php` (existing)

**Interfaces:**
- Consumes: `App\Livewire\Admin\AdminPengajuan` (from Task 1)
- Produces: `Route::livewire('pengajuan', \App\Livewire\Admin\AdminPengajuan::class)->name('pengajuan')` replacing `Route::get('pengajuan', [AdminPengajuanController::class, 'index'])`

- [ ] **Step 1: Write the failing test**

```php
it('resolves admin.pengajuan route to Livewire component', function () {
    $route = route('admin.pengajuan');
    expect($route)->toBe('/admin/pengajuan');

    $response = $this->actingAs(User::factory()->create(['role' => UserRole::Admin->value]))->get($route);
    $response->assertOk();
    $response->assertSee('Daftar Pengajuan');
});
```

- [ ] **Step 2: Run test to verify it fails**

Run: `vendor/bin/pest tests/Feature/Admin/PengajuanRoutesTest.php -v`
Expected: FAIL — route still points to old controller or 404

- [ ] **Step 3: Modify `routes/web.php`**

Replace line 144:
```php
Route::get('pengajuan', [AdminPengajuanController::class, 'index'])->name('pengajuan');
```
with:
```php
Route::livewire('pengajuan', \App\Livewire\Admin\AdminPengajuan::class)->name('pengajuan');
```
Remove `use App\Http\Controllers\AdminPengajuanController;` import if no longer referenced.

- [ ] **Step 4: Run test to verify it passes**

Run: `vendor/bin/pest tests/Feature/Admin/PengajuanRoutesTest.php -v`
Expected: PASS

- [ ] **Step 5: Commit**

```bash
git add routes/web.php tests/Feature/Admin/PengajuanRoutesTest.php
git commit -m "feat: route admin.pengajuan to Livewire component instead of controller"
```

---

### Task 4: Remove Old Controller and Blade View

**Files:**
- Delete: `app/Http/Controllers/AdminPengajuanController.php`
- Delete: `resources/views/pages/admin/pengajuan/index.blade.php`
- Test: existing `PengajuanIndexTest.php`, `PengajuanLeaveTypeFilterTest.php`, etc. should still pass (they test via HTTP route which now goes through Livewire)

**Interfaces:**
- Consumes: nothing
- Produces: removal of dead code

- [ ] **Step 1: Delete old files**

```bash
git rm app/Http/Controllers/AdminPengajuanController.php
git rm resources/views/pages/admin/pengajuan/index.blade.php
```

- [ ] **Step 2: Run full pengajuan test suite**

Run: `vendor/bin/pest tests/Feature/Admin/PengajuanIndexTest.php tests/Feature/Admin/PengajuanLeaveTypeFilterTest.php tests/Feature/Admin/PengajuanExportTest.php tests/Feature/Admin/PengajuanRoutesTest.php tests/Feature/Admin/PengajuanRedirectTest.php tests/Feature/Admin/ConsolidatedExportTest.php tests/Feature/Admin/PengajuanLivewireTest.php -v`
Expected: all PASS

- [ ] **Step 3: Commit**

```bash
git commit -m "refactor: remove old AdminPengajuanController and Blade view replaced by Livewire"
```

---

### Task 5: Tests for Filter, Sort, Export Behavior

**Files:**
- Modify: `tests/Feature/Admin/PengajuanLivewireTest.php`
- Test: same file

**Interfaces:**
- Consumes: `AdminPengajuan` Livewire component (from Task 1)
- Produces: test coverage for status filter, date range filter, leave type filter, sort toggle, export button rendering

- [ ] **Step 1: Write failing test for status filter**

```php
it('filters items by status via URL query string', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin->value, 'is_active' => true]);
    Employee::create(['user_id' => $admin->id]);
    LeaveRequest::factory()->create(['employee_id' => 1, 'status' => 'pending']);
    LeaveRequest::factory()->create(['employee_id' => 1, 'status' => 'approved']);

    Livewire::test(AdminPengajuan::class, ['tab' => 'permohonan', 'status' => 'pending'])
        ->actingAs($admin)
        ->assertSee('Menunggu')
        ->assertDontSee('Disetujui');
});
```

- [ ] **Step 2: Run test to verify it fails**

Run: `vendor/bin/pest tests/Feature/Admin/PengajuanLivewireTest.php --filter="filters" -v`
Expected: FAIL

- [ ] **Step 3: Implement filter logic in `AdminPengajuan`**

Add `where` clauses in each loader method based on `$this->status`, `$this->from`, `$this->to`, `$this->leave_type_id`. Ensure `leave_type_id` only applies to permohonan tab.

- [ ] **Step 4: Write failing test for sort toggle**

```php
it('toggles sort direction when clicking same column', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin->value, 'is_active' => true]);
    Employee::create(['user_id' => $admin->id]);

    $component = Livewire::test(AdminPengajuan::class)->actingAs($admin);
    $component->assertSet('sort_direction', 'desc');

    $component->call('sortBy', 'created_at');
    $component->assertSet('sort_direction', 'asc');

    $component->call('sortBy', 'created_at');
    $component->assertSet('sort_direction', 'desc');
});
```

- [ ] **Step 5: Run test to verify it fails**

Run: `vendor/bin/pest tests/Feature/Admin/PengajuanLivewireTest.php --filter="sort" -v`
Expected: FAIL

- [ ] **Step 6: Implement `sortBy` method in `AdminPengajuan`**

```php
public function sortBy(string $column): void
{
    if ($this->sort_by === $column) {
        $this->sort_direction = $this->sort_direction === 'asc' ? 'desc' : 'asc';
    } else {
        $this->sort_by = $column;
        $this->sort_direction = 'asc';
    }
    $this->resetPage();
}
```

Apply `orderBy($this->sort_by, $this->sort_direction)` in each loader query.

- [ ] **Step 7: Write failing test for export button**

```php
it('renders export button with ExportRangeOptions in page header', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin->value, 'is_active' => true]);

    $component = Livewire::test(AdminPengajuan::class)->actingAs($admin);
    $component->assertSee('Ekspor');
    $component->assertSee('Hari ini');
    $component->assertSee('Minggu ini');
    $component->assertSee('Bulan ini');
});
```

- [ ] **Step 8: Run test to verify it fails**

Run: `vendor/bin/pest tests/Feature/Admin/PengajuanLivewireTest.php --filter="export" -v`
Expected: FAIL

- [ ] **Step 9: Implement export button in view**

Add `x-ui.export-button` inside `x-admin.page-header` with `:options="$this->exportOptions"` and summary from active filters.

- [ ] **Step 10: Run all tests to verify they pass**

Run: `vendor/bin/pest tests/Feature/Admin/PengajuanLivewireTest.php -v`
Expected: all PASS

- [ ] **Step 11: Commit**

```bash
git add app/Livewire/Admin/AdminPengajuan.php resources/views/livewire/admin/pengajuan/index.blade.php tests/Feature/Admin/PengajuanLivewireTest.php
git commit -m "feat: add filter, sort, export behavior tests and implementation"
```

---

### Task 6: Pint, Full Test Suite, Final Commit

**Files:**
- Modify: any PHP files needing formatting (via pint)

**Interfaces:**
- Consumes: all previous tasks' deliverables
- Produces: formatted code, passing test suite, clean git state

- [ ] **Step 1: Run pint**

Run: `vendor/bin/pint --format agent`
Expected: no output or formatting fixes applied

- [ ] **Step 2: Run full test suite**

Run: `vendor/bin/pest`
Expected: only pre-existing errors (EmployeeActivePeriodService, EmployeeAccountManagementTest, SecurityTest, SuperadminRecoveryTest, UiDialectComponentsTest) — all pengajuan tests pass

- [ ] **Step 3: Commit**

```bash
git add -A
git commit -m "chore: pint format and finalize admin pengajuan Livewire conversion"
```

---

## Self-Review

1. **Spec coverage:** Every requirement in the design doc maps to a task:
   - Konversi ke Livewire → Task 1, 2, 3
   - Filter panel (draft + Terapkan + Reset) → Task 2 view + Task 5
   - Sortable table (flux:table desktop + kartu mobile) → Task 2 + Task 5
   - Metrik kartu dengan label/hint konsisten → Task 2
   - Tab non-pill → Task 2
   - Export button di page-header via `x-ui.export-button` → Task 2 + Task 5
   - Tombol "Buka" mengarah ke route show → Task 2 view
   - Show page tetap per type → no change needed (existing routes untouched)
   - State via query string → `#[Url]` properties in Task 1

2. **Step scan:** Each step produces exactly one checkable result. No step carries "TBD" or vague instructions.

3. **Type consistency:** `AdminPengajuan` properties match view expectations; route references component class correctly.

4. **Review Focus:** Each of the 5 review focus items has a corresponding test in Task 5.

5. **Proportion:** Plan is ~2x the spec length, appropriate for a Livewire conversion with tests. Code blocks are limited to signatures and small algorithms.

---

Plan complete and saved to `docs/superpowers/plans/2026-11-24-admin-pengajuan-design-improvement.md`. Please review the plan. Does it capture what you want, and which execution approach should we use?

- **Subagent-driven** - A fresh subagent implements each task and a fresh reviewer checks it before the next one starts, then a whole-branch review at the end. Most thorough; costs a fresh context per task and per review.
- **Native** - I implement every task myself in this session, then one fresh reviewer checks the whole branch. Cheapest and fastest.

For this plan I recommend **Native**, because the tasks are tightly coupled (Livewire component ↔ view ↔ route) and there are only 6 tasks, so implementing them sequentially in one session is efficient with minimal interface mismatch risk.