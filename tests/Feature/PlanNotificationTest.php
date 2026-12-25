<?php

namespace Tests\Feature;

use App\Models\Plan;
use App\Models\Profile;
use App\Models\Subscription;
use App\Models\User;
use App\Services\PlanNotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PlanNotificationTest extends TestCase
{
    use RefreshDatabase;

    private function createTestUsers(): array
    {
        $freeUser = User::factory()->create([
            'name'                    => 'Free Member',
            'role'                    => 'user',
            'status'                  => 'active',
            'is_active'               => true,
            'is_fake'                 => false,
            'notification_preference' => 'all',
            'fcm_token'               => 'fcm_free_user',
        ]);

        $expiredUser = User::factory()->create([
            'name'                    => 'Expired Member',
            'role'                    => 'user',
            'status'                  => 'active',
            'is_active'               => true,
            'is_fake'                 => false,
            'notification_preference' => 'all',
        ]);
        Subscription::create([
            'user_id'    => $expiredUser->id,
            'plan'       => 'gold',
            'plan_name'  => 'Gold',
            'amount'     => 499,
            'status'     => 'expired',
            'starts_at'  => now()->subMonths(2),
            'expires_at' => now()->subDay(),
        ]);

        $paidUser = User::factory()->create([
            'name'                    => 'Active Paid Member',
            'role'                    => 'user',
            'status'                  => 'active',
            'is_active'               => true,
            'is_fake'                 => false,
            'notification_preference' => 'all',
            'fcm_token'               => 'fcm_paid_user',
        ]);
        Subscription::create([
            'user_id'    => $paidUser->id,
            'plan'       => 'gold',
            'plan_name'  => 'Gold',
            'amount'     => 499,
            'status'     => 'active',
            'starts_at'  => now()->subDay(),
            'expires_at' => now()->addMonth(),
        ]);

        $mutedFreeUser = User::factory()->create([
            'name'                    => 'Muted Free Member',
            'role'                    => 'user',
            'status'                  => 'active',
            'is_active'               => true,
            'is_fake'                 => false,
            'notification_preference' => 'mute',
        ]);

        $adminUser = User::factory()->create([
            'name'      => 'Admin User',
            'role'      => 'admin',
            'status'    => 'active',
            'is_active' => true,
            'is_fake'   => false,
        ]);

        return compact('freeUser', 'expiredUser', 'paidUser', 'mutedFreeUser', 'adminUser');
    }

    public function test_new_active_visible_paid_plan_notifies_only_free_users_without_email(): void
    {
        Mail::fake();
        Cache::put('fcm_v1_bearer_token', 'mock_fcm_token', 300);
        Http::fake([
            'https://fcm.googleapis.com/*' => Http::response(['name' => 'projects/test/messages/1'], 200),
        ]);

        $users = $this->createTestUsers();

        $plan = Plan::create([
            'name'          => 'Silver Saver',
            'slug'          => 'silver-saver',
            'monthly_price' => 99,
            'trial_days'    => 0,
            'sort_order'    => 1,
            'is_active'     => true,
            'is_visible'    => true,
        ]);

        $count = app(PlanNotificationService::class)->notifyNewPlan($plan->id);

        $this->assertSame(2, $count);
        $this->assertDatabaseHas('user_notifications', [
            'user_id' => $users['freeUser']->id,
            'type'    => 'subscription',
        ]);
        $this->assertDatabaseHas('user_notifications', [
            'user_id' => $users['expiredUser']->id,
            'type'    => 'subscription',
        ]);
        $this->assertDatabaseMissing('user_notifications', ['user_id' => $users['paidUser']->id]);
        $this->assertDatabaseMissing('user_notifications', ['user_id' => $users['mutedFreeUser']->id]);
        $this->assertDatabaseMissing('user_notifications', ['user_id' => $users['adminUser']->id]);

        Mail::assertNothingSent();
        Mail::assertNothingQueued();

        if (file_exists(storage_path('app/firebase-key.json'))) {
            Http::assertSent(fn ($req) => str_contains($req->url(), 'fcm.googleapis.com') && ($req['message']['token'] ?? '') === 'fcm_free_user');
            Http::assertNotSent(fn ($req) => ($req['message']['token'] ?? '') === 'fcm_paid_user');
        }
    }

    public function test_price_drop_notifies_free_users_while_price_increase_or_free_plan_does_not(): void
    {
        Mail::fake();
        Cache::put('fcm_v1_bearer_token', 'mock_fcm_token', 300);
        Http::fake([
            'https://fcm.googleapis.com/*' => Http::response(['name' => 'projects/test/messages/2'], 200),
        ]);

        $users = $this->createTestUsers();

        $freePlan = Plan::create([
            'name'          => 'Free Basic',
            'slug'          => 'free-basic',
            'monthly_price' => 0,
            'trial_days'    => 0,
            'sort_order'    => 0,
            'is_active'     => true,
            'is_visible'    => true,
        ]);
        $this->assertSame(0, app(PlanNotificationService::class)->notifyNewPlan($freePlan->id));

        $plan = Plan::create([
            'name'          => 'Gold Value',
            'slug'          => 'gold-value',
            'monthly_price' => 99,
            'trial_days'    => 0,
            'sort_order'    => 2,
            'is_active'     => true,
            'is_visible'    => true,
        ]);

        // Increase 99 -> 199 must NOT trigger a price drop
        $oldPricesBeforeIncrease = $plan->only(PlanNotificationService::PRICE_FIELDS);
        $plan->update(['monthly_price' => 199]);
        $this->assertNull(PlanNotificationService::findPrimaryPriceDrop($plan->fresh(), $oldPricesBeforeIncrease));

        // Decrease 199 -> 49 MUST trigger a price drop to Free users only
        $oldPricesBeforeDrop = $plan->only(PlanNotificationService::PRICE_FIELDS);
        $plan->update(['monthly_price' => 49]);
        $drop = PlanNotificationService::findPrimaryPriceDrop($plan->fresh(), $oldPricesBeforeDrop);

        $this->assertNotNull($drop);
        $this->assertSame(199.0, $drop['old']);
        $this->assertSame(49.0, $drop['new']);

        $count = app(PlanNotificationService::class)->notifyPriceDrop($plan->id, $drop['old'], $drop['new']);

        $this->assertSame(2, $count);
        $this->assertDatabaseHas('user_notifications', [
            'user_id' => $users['freeUser']->id,
            'type'    => 'subscription',
        ]);
        $this->assertDatabaseMissing('user_notifications', ['user_id' => $users['paidUser']->id]);

        Mail::assertNothingSent();
        Mail::assertNothingQueued();
    }

    public function test_price_change_notifies_non_subscribed_users_with_offer_message(): void
    {
        Mail::fake();
        Cache::put('fcm_v1_bearer_token', 'mock_fcm_token', 300);
        Http::fake([
            'https://fcm.googleapis.com/*' => Http::response(['name' => 'projects/test/messages/3'], 200),
        ]);

        $users = $this->createTestUsers();

        $plan = Plan::create([
            'name'          => 'Silver Offer',
            'slug'          => 'silver-offer-test',
            'monthly_price' => 499,
            'trial_days'    => 0,
            'sort_order'    => 1,
            'is_active'     => true,
            'is_visible'    => true,
        ]);

        $oldPrices = $plan->only(PlanNotificationService::PRICE_FIELDS);
        $plan->update(['monthly_price' => 299]);
        $change = PlanNotificationService::findPrimaryPriceChange($plan->fresh(), $oldPrices);

        $this->assertNotNull($change);
        $this->assertSame('monthly_price', $change['field']);
        $this->assertSame(299.0, $change['new']);

        $count = app(PlanNotificationService::class)->notifyPriceChange($plan->id, $change['old'], $change['new'], $change['field']);

        $this->assertSame(2, $count);
        $this->assertDatabaseHas('user_notifications', [
            'user_id' => $users['freeUser']->id,
            'type'    => 'subscription',
            'title'   => '🔥 Special Offer: Silver Offer Plan (40% OFF)!',
            'message' => 'Great news! BandhanHub Silver Offer (1 month) is now just ₹299 (was ₹499). Unlock unlimited chats & verified contacts — grab this offer now!',
        ]);
        $this->assertDatabaseHas('user_notifications', [
            'user_id' => $users['expiredUser']->id,
            'type'    => 'subscription',
        ]);
        $this->assertDatabaseMissing('user_notifications', ['user_id' => $users['paidUser']->id]);
    }
}
