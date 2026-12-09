<?php

namespace App\Livewire\Rekening;

use App\Models\Account;
use App\Models\Agent;
use App\Models\AgentSupplier;
use App\Models\Customer;
use App\Services\AccountDocumentStore;
use App\Services\AccountListQuery;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

#[Layout('layouts.app.sidebar')]
#[Title('Manajemen Rekening')]
class AccountCrud extends Component
{
    use WithFileUploads, WithPagination;

    /** Folder on the public disk holding account documents. */
    public const DOCUMENT_DIRECTORY = 'accounts/documents';

    public string $search = '';

    public string $sortField = 'created_at';

    public string $sortDirection = 'desc';

    public int $perPage = 10;

    public string $filterStatus = '';

    public string $filterAgent = '';

    public string $filterAgentSupplier = '';

    // Form fields
    #[Locked]
    public ?string $editId = null;

    public string $customer_id = '';

    public string $agent_id = '';

    public string $agent_supplier_id = '';

    // Inline agent supplier form
    public bool $showNewSupplierForm = false;

    public string $new_supplier_name = '';

    public string $new_supplier_contact = '';

    public string $bank_name = '';

    public string $branch = '';

    public string $account_number = '';

    public ?string $opening_date = null;

    public ?string $expired_on = null;

    public string $note = '';

    public ?string $mobile_banking = '';

    public $cover_buku; // File upload property

    /** New document uploads (PDF or image) waiting to be stored. @var array<int, \Illuminate\Http\UploadedFile> */
    public array $documents = [];

    /** Documents already stored for the account being edited. @var list<string> */
    #[Locked]
    public array $existingDocuments = [];

    public string $status = 'aktif';

    public bool $is_vip = false;

    public bool $showModal = false;

    public bool $showDeleteModal = false;

    #[Locked]
    public ?string $deleteId = null;

    // Bulk Delete
    public array $selected = [];

    public bool $selectAll = false;

    public bool $showBulkDeleteModal = false;

    // View Modal
    public bool $showViewModal = false;

    #[Locked]
    public ?Account $viewingAccount = null;

    public function getBanksProperty(): array
    {
        return [
            'BCA' => 'Bank Central Asia (BCA)',
	    'BCA Blue' => 'Bank Centar Asie BLUE (BCA BLUE)',
            'BRI' => 'Bank Rakyat Indonesia (BRI)',
            'MANDIRI' => 'Bank Mandiri',
            'BNI' => 'Bank Negara Indonesia (BNI)',
            'BTN' => 'Bank Tabungan Negara (BTN)',
            'CIMB' => 'CIMB Niaga',
            'DANAMON' => 'Bank Danamon',
            'PERMATA' => 'Bank Permata',
            'BSI' => 'Bank Syariah Indonesia (BSI)',
            'PANIN' => 'Panin Bank',
            'MAYBANK' => 'Maybank Indonesia',
            'OCBC' => 'OCBC NISP',
            'MEGA' => 'Bank Mega',
            'INA' => 'Bank Ina',
            'SAMPOERNA' => 'Bank Sampoerna',
            'NOBU' => 'Bank Nobu',
            'UOB' => 'Bank UOB',
            'SINARMAS' => 'Bank Sinarmas',
            'LAINNYA' => 'Lainnya',
        ];
    }

    protected function rules(): array
    {
        return [
            'customer_id' => 'required|exists:customers,id',
            'agent_id' => 'nullable|exists:agents,id',
            'agent_supplier_id' => 'nullable|exists:agent_suppliers,id',
            'bank_name' => 'required|string|max:100',
            'branch' => 'nullable|string|max:100',
            'account_number' => 'required|string|max:50|unique:accounts,account_number,'.$this->editId,
            'opening_date' => 'nullable|date',
            'expired_on' => 'nullable|date|after_or_equal:opening_date',
            'note' => 'nullable|string',
            'mobile_banking' => 'nullable|string',
            'cover_buku' => 'nullable|image|max:2048', // 2MB Max
            ...AccountDocumentStore::rules(),
            'status' => 'required|in:aktif,bermasalah,nonaktif',
        ];
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedFilterStatus(): void
    {
        $this->resetPage();
    }

    public function updatedFilterAgent(): void
    {
        $this->resetPage();
    }

    public function updatedFilterAgentSupplier(): void
    {
        $this->resetPage();
    }

    public function sortBy(string $field): void
    {
        if ($this->sortField === $field) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortField = $field;
            $this->sortDirection = 'asc';
        }
    }

