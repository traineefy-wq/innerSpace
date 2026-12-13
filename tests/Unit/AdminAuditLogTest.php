<?php

namespace Tests\Unit;

use App\Models\AdminAuditLog;
use App\Models\AdminRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAuditLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_record_stores_actor_ip_and_subject(): void
    {
        $actor = User::factory()->create();
        $role = AdminRole::first();
        $this->actingAs($actor);

        $log = AdminAuditLog::record('role.created', 'Created role X', $role);

        $this->assertDatabaseHas('admin_audit_logs', [
            'id' => $log->id,
            'user_id' => $actor->id,
            'action' => 'role.created',
            'subject_type' => 'AdminRole',
            'subject_id' => (string) $role->id,
        ]);
        $this->assertNotNull($log->ip_address);
    }

    public function test_record_works_without_a_signed_in_user(): void
    {
        $log = AdminAuditLog::record('system.test', 'No actor');

        $this->assertNull($log->user_id);
        $this->assertNull($log->subject_type);
    }

    public function test_meta_round_trips_as_array(): void
    {
        $log = AdminAuditLog::record('role.updated', 'Updated', null, ['old' => ['a'], 'new' => ['a', 'b']]);

        $this->assertSame(['old' => ['a'], 'new' => ['a', 'b']], $log->fresh()->meta);
    }
}
