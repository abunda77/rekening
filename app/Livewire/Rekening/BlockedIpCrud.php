<?php

namespace App\Livewire\Rekening;

use App\Models\ActivityLog;
use App\Models\BlockedIp;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app.sidebar')]
#[Title('Blocked IPs')]
class BlockedIpCrud extends Component
{
    use WithPagination;

    /**
     * Columns the table may be sorted by.
     */
    private const SORTABLE = ['ip_address', 'hits', 'blocked_until', 'last_hit_at', 'created_at'];

    public string $search = '';

    public string $filterState = '';

    public string $sortField = 'created_at';

    public string $sortDirection = 'desc';

    public int $perPage = 15;

    // Form fields
    public ?string $editId = null;

    public string $ipAddress = '';

    public string $reason = '';

    public string $blockedUntil = '';

    public bool $permanent = true;

    public bool $showModal = false;

    // Delete confirmation
    public bool $showDeleteModal = false;

    public ?string $deleteId = null;

    // View modal
    public bool $showViewModal = false;

    public ?BlockedIp $viewingBlock = null;

    public function mount(): void
    {
        $this->authorizeAccess();

        // The Activity screen links here with ?ip=... to prefill the form.
        $ip = trim((string) request()->query('ip', ''));

        if ($ip === '') {
            return;
        }

        $existing = BlockedIp::query()->where('ip_address', $ip)->first();

        if ($existing) {
            $this->openModal($existing->getKey());

            return;
        }

        $this->openModal();
        $this->ipAddress = $ip;
        $this->reason = 'Diblokir dari menu Activity.';
    }

    protected function rules(): array
    {
        return [
            'ipAddress' => [
                'required',
                'string',
                'max:45',
                'ip',
                Rule::unique('blocked_ips', 'ip_address')->ignore($this->editId),
            ],
            'reason' => ['nullable', 'string', 'max:255'],
            'blockedUntil' => $this->permanent
                ? ['nullable', 'date', 'after:now']
                : ['required', 'date', 'after:now'],
        ];
    }

    /**
     * Indonesian validation messages.
     *
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'ipAddress.required' => 'Alamat IP wajib diisi.',
            'ipAddress.ip' => 'Format alamat IP tidak valid.',
            'ipAddress.max' => 'Alamat IP maksimal 45 karakter.',
            'ipAddress.unique' => 'Alamat IP ini sudah ada pada daftar blokir.',
            'reason.max' => 'Alasan maksimal 255 karakter.',
            'blockedUntil.required' => 'Tanggal berakhir wajib diisi untuk blokir sementara.',
            'blockedUntil.date' => 'Tanggal berakhir tidak valid.',
            'blockedUntil.after' => 'Tanggal berakhir harus setelah waktu sekarang.',
        ];
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedFilterState(): void
    {
        $this->resetPage();
    }

    public function updatedPerPage(): void
    {
        $this->resetPage();
    }

    public function sortBy(string $field): void
    {
        if (! in_array($field, self::SORTABLE, true)) {
            return;
        }

        if ($this->sortField === $field) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortField = $field;
            $this->sortDirection = 'desc';
        }
    }

    public function openModal(?string $id = null): void
    {
        $this->authorizeAccess();
        $this->resetValidation();
        $this->editId = $id;

        if ($id) {
            $blocked = BlockedIp::findOrFail($id);

            $this->ipAddress = $blocked->ip_address;
            $this->reason = $blocked->reason ?? '';
            $this->permanent = $blocked->blocked_until === null;
            $this->blockedUntil = $blocked->blocked_until?->format('Y-m-d\TH:i') ?? '';
        } else {
            $this->reset(['ipAddress', 'reason', 'blockedUntil']);
            $this->permanent = true;
        }

        $this->showModal = true;
    }

    /**
     * Prefill the form for an IP suggested by the candidate list.
     */
    public function blockCandidate(string $ip): void
    {
        $this->authorizeAccess();
        $this->openModal();
        $this->ipAddress = $ip;
        $this->reason = 'Terlalu banyak permintaan gagal pada menu Activity.';
    }

    public function closeModal(): void
    {
        $this->showModal = false;
        $this->reset(['editId', 'ipAddress', 'reason', 'blockedUntil']);
        $this->permanent = true;
        $this->resetValidation();
    }

