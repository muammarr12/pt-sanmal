<?php

namespace App\Livewire\Admin\Forms;

use Livewire\Form;

/**
 * State filter draft untuk halaman pengajuan admin. Nilai draft disinkronkan
 * ke komponen (dan URL) hanya ketika pengguna menekan "Terapkan".
 */
class PengajuanFilterForm extends Form
{
    public string $status = '';

    public string $from = '';

    public string $to = '';

    public ?int $leave_type_id = null;

    public string $search = '';

    /**
     * Atur semua nilai draft ke komponen panggil dan reset halaman.
     * Digunakan oleh tombol Terapkan di filter drawer / toolbar.
     */
    public function apply(string $tab): void
    {
        // Nilai disalin oleh komponen ke properti publik/$-URL-nya sendiri.
        $this->resetValidation();
    }

    public function resetDraft(): void
    {
        $this->status = '';
        $this->from = '';
        $this->to = '';
        $this->leave_type_id = null;
        $this->search = '';
    }

    public function hasActiveFilters(string $tab): bool
    {
        return filled($this->status)
            || filled($this->from)
            || filled($this->to)
            || filled(trim($this->search))
            || ($tab === 'permohonan' && $this->leave_type_id !== null);
    }

    public function syncDraftFromApplied(
        string $status,
        string $from,
        string $to,
        ?int $leave_type_id,
        string $search,
    ): void {
        $this->status = $status;
        $this->from = $from;
        $this->to = $to;
        $this->leave_type_id = $leave_type_id;
        $this->search = $search;
    }
}
