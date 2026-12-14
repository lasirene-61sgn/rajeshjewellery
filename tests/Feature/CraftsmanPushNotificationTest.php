<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Craftsman;
use App\Models\DesignCode;
use App\Models\WorkOrder;
use App\Services\FirebaseNotificationService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Mockery;
use Tests\TestCase;

class CraftsmanPushNotificationTest extends TestCase
{
    use DatabaseTransactions;

    public function test_craftsman_login_saves_fcm_token_and_logout_clears_it(): void
    {
        $mobile = '98' . rand(10000000, 99999999);
        $craftsman = Craftsman::create([
            'name'      => 'Push Test Craftsman',
            'email'     => 'push_craftsman_' . uniqid() . '@example.com',
            'mobile'    => $mobile,
            'password'  => Hash::make('secret123'),
            'is_active' => true,
        ]);

        // 1. Login with initial device FCM token
        $loginRes1 = $this->postJson('/api/login', [
            'login'     => $mobile,
            'password'  => 'secret123',
            'fcm_token' => 'device-token-one',
        ]);

        $loginRes1->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.role', 'craftsman');

        $this->assertSame('device-token-one', $craftsman->fresh()->fcm_token);

        // 2. Login on a new device replaces the old FCM token
        $loginRes2 = $this->postJson('/api/login', [
            'login'     => $mobile,
            'password'  => 'secret123',
            'fcm_token' => 'device-token-two',
        ]);

        $loginRes2->assertOk();
        $newToken = $loginRes2->json('data.token');

        $this->assertSame('device-token-two', $craftsman->fresh()->fcm_token);

        // 3. Logout clears the FCM token so logged-out devices do not receive pushes
        $logoutRes = $this->withToken($newToken)->postJson('/api/logout');
        $logoutRes->assertOk()->assertJsonPath('success', true);

        $this->assertNull($craftsman->fresh()->fcm_token);
    }

