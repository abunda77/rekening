<?php

use App\Livewire\Rekening\BlockedIpCrud;
use App\Models\ActivityLog;
use App\Models\BlockedIp;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);

    $this->admin = User::factory()->create();
    $this->admin->assignRole('Super Admin');

    $this->regularUser = User::factory()->create();
    $this->regularUser->assignRole('User');
});

function createBlockedIp(string $ip, array $overrides = []): BlockedIp
{
    return BlockedIp::create(array_merge([
        'ip_address' => $ip,
        'reason' => 'Percobaan login berulang',
        'blocked_by_name' => 'Admin User',
        'is_active' => true,
    ], $overrides));
}

function createFailureLog(string $ip, int $statusCode = 404, int $total = 1): void
{
    for ($i = 0; $i < $total; $i++) {
        ActivityLog::create([
            'user_name' => 'Guest',
            'method' => 'GET',
            'url' => 'http://localhost/rekening/accounts',
            'route_name' => 'rekening.accounts',
            'status_code' => $statusCode,
            'ip_address' => $ip,
            'created_at' => now(),
        ]);
    }
}

it('rejects requests from a blocked ip address', function () {
    createBlockedIp('203.0.113.9');

    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.9'])
        ->get('/')
        ->assertForbidden();

    expect(BlockedIp::where('ip_address', '203.0.113.9')->first()->hits)->toBe(1);
});

it('records refused requests on the activity log', function () {
    createBlockedIp('203.0.113.9');

    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.9'])->get('/')->assertForbidden();

    expect(ActivityLog::where('ip_address', '203.0.113.9')->where('status_code', 403)->exists())->toBeTrue();
});

it('allows requests from addresses that are not blocked', function () {
    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.10'])
        ->get('/')
        ->assertOk();
});

it('never blocks whitelisted or loopback addresses', function () {
    createBlockedIp('127.0.0.1');

    $this->get('/')->assertOk();

    expect(BlockedIp::where('ip_address', '127.0.0.1')->first()->hits)->toBe(0);
});

it('ignores inactive and expired entries', function () {
    createBlockedIp('203.0.113.11', ['is_active' => false]);
    createBlockedIp('203.0.113.12', ['blocked_until' => now()->subMinute()]);

    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.11'])->get('/')->assertOk();
    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.12'])->get('/')->assertOk();
});

it('can be disabled through configuration', function () {
    config(['ip-blocking.enabled' => false]);

    createBlockedIp('203.0.113.13');

    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.13'])->get('/')->assertOk();
});

it('shows the blocked ip screen to super admins', function () {
    createBlockedIp('203.0.113.9');

    $this->actingAs($this->admin)
        ->get(route('rekening.blocked-ips'))
        ->assertOk()
        ->assertSeeLivewire(BlockedIpCrud::class)
        ->assertSee('203.0.113.9');
});

it('forbids other users from the blocked ip screen', function () {
    $this->actingAs($this->regularUser)
        ->get(route('rekening.blocked-ips'))
        ->assertForbidden();
});

it('blocks an ip from the form', function () {
    Livewire::actingAs($this->admin)
        ->test(BlockedIpCrud::class)
        ->call('openModal')
        ->set('ipAddress', '198.51.100.7')
        ->set('reason', 'Spam request')
        ->call('save')
        ->assertHasNoErrors();

    $blocked = BlockedIp::where('ip_address', '198.51.100.7')->first();

    expect($blocked)->not->toBeNull()
        ->and($blocked->reason)->toBe('Spam request')
        ->and($blocked->blocked_by)->toBe($this->admin->id)
        ->and($blocked->blocked_until)->toBeNull()
        ->and($blocked->is_active)->toBeTrue();
});

