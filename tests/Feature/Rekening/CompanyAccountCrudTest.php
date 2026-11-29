<?php

use App\Livewire\Rekening\CompanyAccountCrud;
use App\Models\Agent;
use App\Models\AgentSupplier;
use App\Models\CompanyAccount;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->user = User::factory()->create();
});

it('can access the company accounts page when authenticated', function () {
    $this->actingAs($this->user)
        ->get(route('rekening.company-accounts'))
        ->assertOk()
        ->assertSee('Rekening PT')
        ->assertSeeLivewire(CompanyAccountCrud::class);
});

it('creates a company account without customer and agent relationships', function () {
    Livewire::actingAs($this->user)
        ->test(CompanyAccountCrud::class)
        ->call('openModal')
        ->set('company_name', 'PT Mandiri Sejahtera')
        ->set('bank_name', 'BCA')
        ->set('account_number', '9876543210')
        ->call('save')
        ->assertHasNoErrors();

    $account = CompanyAccount::query()->where('account_number', '9876543210')->firstOrFail();

    expect($account->customer_id)->toBeNull()
        ->and($account->agent_id)->toBeNull()
        ->and($account->status)->toBe('aktif');
});

it('creates a company account with customer and agent relationships', function () {
    $customer = Customer::factory()->create();
    $agent = Agent::factory()->create();

    Livewire::actingAs($this->user)
        ->test(CompanyAccountCrud::class)
        ->call('openModal')
        ->set('customer_id', $customer->id)
        ->set('agent_id', $agent->id)
        ->set('company_name', 'PT Relasi Indonesia')
        ->set('bank_name', 'MANDIRI')
        ->set('account_number', '1122334455')
        ->call('save')
        ->assertHasNoErrors();

    $account = CompanyAccount::query()->where('account_number', '1122334455')->firstOrFail();

    expect($account->customer->is($customer))->toBeTrue()
        ->and($account->agent->is($agent))->toBeTrue()
        ->and($customer->companyAccounts->contains($account))->toBeTrue()
        ->and($agent->companyAccounts->contains($account))->toBeTrue();
});

it('sets relationships to null when related records are deleted', function () {
    $customer = Customer::factory()->create();
    $agent = Agent::factory()->create();
    $account = CompanyAccount::factory()->create([
        'customer_id' => $customer->id,
        'agent_id' => $agent->id,
    ]);

    $customer->delete();
    $agent->delete();

    expect($account->fresh()->customer_id)->toBeNull()
        ->and($account->fresh()->agent_id)->toBeNull();
});

it('can update and delete a company account', function () {
    $account = CompanyAccount::factory()->create(['company_name' => 'PT Lama']);

    Livewire::actingAs($this->user)
        ->test(CompanyAccountCrud::class)
        ->call('openModal', $account->id)
        ->set('company_name', 'PT Baru')
        ->call('save')
        ->assertHasNoErrors()
        ->call('confirmDelete', $account->id)
        ->call('delete');

    expect($account->fresh())->toBeNull();
});

it('can search company accounts by agent supplier name and contact number', function () {
    $supplier = AgentSupplier::factory()->create([
        'name' => 'PT Mitra Supplier',
        'contact_number' => '081299887766',
    ]);

    CompanyAccount::factory()->create([
        'company_name' => 'PT Sumber Dana',
        'account_number' => '6666000011',
        'agent_supplier_id' => $supplier->id,
    ]);
    CompanyAccount::factory()->create([
        'company_name' => 'PT Tanpa Supplier',
        'account_number' => '6666000022',
        'agent_supplier_id' => null,
    ]);

    Livewire::actingAs($this->user)
        ->test(CompanyAccountCrud::class)
        ->set('search', 'Mitra Supplier')
        ->assertSee('6666000011')
        ->assertDontSee('6666000022')
        ->set('search', '081299887766')
        ->assertSee('6666000011')
        ->assertDontSee('6666000022');
});

