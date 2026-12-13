<?php

namespace Tests\Feature;

use App\Models\AdminAuditLog;
use App\Models\AdminRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminUserManagementTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        config(['innerspace.admin_emails' => ['boss@example.com']]);

        return User::factory()->create(['email' => 'boss@example.com']);
    }

    private function staff(array $permissions): User
    {
        config(['innerspace.admin_emails' => ['boss@example.com']]);
        $role = AdminRole::create(['name' => 'R'.uniqid(), 'slug' => 'r-'.uniqid(), 'permissions' => $permissions]);

        return User::factory()->create(['role_id' => $role->id]);
    }

    public function test_detail_page_shows_profile_and_related_records(): void
    {
        $target = User::factory()->create(['name' => 'Target Person', 'email' => 'target@example.com', 'country' => 'India']);
        $this->makeSession($target, 'text_deep');
        $target->payments()->create(['razorpay_order_id' => 'order_UD1', 'amount' => 19900, 'currency' => 'INR', 'status' => 'paid']);
        $target->consents()->create(['consent_type' => 'privacy_data_consent', 'accepted_at' => now()]);

        $this->actingAs($this->admin())->get("/admin/users/{$target->id}")
            ->assertOk()->assertSee('Target Person')->assertSee('target@example.com')->assertSee('India')
            ->assertSee('Text Deep')->assertSee('₹199')->assertSee('privacy_data_consent');
    }

    public function test_update_changes_profile_and_audits_changed_keys(): void
    {
        $target = User::factory()->create(['name' => 'Old Name', 'country' => null]);
        $admin = $this->admin();

        $this->actingAs($admin)->patch("/admin/users/{$target->id}", ['name' => 'New Name', 'country' => 'India', 'preferred_language' => 'English'])
            ->assertRedirect("/admin/users/{$target->id}");

        $this->assertSame('New Name', $target->fresh()->name);
        $log = AdminAuditLog::where('action', 'user.updated')->firstOrFail();
        $this->assertEqualsCanonicalizing(['name', 'country'], $log->meta['changed']);
        $this->patch("/admin/users/{$target->id}", ['name' => '', 'preferred_language' => 'English'])->assertSessionHasErrors('name');
    }

    public function test_suspend_and_restore(): void
    {
        $target = User::factory()->create();
        $admin = $this->admin();

        $this->actingAs($admin)->post("/admin/users/{$target->id}/suspend")->assertRedirect("/admin/users/{$target->id}");
        $this->assertTrue($target->fresh()->isSuspended());
        $this->assertDatabaseHas('admin_audit_logs', ['action' => 'user.suspended']);

        $this->actingAs($admin)->post("/admin/users/{$target->id}/restore")->assertRedirect("/admin/users/{$target->id}");
        $this->assertFalse($target->fresh()->isSuspended());
        $this->assertDatabaseHas('admin_audit_logs', ['action' => 'user.restored']);
    }

    public function test_staff_self_and_allow_listed_accounts_are_protected(): void
    {
        $admin = $this->admin();
        $staffMember = $this->staff(['users.view']);
        $manager = $this->staff(['users.manage', 'users.view']);

        $this->actingAs($admin)->post("/admin/users/{$staffMember->id}/suspend")->assertSessionHasErrors('email');
        $this->actingAs($manager)->post("/admin/users/{$admin->id}/suspend")->assertSessionHasErrors('email');
        $this->actingAs($manager)->post("/admin/users/{$manager->id}/suspend")->assertSessionHasErrors('email');
        $this->actingAs($admin)->delete("/admin/users/{$staffMember->id}", ['confirm_email' => $staffMember->email])->assertSessionHasErrors('email');
        $this->assertNull($staffMember->fresh()->suspended_at);
        $this->assertDatabaseHas('users', ['id' => $staffMember->id]);
    }

    public function test_delete_requires_matching_email_and_removes_clean_user(): void
    {
        $target = User::factory()->create(['email' => 'gone@example.com']);
        $this->makeSession($target);
        $admin = $this->admin();

        $this->actingAs($admin)->delete("/admin/users/{$target->id}", ['confirm_email' => 'wrong@example.com'])->assertSessionHasErrors('confirm_email');
        $this->assertDatabaseHas('users', ['id' => $target->id]);

        $this->actingAs($admin)->delete("/admin/users/{$target->id}", ['confirm_email' => 'GONE@example.com'])->assertRedirect('/admin/users');
        $this->assertDatabaseMissing('users', ['id' => $target->id]);
        $this->assertDatabaseCount('chat_sessions', 0);
        $this->assertDatabaseHas('admin_audit_logs', ['action' => 'user.deleted', 'subject_id' => (string) $target->id]);
    }

    public function test_user_with_paid_or_refunded_payments_cannot_be_deleted(): void
    {
        $admin = $this->admin();
        foreach (['paid', 'refunded'] as $status) {
            $target = User::factory()->create();
            $target->payments()->create(['razorpay_order_id' => 'order_'.$status, 'amount' => 5000, 'currency' => 'INR', 'status' => $status]);

            $this->actingAs($admin)->delete("/admin/users/{$target->id}", ['confirm_email' => $target->email])->assertSessionHasErrors('email');
            $this->assertDatabaseHas('users', ['id' => $target->id]);
        }
    }

    public function test_user_with_only_unpaid_payments_can_be_deleted(): void
    {
        $target = User::factory()->create();
        $target->payments()->create(['razorpay_order_id' => 'order_unpaid', 'amount' => 5000, 'currency' => 'INR', 'status' => 'created']);

        $this->actingAs($this->admin())->delete("/admin/users/{$target->id}", ['confirm_email' => $target->email])->assertRedirect('/admin/users');
        $this->assertDatabaseMissing('users', ['id' => $target->id]);
    }

    public function test_view_only_staff_sees_no_forms_and_cannot_act(): void
    {
        $target = User::factory()->create();
        $viewer = $this->staff(['users.view']);

        $this->actingAs($viewer)->get("/admin/users/{$target->id}")->assertOk()->assertDontSee('Suspend account')->assertDontSee('Delete account');
        $this->actingAs($viewer)->post("/admin/users/{$target->id}/suspend")->assertStatus(403);
        $this->actingAs($viewer)->patch("/admin/users/{$target->id}", ['name' => 'X', 'preferred_language' => 'English'])->assertStatus(403);
        $this->actingAs($viewer)->delete("/admin/users/{$target->id}", ['confirm_email' => $target->email])->assertStatus(403);
    }

    public function test_detail_escapes_name_and_shows_suspended_badge(): void
    {
        $target = User::factory()->create(['name' => '<script>alert(1)</script>']);
        $target->forceFill(['suspended_at' => now()])->save();

        $this->actingAs($this->admin())->get("/admin/users/{$target->id}")
            ->assertOk()->assertDontSee('<script>alert(1)</script>', false)->assertSee('&lt;script&gt;', false)->assertSee('Suspended');
    }

    public function test_unknown_user_is_404(): void
    {
        $this->actingAs($this->admin())->get('/admin/users/999999')->assertNotFound();
    }
}