it('stores a temporary block with an end date', function () {
    Livewire::actingAs($this->admin)
        ->test(BlockedIpCrud::class)
        ->call('openModal')
        ->set('ipAddress', '198.51.100.8')
        ->set('permanent', false)
        ->set('blockedUntil', now()->addDay()->format('Y-m-d\TH:i'))
        ->call('save')
        ->assertHasNoErrors();

    expect(BlockedIp::where('ip_address', '198.51.100.8')->first()->blocked_until)->not->toBeNull();
});

it('requires an end date for temporary blocks', function () {
    Livewire::actingAs($this->admin)
        ->test(BlockedIpCrud::class)
        ->call('openModal')
        ->set('ipAddress', '198.51.100.9')
        ->set('permanent', false)
        ->call('save')
        ->assertHasErrors(['blockedUntil' => 'required']);
});

it('rejects an invalid ip address', function () {
    Livewire::actingAs($this->admin)
        ->test(BlockedIpCrud::class)
        ->call('openModal')
        ->set('ipAddress', '999.999.999.999')
        ->call('save')
        ->assertHasErrors(['ipAddress' => 'ip']);
});

it('rejects a duplicate ip address', function () {
    createBlockedIp('198.51.100.11');

    Livewire::actingAs($this->admin)
        ->test(BlockedIpCrud::class)
        ->call('openModal')
        ->set('ipAddress', '198.51.100.11')
        ->call('save')
        ->assertHasErrors(['ipAddress' => 'unique']);
});

it('refuses to block the address of the current request', function () {
    Livewire::actingAs($this->admin)
        ->test(BlockedIpCrud::class)
        ->call('openModal')
        ->set('ipAddress', '127.0.0.1')
        ->call('save')
        ->assertHasErrors(['ipAddress']);

    expect(BlockedIp::count())->toBe(0);
});

it('toggles a block on and off', function () {
    $blocked = createBlockedIp('198.51.100.12');

    Livewire::actingAs($this->admin)
        ->test(BlockedIpCrud::class)
        ->call('toggleActive', $blocked->id);

    expect($blocked->refresh()->is_active)->toBeFalse();

    Livewire::actingAs($this->admin)
        ->test(BlockedIpCrud::class)
        ->call('toggleActive', $blocked->id);

    expect($blocked->refresh()->is_active)->toBeTrue();
});

it('deletes a blocked ip entry', function () {
    $blocked = createBlockedIp('198.51.100.13');

    Livewire::actingAs($this->admin)
        ->test(BlockedIpCrud::class)
        ->call('confirmDelete', $blocked->id)
        ->call('delete');

    $this->assertDatabaseMissing('blocked_ips', ['ip_address' => '198.51.100.13']);
});

it('suggests ips with repeated failures from the activity log', function () {
    createFailureLog('198.51.100.20', 404, 5);

    $candidates = Livewire::actingAs($this->admin)
        ->test(BlockedIpCrud::class)
        ->instance()
        ->candidates();

    expect($candidates->pluck('ip_address')->all())->toContain('198.51.100.20');
});

it('skips candidates below the threshold or already blocked', function () {
    createFailureLog('198.51.100.21', 404, 2);
    createFailureLog('198.51.100.22', 404, 6);
    createBlockedIp('198.51.100.22');

    $candidates = Livewire::actingAs($this->admin)
        ->test(BlockedIpCrud::class)
        ->instance()
        ->candidates();

    expect($candidates->pluck('ip_address')->all())
        ->not->toContain('198.51.100.21')
        ->not->toContain('198.51.100.22');
});

it('prefills the form from a suggested candidate', function () {
    Livewire::actingAs($this->admin)
        ->test(BlockedIpCrud::class)
        ->call('blockCandidate', '198.51.100.30')
        ->assertSet('showModal', true)
        ->assertSet('ipAddress', '198.51.100.30');
});

it('prefills the form from the activity screen link', function () {
    $this->actingAs($this->admin)
        ->get(route('rekening.blocked-ips', ['ip' => '198.51.100.40']))
        ->assertOk()
        ->assertSee('198.51.100.40', false);
});