it('can search company accounts by mobile banking keyword', function () {
    CompanyAccount::factory()->create([
        'company_name' => 'PT Digital Nusantara',
        'account_number' => '8888000011',
        'mobile_banking' => "User : pt_nusantara\nPassword : rahasia123\nPIN : 654321",
    ]);
    CompanyAccount::factory()->create([
        'company_name' => 'PT Karya Abadi',
        'account_number' => '8888000022',
        'mobile_banking' => "User : pt_abadi\nPIN : 123456",
    ]);

    Livewire::actingAs($this->user)
        ->test(CompanyAccountCrud::class)
        ->set('search', 'pt_nusantara')
        ->assertSee('8888000011')
        ->assertDontSee('8888000022');
});

it('does not search company account mobile banking with a numeric keyword', function () {
    CompanyAccount::factory()->create([
        'company_name' => 'PT Digital Nusantara',
        'account_number' => '8888000011',
        'mobile_banking' => "User : pt_nusantara\nPassword : rahasia123\nPIN : 654321",
    ]);
    CompanyAccount::factory()->create([
        'company_name' => 'PT Karya Abadi',
        'account_number' => '8888000022',
        'mobile_banking' => "User : pt_abadi\nPIN : 123456",
    ]);

    Livewire::actingAs($this->user)
        ->test(CompanyAccountCrud::class)
        ->set('search', '654321')
        ->assertDontSee('8888000011')
        ->assertDontSee('8888000022');
});

it('can filter company accounts by user and agent supplier', function () {
    $agent = Agent::factory()->create();
    $otherAgent = Agent::factory()->create();
    $supplier = AgentSupplier::factory()->create();
    $otherSupplier = AgentSupplier::factory()->create();

    CompanyAccount::factory()->create([
        'company_name' => 'PT Filter Satu',
        'account_number' => '5050505050',
        'agent_id' => $agent->id,
        'agent_supplier_id' => $supplier->id,
    ]);
    CompanyAccount::factory()->create([
        'company_name' => 'PT Filter Dua',
        'account_number' => '6060606060',
        'agent_id' => $otherAgent->id,
        'agent_supplier_id' => $otherSupplier->id,
    ]);

    Livewire::actingAs($this->user)
        ->test(CompanyAccountCrud::class)
        ->set('filterAgent', $agent->id)
        ->assertSee('5050505050')
        ->assertDontSee('6060606060')
        ->set('filterAgent', '')
        ->set('filterAgentSupplier', $supplier->id)
        ->assertSee('5050505050')
        ->assertDontSee('6060606060');
});

it('can sort company accounts by user and agent supplier name', function () {
    $agentA = Agent::factory()->create(['agent_name' => 'Aaa User']);
    $agentZ = Agent::factory()->create(['agent_name' => 'Zzz User']);
    $supplierA = AgentSupplier::factory()->create(['name' => 'Aaa Supplier']);
    $supplierZ = AgentSupplier::factory()->create(['name' => 'Zzz Supplier']);

    CompanyAccount::factory()->create([
        'company_name' => 'PT Sortir Satu',
        'account_number' => '7070707070',
        'agent_id' => $agentA->id,
        'agent_supplier_id' => $supplierZ->id,
    ]);
    CompanyAccount::factory()->create([
        'company_name' => 'PT Sortir Dua',
        'account_number' => '8080808080',
        'agent_id' => $agentZ->id,
        'agent_supplier_id' => $supplierA->id,
    ]);

    Livewire::actingAs($this->user)
        ->test(CompanyAccountCrud::class)
        ->call('sortBy', 'agent_name')
        ->assertSet('sortField', 'agent_name')
        ->assertSeeInOrder(['7070707070', '8080808080'])
        ->call('sortBy', 'agent_supplier_name')
        ->assertSet('sortField', 'agent_supplier_name')
        ->assertSeeInOrder(['8080808080', '7070707070']);
});

it('can search company accounts by note', function () {
    CompanyAccount::factory()->create([
        'company_name' => 'PT Sumber Rejeki',
        'account_number' => '7777888899',
        'note' => 'rekening khusus dividen tahunan',
    ]);
    CompanyAccount::factory()->create([
        'company_name' => 'PT Anugerah Abadi',
        'account_number' => '1111222233',
        'note' => 'rekening operasional gaji',
    ]);

    Livewire::actingAs($this->user)
        ->test(CompanyAccountCrud::class)
        ->set('search', 'dividen')
        ->assertSee('7777888899')
        ->assertDontSee('1111222233');
});