    public function openModal(?string $id = null): void
    {
        $this->resetValidation();
        $this->editId = $id;
        $this->reset(['showNewSupplierForm', 'new_supplier_name', 'new_supplier_contact', 'documents', 'existingDocuments']);

        if ($id) {
            $account = Account::findOrFail($id);
            $this->customer_id = $account->customer_id;
            $this->agent_id = $account->agent_id ?? '';
            $this->agent_supplier_id = $account->agent_supplier_id ?? '';
            $this->bank_name = $account->bank_name;
            $this->branch = $account->branch ?? '';
            $this->account_number = $account->account_number;
            $this->opening_date = $account->opening_date?->format('Y-m-d');
            $this->expired_on = $account->expired_on?->format('Y-m-d');
            $this->note = $account->note ?? '';
            $this->mobile_banking = $account->mobile_banking ?? '';
            $this->status = $account->status;
            $this->is_vip = $account->is_vip;
            $this->existingDocuments = array_values($account->documents ?? []);
        } else {
            $this->reset(['customer_id', 'agent_id', 'agent_supplier_id', 'bank_name', 'branch', 'account_number', 'opening_date', 'expired_on', 'note', 'mobile_banking', 'cover_buku']);
            $this->status = 'aktif';
            $this->is_vip = false;
        }

        $this->showModal = true;
    }

    public function closeModal(): void
    {
        $this->showModal = false;
        $this->reset(['editId', 'customer_id', 'agent_id', 'agent_supplier_id', 'bank_name', 'branch', 'account_number', 'opening_date', 'expired_on', 'note', 'mobile_banking', 'status', 'is_vip', 'cover_buku', 'documents', 'existingDocuments']);
        $this->reset(['showNewSupplierForm', 'new_supplier_name', 'new_supplier_contact']);
        $this->resetValidation();
    }

    public function saveNewSupplier(): void
    {
        $validated = $this->validate(
            [
                'new_supplier_name' => 'required|string|max:255|unique:agent_suppliers,name',
                'new_supplier_contact' => 'nullable|string|max:30',
            ],
            [
                'new_supplier_name.required' => 'Nama agent supplier wajib diisi.',
                'new_supplier_name.unique' => 'Nama agent supplier sudah terdaftar.',
                'new_supplier_contact.max' => 'No. kontak maksimal 30 karakter.',
            ]
        );

        $supplier = AgentSupplier::create([
            'name' => $validated['new_supplier_name'],
            'contact_number' => $validated['new_supplier_contact'] ?: null,
        ]);

        $this->agent_supplier_id = $supplier->id;
        $this->reset(['showNewSupplierForm', 'new_supplier_name', 'new_supplier_contact']);
        $this->resetValidation();

        session()->flash('success', 'Agent supplier berhasil ditambahkan.');
    }

    public function save(): void
    {
        $this->validate();

        $account = $this->editId !== null ? Account::query()->findOrFail($this->editId) : null;

        // Which files may be deleted is decided from what the database stores for this
        // account, never from the document list sent back by the browser.
        $stored = AccountDocumentStore::paths($account?->documents ?? [], self::DOCUMENT_DIRECTORY);
        $kept = array_values(array_intersect(
            $stored,
            AccountDocumentStore::paths($this->existingDocuments, self::DOCUMENT_DIRECTORY)
        ));
        $discarded = array_values(array_diff($stored, $kept));

        if (count($kept) + count($this->documents) > AccountDocumentStore::MAX_DOCUMENTS) {
            $this->addError('documents', 'Maksimal '.AccountDocumentStore::MAX_DOCUMENTS.' dokumen per rekening.');

            return;
        }

        $documents = $kept;

        foreach ($this->documents as $file) {
            $documents[] = AccountDocumentStore::store($file, self::DOCUMENT_DIRECTORY);
        }

        $data = [
            'customer_id' => $this->customer_id,
            'agent_id' => $this->agent_id ?: null,
            'agent_supplier_id' => $this->agent_supplier_id ?: null,
            'bank_name' => $this->bank_name,
            'branch' => $this->branch ?: null,
            'account_number' => $this->account_number,
            'opening_date' => $this->opening_date ?: null,
            'expired_on' => $this->expired_on ?: null,
            'note' => $this->note ?: null,
            'mobile_banking' => $this->mobile_banking ?: null,
            'status' => $this->status,
            'is_vip' => $this->is_vip,
            'documents' => $documents !== [] ? array_values($documents) : null,
        ];

        if ($this->cover_buku) {
            $data['cover_buku'] = $this->cover_buku->store('accounts', 'public');
        }

        DB::transaction(function () use ($account, $data): void {
            if ($account !== null) {
                $account->update($data);
            } else {
                Account::create($data);
            }
        });

        // Only remove files once the database write succeeded, so a failed save never
        // leaves rows pointing at missing files.
        if ($discarded !== []) {
            Storage::disk('public')->delete($discarded);
        }

        session()->flash('success', $this->editId
            ? 'Rekening berhasil diperbarui.'
            : 'Rekening berhasil ditambahkan.');

        $this->closeModal();
    }

