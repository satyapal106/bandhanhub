<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\UserNotification;
use App\Services\FirebaseNotificationService;
use App\Services\NewMemberNotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class NewMemberNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_male_user_notifies_only_active_female_users_without_sending_email(): void
    {
        Mail::fake();
        Cache::put('fcm_v1_bearer_token', 'mock_fcm_token', 300);
        Http::fake([
            'https://fcm.googleapis.com/*' => Http::response(['name' => 'projects/test/messages/1'], 200),
        ]);

        // Ensure firebase-key.json lookup in FirebaseNotificationService doesn't block sendToToken if absent in test
        $femaleActive = User::factory()->create([
            'name'                    => 'Priya Sharma',
            'gender'                  => 'female',
            'role'                    => 'user',
            'status'                  => 'active',
            'is_active'               => true,
            'is_fake'                 => false,
            'notification_preference' => 'all',
            'fcm_token'               => 'fcm_female_1',
        ]);

        $femaleMuted = User::factory()->create([
            'gender'                  => 'female',
            'role'                    => 'user',
            'status'                  => 'active',
            'is_active'               => true,
            'is_fake'                 => false,
            'notification_preference' => 'mute',
            'fcm_token'               => 'fcm_female_muted',
        ]);

        $femaleInactive = User::factory()->create([
            'gender'    => 'female',
            'role'      => 'user',
            'status'    => 'suspended',
            'is_active' => false,
            'is_fake'   => false,
        ]);

        $otherMale = User::factory()->create([
            'gender'    => 'male',
            'role'      => 'user',
            'status'    => 'active',
            'is_active' => true,
            'is_fake'   => false,
            'fcm_token' => 'fcm_male_other',
        ]);

        $newMale = User::factory()->create([
            'name'      => 'Rahul Verma',
            'gender'    => 'male',
            'role'      => 'user',
            'status'    => 'active',
            'is_active' => true,
            'is_fake'   => false,
        ]);

        $count = app(NewMemberNotificationService::class)->notifyOppositeGender($newMale->id);

        $this->assertSame(1, $count);
        $this->assertDatabaseHas('user_notifications', [
            'user_id'      => $femaleActive->id,
            'from_user_id' => $newMale->id,
            'type'         => 'new_member',
        ]);
        $this->assertDatabaseMissing('user_notifications', ['user_id' => $femaleMuted->id]);
        $this->assertDatabaseMissing('user_notifications', ['user_id' => $femaleInactive->id]);
        $this->assertDatabaseMissing('user_notifications', ['user_id' => $otherMale->id]);
        $this->assertDatabaseMissing('user_notifications', ['user_id' => $newMale->id]);

        Mail::assertNothingSent();
        Mail::assertNothingQueued();

        if (file_exists(storage_path('app/firebase-key.json'))) {
            Http::assertSent(fn ($req) => str_contains($req->url(), 'fcm.googleapis.com') && ($req['message']['token'] ?? '') === 'fcm_female_1');
            Http::assertNotSent(fn ($req) => ($req['message']['token'] ?? '') === 'fcm_male_other');
        }
    }

    public function test_new_female_user_notifies_only_active_male_users_without_sending_email(): void
    {
        Mail::fake();
        Cache::put('fcm_v1_bearer_token', 'mock_fcm_token', 300);
        Http::fake([
            'https://fcm.googleapis.com/*' => Http::response(['name' => 'projects/test/messages/2'], 200),
        ]);

        $maleActive = User::factory()->create([
            'gender'                  => 'male',
            'role'                    => 'user',
            'status'                  => 'active',
            'is_active'               => true,
            'is_fake'                 => false,
            'notification_preference' => 'all',
            'fcm_token'               => 'fcm_male_1',
        ]);

        $otherFemale = User::factory()->create([
            'gender'    => 'female',
            'role'      => 'user',
            'status'    => 'active',
            'is_active' => true,
            'is_fake'   => false,
        ]);

        $newFemale = User::factory()->create([
            'name'      => 'Ananya Singh',
            'gender'    => 'female',
            'role'      => 'user',
            'status'    => 'active',
            'is_active' => true,
            'is_fake'   => false,
        ]);

        $count = app(NewMemberNotificationService::class)->notifyOppositeGender($newFemale->id);

        $this->assertSame(1, $count);
        $this->assertDatabaseHas('user_notifications', [
            'user_id'      => $maleActive->id,
            'from_user_id' => $newFemale->id,
            'type'         => 'new_member',
        ]);
        $this->assertDatabaseMissing('user_notifications', ['user_id' => $otherFemale->id]);

        Mail::assertNothingSent();
        Mail::assertNothingQueued();
    }
}