it('displays opening and expiry dates in the company account table', function () {
    CompanyAccount::factory()->create([
        'opening_date' => '2026-07-01',
        'expired_on' => '2026-07-31',
    ]);

    Livewire::actingAs($this->user)
        ->test(CompanyAccountCrud::class)
        ->assertSee('Tanggal Buka')
        ->assertSee('Tanggal Berakhir')
        ->assertSee('01 Jul 2026')
        ->assertSee('31 Jul 2026');
});

it('stores multiple PDF and image documents as an array', function () {
    Storage::fake('public');

    Livewire::actingAs($this->user)
        ->test(CompanyAccountCrud::class)
        ->call('openModal')
        ->set('company_name', 'PT Dokumen Lengkap')
        ->set('bank_name', 'BCA')
        ->set('account_number', '5555666677')
        ->set('documents', [
            UploadedFile::fake()->create('npwp.pdf', 120, 'application/pdf'),
            UploadedFile::fake()->image('ktp-direktur.jpg'),
        ])
        ->call('save')
        ->assertHasNoErrors();

    $account = CompanyAccount::query()->where('account_number', '5555666677')->firstOrFail();

    expect($account->documents)->toHaveCount(2)
        ->and($account->documents[0])->toContain('npwp.pdf')
        ->and($account->documents[1])->toContain('ktp-direktur.jpg');

    Storage::disk('public')->assertExists($account->documents);
});

it('rejects documents that are not PDF or image', function () {
    Storage::fake('public');

    Livewire::actingAs($this->user)
        ->test(CompanyAccountCrud::class)
        ->call('openModal')
        ->set('company_name', 'PT Dokumen Salah')
        ->set('bank_name', 'BCA')
        ->set('account_number', '5555666688')
        ->set('documents', [UploadedFile::fake()->create('script.txt', 10, 'text/plain')])
        ->call('save')
        ->assertHasErrors(['documents.0']);

    expect(CompanyAccount::query()->where('account_number', '5555666688')->exists())->toBeFalse();
});

it('limits the number of stored documents per company account', function () {
    Storage::fake('public');

    $documents = collect(range(1, 5))
        ->map(fn (int $index) => UploadedFile::fake()->create("dokumen-{$index}.pdf", 10, 'application/pdf'))
        ->all();

    Livewire::actingAs($this->user)
        ->test(CompanyAccountCrud::class)
        ->call('openModal')
        ->set('company_name', 'PT Dokumen Banyak')
        ->set('bank_name', 'BCA')
        ->set('account_number', '5555666699')
        ->set('documents', $documents)
        ->call('save')
        ->assertHasNoErrors();

    $account = CompanyAccount::query()->where('account_number', '5555666699')->firstOrFail();

    Livewire::actingAs($this->user)
        ->test(CompanyAccountCrud::class)
        ->call('openModal', $account->id)
        ->set('documents', [UploadedFile::fake()->create('dokumen-6.pdf', 10, 'application/pdf')])
        ->call('save')
        ->assertHasErrors(['documents']);

    expect($account->fresh()->documents)->toHaveCount(5);
});

it('removes a stored document and deletes it from disk', function () {
    Storage::fake('public');

    $path = 'company-accounts/documents/abc12345_npwp.pdf';
    Storage::disk('public')->put($path, 'dummy');

    $account = CompanyAccount::factory()->create([
        'account_number' => '5555666700',
        'expired_on' => null,
        'documents' => [$path],
    ]);

    Livewire::actingAs($this->user)
        ->test(CompanyAccountCrud::class)
        ->call('openModal', $account->id)
        ->assertSet('existingDocuments', [$path])
        ->call('removeExistingDocument', 0)
        ->assertSet('existingDocuments', [])
        ->call('save')
        ->assertHasNoErrors();

    Storage::disk('public')->assertMissing($path);
    expect($account->fresh()->documents)->toBeNull();
});