    public function removeExistingDocument(int $index): void
    {
        if (! isset($this->existingDocuments[$index])) {
            return;
        }

        unset($this->existingDocuments[$index]);

        $this->existingDocuments = array_values($this->existingDocuments);
    }

    public function removeNewDocument(int $index): void
    {
        if (! isset($this->documents[$index])) {
            return;
        }

        unset($this->documents[$index]);

        $this->documents = array_values($this->documents);
    }

    public function confirmDelete(string $id): void
    {
        $this->deleteId = $id;
        $this->showDeleteModal = true;
    }

    public function delete(): void
    {
        if ($this->deleteId) {
            $account = Account::findOrFail($this->deleteId);

            $paths = AccountDocumentStore::paths($account->documents ?? [], self::DOCUMENT_DIRECTORY);

            if ($paths !== []) {
                Storage::disk('public')->delete($paths);
            }

            $account->delete();
            session()->flash('success', 'Rekening berhasil dihapus.');
        }

        $this->showDeleteModal = false;
        $this->deleteId = null;
    }

    public function cancelDelete(): void
    {
        $this->showDeleteModal = false;
        $this->deleteId = null;
    }

    public function view(string $id): void
    {
        $this->viewingAccount = Account::with(['customer', 'agent', 'agentSupplier'])->findOrFail($id);
        $this->showViewModal = true;
    }

    public function closeViewModal(): void
    {
        $this->showViewModal = false;
        $this->viewingAccount = null;
    }

    public function getRowsQuery()
    {
        return (new AccountListQuery(
            search: trim($this->search),
            status: $this->filterStatus,
            agentId: $this->filterAgent,
            agentSupplierId: $this->filterAgentSupplier,
            sort: $this->sortField,
            direction: $this->sortDirection,
        ))->query();
    }

    /**
     * PDF export URL carrying the filters and sort order currently on screen, so the
     * downloaded file matches the table the user is looking at.
     */
    public function exportUrl(string $format): string
    {
        return route('rekening.accounts.export.'.$format, array_filter([
            'search' => trim($this->search),
            'status' => $this->filterStatus,
            'agent' => $this->filterAgent,
            'agent_supplier' => $this->filterAgentSupplier,
            'sort' => $this->sortField,
            'direction' => $this->sortDirection,
        ], fn (string $value) => $value !== ''));
    }

    public function updatedSelectAll($value): void
    {
        if ($value) {
            $this->selected = $this->getRowsQuery()->paginate($this->perPage)->pluck('id')->map(fn ($id) => (string) $id)->toArray();
        } else {
            $this->selected = [];
        }
    }

    public function updatedSelected(): void
    {
        $this->selectAll = false;
    }

    public function confirmBulkDelete(): void
    {
        if (! empty($this->selected)) {
            $this->showBulkDeleteModal = true;
        }
    }

    public function bulkDelete(): void
    {
        Account::whereIn('id', $this->selected)->delete();

        session()->flash('success', count($this->selected).' rekening berhasil dihapus.');

        $this->selected = [];
        $this->selectAll = false;
        $this->showBulkDeleteModal = false;
    }

    public function cancelBulkDelete(): void
    {
        $this->showBulkDeleteModal = false;
    }

    public function printDetailPdf(string $id)
    {
        $account = Account::with(['customer', 'agent'])->findOrFail($id);
        $pdf = Pdf::loadView('exports.account-detail-pdf', ['account' => $account]);
        $pdf->setPaper('a4', 'portrait');

        return response()->streamDownload(function () use ($pdf) {
            echo $pdf->output();
        }, 'account_'.$account->account_number.'.pdf');
    }

    public function render()
    {
        $accounts = $this->getRowsQuery()->paginate($this->perPage);

        return view('livewire.rekening.account-crud', [
            'accounts' => $accounts,
            'customers' => Customer::orderBy('full_name')->get(),
            'agents' => Agent::orderBy('agent_name')->get(),
            'agentSuppliers' => AgentSupplier::orderBy('name')->get(),
            'exportPdfUrl' => $this->exportUrl('pdf'),
            'exportXlsxUrl' => $this->exportUrl('xlsx'),
        ]);
    }
}
