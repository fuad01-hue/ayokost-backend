<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CallSignalingTest extends TestCase
{
    use RefreshDatabase;

    public function test_call_lifecycle_start_active_accept_end(): void
    {
        // Start call from tenant
        $this->postJson('/api/calls/start', [
            'call_id' => 'call-001',
            'tenant_name' => 'Budi',
            'caller_role' => 'tenant',
        ])
            ->assertStatus(201)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.call_id', 'call-001')
            ->assertJsonPath('data.tenant_name', 'Budi')
            ->assertJsonPath('data.caller_role', 'tenant')
            ->assertJsonPath('data.status', 'ringing');

        // Start another call for Siti
        $this->postJson('/api/calls/start', [
            'call_id' => 'call-002',
            'tenant_name' => 'Siti',
            'caller_role' => 'owner',
        ])->assertStatus(201);

        // Latest active ringing call without filter is Siti's call
        $this->getJson('/api/calls/active')
            ->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.call_id', 'call-002');

        // Filtered by tenant_name returns Budi's call
        $this->getJson('/api/calls/active?tenant_name=Budi')
            ->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.call_id', 'call-001');

        // Accept call-001
        $this->postJson('/api/calls/accept', [
            'call_id' => 'call-001',
        ])
            ->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.status', 'accepted');

        // Budi no longer has a ringing call
        $this->getJson('/api/calls/active?tenant_name=Budi')
            ->assertStatus(200)
            ->assertJsonPath('data', null);

        // End call-001
        $this->postJson('/api/calls/end', [
            'call_id' => 'call-001',
        ])
            ->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.status', 'ended');
    }

    public function test_missing_call_returns_404(): void
    {
        $this->postJson('/api/calls/accept', ['call_id' => 'unknown-call'])
            ->assertStatus(404)
            ->assertJsonPath('status', false);

        $this->postJson('/api/calls/end', ['call_id' => 'unknown-call'])
            ->assertStatus(404)
            ->assertJsonPath('status', false);
    }

    public function test_start_validates_payload(): void
    {
        $this->postJson('/api/calls/start', [
            'caller_role' => 'admin',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['call_id', 'tenant_name', 'caller_role']);
    }
}