it('keeps existing documents when adding a new one on edit', function () {
    Storage::fake('public');

    $path = 'company-accounts/documents/def67890_akta.pdf';
    Storage::disk('public')->put($path, 'dummy');

    $account = CompanyAccount::factory()->create([
        'account_number' => '5555666711',
        'expired_on' => null,
        'documents' => [$path],
    ]);

    Livewire::actingAs($this->user)
        ->test(CompanyAccountCrud::class)
        ->call('openModal', $account->id)
        ->set('documents', [UploadedFile::fake()->create('sk-kemenkumham.pdf', 10, 'application/pdf')])
        ->call('save')
        ->assertHasNoErrors();

    $documents = $account->fresh()->documents;

    expect($documents)->toHaveCount(2)
        ->and($documents[0])->toBe($path)
        ->and($documents[1])->toContain('sk-kemenkumham.pdf');

    Storage::disk('public')->assertExists($path);
    Storage::disk('public')->assertExists($documents[1]);
});

it('rejects browser side changes to locked document state', function () {
    $account = CompanyAccount::factory()->create([
        'account_number' => '5555666722',
        'expired_on' => null,
        'documents' => ['company-accounts/documents/aaa_npwp.pdf'],
    ]);

    expect(fn () => Livewire::actingAs($this->user)
        ->test(CompanyAccountCrud::class)
        ->set('existingDocuments', ['company-accounts/documents/anything-else.pdf']))
        ->toThrow(CannotUpdateLockedPropertyException::class)
        ->and(fn () => Livewire::actingAs($this->user)
            ->test(CompanyAccountCrud::class)
            ->set('editId', $account->id))
        ->toThrow(CannotUpdateLockedPropertyException::class)
        ->and(fn () => Livewire::actingAs($this->user)
            ->test(CompanyAccountCrud::class)
            ->set('deleteId', $account->id))
        ->toThrow(CannotUpdateLockedPropertyException::class);
});

it('only deletes documents stored on the edited account', function () {
    Storage::fake('public');

    $otherFile = 'ktp/victim.jpg';
    Storage::disk('public')->put($otherFile, 'dummy');

    $document = 'company-accounts/documents/abc12345_npwp.pdf';
    Storage::disk('public')->put($document, 'dummy');

    $account = CompanyAccount::factory()->create([
        'account_number' => '5555666733',
        'expired_on' => null,
        'documents' => [$document],
    ]);

    Livewire::actingAs($this->user)
        ->test(CompanyAccountCrud::class)
        ->call('openModal', $account->id)
        ->call('removeExistingDocument', 0)
        ->call('save')
        ->assertHasNoErrors();

    Storage::disk('public')->assertMissing($document);
    Storage::disk('public')->assertExists($otherFile);

    expect($account->fresh()->documents)->toBeNull();
});

it('derives the stored document extension from the detected content type', function () {
    Storage::fake('public');

    // A real JPEG whose uploaded name claims to be an executable.
    $spoofed = UploadedFile::fake()->image('laporan.exe')->mimeType('image/jpeg');

    Livewire::actingAs($this->user)
        ->test(CompanyAccountCrud::class)
        ->call('openModal')
        ->set('company_name', 'PT Ekstensi Aman')
        ->set('bank_name', 'BCA')
        ->set('account_number', '5555666744')
        ->set('documents', [$spoofed])
        ->call('save')
        ->assertHasNoErrors();

    $documents = CompanyAccount::query()->where('account_number', '5555666744')->firstOrFail()->documents;

    expect($documents)->toHaveCount(1)
        ->and($documents[0])->toEndWith('.jpg')
        ->and($documents[0])->not->toContain('.exe')
        ->and($documents[0])->toStartWith('company-accounts/documents/');

    Storage::disk('public')->assertExists($documents);
});

it('never deletes files outside the document folder when removing an account', function () {
    Storage::fake('public');

    $foreign = 'ktp/legacy.jpg';
    Storage::disk('public')->put($foreign, 'dummy');

    $document = 'company-accounts/documents/legacy_npwp.pdf';
    Storage::disk('public')->put($document, 'dummy');

    // A row written before paths were constrained by the feature folder.
    $account = CompanyAccount::factory()->create([
        'account_number' => '5555666755',
        'expired_on' => null,
        'documents' => [$document, $foreign],
    ]);

    Livewire::actingAs($this->user)
        ->test(CompanyAccountCrud::class)
        ->call('confirmDelete', $account->id)
        ->call('delete');

    Storage::disk('public')->assertMissing($document);
    Storage::disk('public')->assertExists($foreign);
});
