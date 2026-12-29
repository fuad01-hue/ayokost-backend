<?php

namespace Tests\Feature;

use App\Models\ChatMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChatReadReceiptTest extends TestCase
{
    use RefreshDatabase;

    public function test_get_chats_includes_is_read_boolean_and_preserves_structure(): void
    {
        $tenantMsg = ChatMessage::create([
            'tenant_name' => 'Budi',
            'sender_role' => 'tenant',
            'message' => 'Halo, kamar masih tersedia?',
        ]);

        $ownerMsg = ChatMessage::create([
            'tenant_name' => 'Budi',
            'sender_role' => 'owner',
            'message' => 'Masih tersedia kak.',
            'is_read' => true,
        ]);

        $response = $this->getJson('/api/chats')
            ->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.tenant_name', 'Budi')
            ->assertJsonStructure([
                'status',
                'data' => [
                    [
                        'tenant_name',
                        'messages' => [
                            ['id', 'message', 'sender_role', 'voice_duration', 'is_read', 'time'],
                        ],
                    ],
                ],
            ]);

        $messages = collect($response->json('data.0.messages'))->keyBy('id');
        $this->assertFalse($messages[$tenantMsg->id]['is_read']);
        $this->assertTrue($messages[$ownerMsg->id]['is_read']);
    }

    public function test_mark_read_only_updates_opposite_sender_messages_for_target_tenant(): void
    {
        $budiTenantMsg = ChatMessage::create([
            'tenant_name' => 'Budi',
            'sender_role' => 'tenant',
            'message' => 'Pesan dari Budi',
        ]);
        $budiOwnerMsg = ChatMessage::create([
            'tenant_name' => 'Budi',
            'sender_role' => 'owner',
            'message' => 'Balasan dari owner',
        ]);
        $sitiTenantMsg = ChatMessage::create([
            'tenant_name' => 'Siti',
            'sender_role' => 'tenant',
            'message' => 'Pesan dari Siti',
        ]);

        // Owner marks Budi's chat as read -> only Budi's tenant message becomes read
        $this->postJson('/api/chats/mark-read', [
            'tenant_name' => 'Budi',
            'reader_role' => 'owner',
        ])
            ->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.tenant_name', 'Budi')
            ->assertJsonPath('data.reader_role', 'owner')
            ->assertJsonPath('data.updated_count', 1);

        $this->assertTrue($budiTenantMsg->fresh()->is_read);
        $this->assertFalse($budiOwnerMsg->fresh()->is_read);
        $this->assertFalse($sitiTenantMsg->fresh()->is_read);

        // Tenant marks Budi's chat as read -> only Budi's owner message becomes read
        $this->postJson('/api/chats/mark-read', [
            'tenant_name' => 'Budi',
            'reader_role' => 'tenant',
        ])
            ->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.updated_count', 1);

        $this->assertTrue($budiOwnerMsg->fresh()->is_read);
        $this->assertFalse($sitiTenantMsg->fresh()->is_read);
    }

    public function test_mark_read_validates_payload(): void
    {
        $this->postJson('/api/chats/mark-read', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['tenant_name', 'reader_role']);

        $this->postJson('/api/chats/mark-read', [
            'tenant_name' => 'Budi',
            'reader_role' => 'admin',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['reader_role']);
    }
}
