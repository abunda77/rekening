<?php

use App\Livewire\Agent\Dashboard;
use App\Models\Agent;
use App\Models\CompanyAccount;
use App\Models\Customer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

uses(RefreshDatabase::class);

test('agent dashboard shows its own company accounts', function () {
    $agent = Agent::factory()->create();
    $customer = Customer::factory()->create(['full_name' => 'Budi Santoso']);

    CompanyAccount::factory()->create([
        'agent_id' => $agent->id,
        'customer_id' => $customer->id,
        'company_name' => 'PT Maju Jaya',
        'bank_name' => 'BCA',
        'account_number' => '1234500000001',
        'status' => 'aktif',
    ]);

    $response = actingAs($agent, 'agent')->get('/agent/dashboard');

    $response->assertOk();
    $response->assertSee('Rekening PT');
    $response->assertSee('PT Maju Jaya');
    $response->assertSee('1234500000001');
    $response->assertSee('Budi Santoso');

    Livewire::actingAs($agent, 'agent')
        ->test(Dashboard::class)
        ->assertViewHas('companyAccounts', fn ($accounts) => $accounts->total() === 1);
});

test('agent dashboard hides company accounts of other agents', function () {
    $agent = Agent::factory()->create();
    $otherAgent = Agent::factory()->create();

    CompanyAccount::factory()->create([
        'agent_id' => $otherAgent->id,
        'company_name' => 'PT Milik Agent Lain',
        'account_number' => '9999900000002',
    ]);

    $response = actingAs($agent, 'agent')->get('/agent/dashboard');

    $response->assertOk();
    $response->assertDontSee('PT Milik Agent Lain');
    $response->assertSee('Belum ada rekening PT');

    Livewire::actingAs($agent, 'agent')
        ->test(Dashboard::class)
        ->assertViewHas('companyAccounts', fn ($accounts) => $accounts->total() === 0);
});

test('agent can open the detail popup of its own company account', function () {
    $agent = Agent::factory()->create();
    $customer = Customer::factory()->create(['full_name' => 'Siti Aminah', 'nik' => '3201010101010001']);

    $companyAccount = CompanyAccount::factory()->create([
        'agent_id' => $agent->id,
        'customer_id' => $customer->id,
        'company_name' => 'PT Sumber Rejeki',
        'account_number' => '7777700000003',
        'mobile_banking' => 'MB-RAHASIA-001',
        'note' => 'Catatan khusus rekening PT',
        'status' => 'bermasalah',
        'cover_buku' => 'company-accounts/cover/buku.jpg',
        'documents' => ['company-accounts/documents/1729000000_berkas-pendukung.pdf'],
    ]);

    Livewire::actingAs($agent, 'agent')
        ->test(Dashboard::class)
        ->assertSee('View')
        ->call('showCompanyAccountDetail', $companyAccount->id)
        ->assertSet('showCompanyAccountModal', true)
        ->assertSet('selectedCompanyAccount.id', $companyAccount->id)
        ->assertSee('Detail Rekening PT')
        ->assertSee('PT Sumber Rejeki')
        ->assertSee('7777700000003')
        ->assertSee('Siti Aminah')
        ->assertSee('MB-RAHASIA-001')
        ->assertSee('Catatan khusus rekening PT')
        ->assertSee('berkas-pendukung.pdf')
        ->assertSee('company-accounts/cover/buku.jpg')
        ->call('closeModal')
        ->assertSet('showCompanyAccountModal', false)
        ->assertSet('selectedCompanyAccount', null);
});

test('agent cannot open the detail popup of another agent company account', function () {
    $agent = Agent::factory()->create();
    $otherAgent = Agent::factory()->create();

    $foreignAccount = CompanyAccount::factory()->create([
        'agent_id' => $otherAgent->id,
        'company_name' => 'PT Bukan Miliknya',
        'mobile_banking' => 'MB-RAHASIA-999',
    ]);

    Livewire::actingAs($agent, 'agent')
        ->test(Dashboard::class)
        ->call('showCompanyAccountDetail', $foreignAccount->id)
        ->assertSet('showCompanyAccountModal', false)
        ->assertSet('selectedCompanyAccount', null)
        ->assertDontSee('MB-RAHASIA-999');
});