    public function test_craftsman_login_without_fcm_token_succeeds(): void
    {
        $mobile = '97' . rand(10000000, 99999999);
        Craftsman::create([
            'name'      => 'No Token Craftsman',
            'email'     => 'no_token_' . uniqid() . '@example.com',
            'mobile'    => $mobile,
            'password'  => Hash::make('secret123'),
            'is_active' => true,
        ]);

        $response = $this->postJson('/api/login', [
            'login'    => $mobile,
            'password' => 'secret123',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.role', 'craftsman');
    }

    public function test_admin_work_order_allocate_triggers_push_notification(): void
    {
        $admin = $this->createAdmin();
        $craftsman = $this->createCraftsman('fcm-allocate-token');
        $workOrder = $this->createPendingWorkOrder();

        $mock = Mockery::mock(FirebaseNotificationService::class);
        $mock->shouldReceive('notifyWorkOrderAllocated')
            ->once()
            ->withArgs(function (WorkOrder $wo, bool $isReallocated) use ($workOrder, $craftsman): bool {
                return $wo->id === $workOrder->id
                    && (int) $wo->craftsman_id === (int) $craftsman->id
                    && $isReallocated === false;
            });
        $this->app->instance(FirebaseNotificationService::class, $mock);

        $response = $this->actingAs($admin, 'admin')
            ->post(route('admin.work_orders.allocate', $workOrder), [
                'craftsman_id' => $craftsman->id,
            ]);

        $response->assertRedirect();
        $this->assertSame('allocated', $workOrder->fresh()->status);
        $this->assertSame((int) $craftsman->id, (int) $workOrder->fresh()->craftsman_id);
    }

    public function test_admin_work_order_reallocate_triggers_reallocated_push_notification(): void
    {
        $admin = $this->createAdmin();
        $craftsman = $this->createCraftsman('fcm-reallocate-token');
        $workOrder = $this->createPendingWorkOrder('rejected');

        $mock = Mockery::mock(FirebaseNotificationService::class);
        $mock->shouldReceive('notifyWorkOrderAllocated')
            ->once()
            ->withArgs(function (WorkOrder $wo, bool $isReallocated) use ($workOrder): bool {
                return $wo->id === $workOrder->id && $isReallocated === true;
            });
        $this->app->instance(FirebaseNotificationService::class, $mock);

        $response = $this->actingAs($admin, 'admin')
            ->post(route('admin.work_orders.reallocate', $workOrder), [
                'craftsman_id' => $craftsman->id,
            ]);

        $response->assertRedirect();
        $this->assertSame('allocated', $workOrder->fresh()->status);
    }

    public function test_admin_work_order_bulk_allocate_sends_one_summary_notification(): void
    {
        $admin = $this->createAdmin();
        $craftsman = $this->createCraftsman('fcm-bulk-token');
        $wo1 = $this->createPendingWorkOrder();
        $wo2 = $this->createPendingWorkOrder();
        $wo3 = $this->createPendingWorkOrder();

        $mock = Mockery::mock(FirebaseNotificationService::class);
        $mock->shouldReceive('notifyBulkWorkOrdersAllocated')
            ->once()
            ->with((int) $craftsman->id, 3, 'bulk');
        $this->app->instance(FirebaseNotificationService::class, $mock);

        $response = $this->actingAs($admin, 'admin')
            ->post(route('admin.work_orders.bulk-allocate'), [
                'order_ids'    => [$wo1->id, $wo2->id, $wo3->id],
                'craftsman_id' => $craftsman->id,
            ]);

        $response->assertRedirect();
        $this->assertSame('allocated', $wo1->fresh()->status);
        $this->assertSame('allocated', $wo2->fresh()->status);
        $this->assertSame('allocated', $wo3->fresh()->status);
    }

    public function test_admin_craftsman_auto_assign_sends_one_summary_notification(): void
    {
        $admin = $this->createAdmin();
        $craftsman = $this->createCraftsman('fcm-auto-token');

        $code = 'AUTO-' . substr(uniqid(), -6);
        $designCode = DesignCode::create([
            'code'     => $code,
            'nickname' => 'Auto Ring',
        ]);
        $craftsman->designCodes()->attach($designCode->id);

        $wo1 = $this->createPendingWorkOrder('pending', $code);
        $wo2 = $this->createPendingWorkOrder('pending', $code);

        $mock = Mockery::mock(FirebaseNotificationService::class);
        $mock->shouldReceive('notifyBulkWorkOrdersAllocated')
            ->once()
            ->with((int) $craftsman->id, 2, 'auto_assign');
        $this->app->instance(FirebaseNotificationService::class, $mock);

        $response = $this->actingAs($admin, 'admin')
            ->post(route('admin.craftsmen.auto-assign', $craftsman));

        $response->assertRedirect();
        $this->assertSame('allocated', $wo1->fresh()->status);
        $this->assertSame('allocated', $wo2->fresh()->status);
    }

    private function createAdmin(): Admin
    {
        return Admin::create([
            'name'      => 'Admin Push Tester',
            'email'     => 'admin_push_' . uniqid() . '@example.com',
            'password'  => Hash::make('secret123'),
            'is_active' => true,
        ]);
    }

    private function createCraftsman(?string $fcmToken = null): Craftsman
    {
        return Craftsman::create([
            'name'      => 'Craftsman ' . substr(uniqid(), -4),
            'email'     => 'craftsman_push_' . uniqid() . '@example.com',
            'mobile'    => '96' . rand(10000000, 99999999),
            'password'  => Hash::make('secret123'),
            'fcm_token' => $fcmToken,
            'is_active' => true,
        ]);
    }

    private function createPendingWorkOrder(string $status = 'pending', ?string $designCode = null): WorkOrder
    {
        $suffix = substr(uniqid(), -6);

        return WorkOrder::create([
            'work_order_no' => 'WO-PUSH-' . $suffix,
            'reference_no'  => 'REF-' . $suffix,
            'product_name'  => 'Gold Ring',
            'design_code'   => $designCode ?? ('DC-' . $suffix),
            'target_weight' => 5.250,
            'quantity'      => 1,
            'status'        => $status,
        ]);
    }
}
