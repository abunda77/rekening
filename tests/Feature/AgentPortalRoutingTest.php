<?php

use App\Models\Agent;
use Illuminate\Foundation\Testing\RefreshDatabase;

use function Pest\Laravel\actingAs;

uses(RefreshDatabase::class);

test('user dashboard is served on the /user/dashboard path', function () {
    $agent = Agent::factory()->create();

    $response = actingAs($agent, 'agent')->get('/user/dashboard');

    $response->assertOk();
    $response->assertSee('<title>User Dashboard</title>', false);
});

test('agent dashboard path is no longer available', function () {
    $agent = Agent::factory()->create();

    actingAs($agent, 'agent')->get('/agent/dashboard')->assertNotFound();
});

test('user login screen is served on the /user/login path', function () {
    $this->get('/user/login')->assertOk();
});

test('agent login path is no longer available', function () {
    $this->get('/agent/login')->assertNotFound();
});

test('guests are redirected from the dashboard to the user login page', function () {
    $this->get('/user/dashboard')->assertRedirect('/user/login');
});

test('route helpers keep pointing at the user portal paths', function () {
    expect(route('agent.dashboard', absolute: false))->toBe('/user/dashboard')
        ->and(route('agent.login', absolute: false))->toBe('/user/login');
});