    public function save(): void
    {
        $this->authorizeAccess();
        $this->validate();

        if (trim($this->ipAddress) === (string) request()->ip()) {
            $this->addError('ipAddress', 'Anda tidak dapat memblokir alamat IP yang sedang Anda gunakan.');

            return;
        }

        $data = [
            'ip_address' => trim($this->ipAddress),
            'reason' => $this->reason !== '' ? $this->reason : null,
            'blocked_until' => $this->permanent || $this->blockedUntil === ''
                ? null
                : Carbon::parse($this->blockedUntil),
        ];

        if ($this->editId) {
            BlockedIp::findOrFail($this->editId)->update($data);
            session()->flash('success', 'Daftar blokir IP berhasil diperbarui.');
        } else {
            $data['blocked_by'] = auth()->id();
            $data['blocked_by_name'] = auth()->user()?->name;
            BlockedIp::create($data);
            session()->flash('success', 'Alamat IP berhasil diblokir.');
        }

        $this->closeModal();
    }

    public function toggleActive(string $id): void
    {
        $this->authorizeAccess();

        $blocked = BlockedIp::findOrFail($id);
        $blocked->update(['is_active' => ! $blocked->is_active]);

        session()->flash('success', $blocked->is_active
            ? 'Blokir IP diaktifkan kembali.'
            : 'Blokir IP dinonaktifkan.');
    }

    public function confirmDelete(string $id): void
    {
        $this->authorizeAccess();

        $this->deleteId = $id;
        $this->showDeleteModal = true;
    }

    public function cancelDelete(): void
    {
        $this->showDeleteModal = false;
        $this->deleteId = null;
    }

    public function delete(): void
    {
        $this->authorizeAccess();

        if ($this->deleteId) {
            BlockedIp::findOrFail($this->deleteId)->delete();
            session()->flash('success', 'Entri blokir IP berhasil dihapus.');
        }

        $this->showDeleteModal = false;
        $this->deleteId = null;
    }

    public function view(string $id): void
    {
        $this->authorizeAccess();

        $this->viewingBlock = BlockedIp::with('blocker')->findOrFail($id);
        $this->showViewModal = true;
    }

    public function closeViewModal(): void
    {
        $this->showViewModal = false;
        $this->viewingBlock = null;
    }

    /**
     * Rows of the blocked IP table, filtered and sorted.
     */
    public function getRowsQuery()
    {
        return BlockedIp::query()
            ->with('blocker')
            ->search($this->search)
            ->filterState($this->filterState)
            ->orderBy($this->sortField, $this->sortDirection);
    }

    /**
     * IP addresses with the most failed responses in the detection window.
     *
     * Suggestions only: an administrator still decides whether to block them.
     *
     * @return Collection<int, object>
     */
    public function candidates()
    {
        $hours = (int) config('ip-blocking.candidate_window_hours', 24);
        $minimum = (int) config('ip-blocking.candidate_min_failures', 5);

        return ActivityLog::query()
            ->select('ip_address', DB::raw('count(*) as failures'), DB::raw('max(created_at) as last_seen'))
            ->where('status_code', '>=', 400)
            ->where('created_at', '>=', now()->subHours($hours))
            ->whereNotIn('ip_address', BlockedIp::query()->select('ip_address'))
            ->groupBy('ip_address')
            ->havingRaw('count(*) >= ?', [$minimum])
            ->orderByDesc('failures')
            ->limit((int) config('ip-blocking.candidate_limit', 10))
            ->get()
            ->each(function ($row) {
                $row->last_seen = Carbon::parse($row->last_seen);
            });
    }

    /**
     * Guard the screen and its actions; route middleware does not cover
     * Livewire action requests.
     */
    protected function authorizeAccess(): void
    {
        abort_unless(auth()->user()?->hasRole('Super Admin'), 403);
    }

    public function render()
    {
        return view('livewire.rekening.blocked-ip-crud', [
            'blockedIps' => $this->getRowsQuery()->paginate($this->perPage),
            'candidates' => $this->candidates(),
            'windowHours' => (int) config('ip-blocking.candidate_window_hours', 24),
            'minFailures' => (int) config('ip-blocking.candidate_min_failures', 5),
        ]);
    }
}
