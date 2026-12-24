<?php

namespace Tests\Feature\Security;

use Tests\TestCase;
use App\Models\User;
use App\DTOs\ProfileViewDTO;
use Illuminate\Foundation\Testing\RefreshDatabase;

class ProfileViewDTOWhitelistTest extends TestCase
{
    use RefreshDatabase;

    public function test_dto_never_exposes_sensitive_internal_model_attributes()
    {
        $viewer = User::factory()->create(['role' => 'user', 'gender' => 'male', 'status' => 'active', 'verification_status' => \App\Enums\VerificationStatus::VERIFIED, 'is_active' => true]);
        $target = User::factory()->create([
            'role' => 'user',
            'gender' => 'female',
            'status' => 'active',
            'verification_status' => \App\Enums\VerificationStatus::VERIFIED,
            'is_active' => true,
            'is_fake' => false,
            'fake_reason' => 'Secret Admin Flag',
            'otp' => '123456',
        ]);
        $target->profile()->create(['bio' => 'Sample bio info']);

        $dto = ProfileViewDTO::fromUser($target, $viewer);
        $array = $dto->toArray();

        // Assert JsonMissing / absence of sensitive keys in root array
        $this->assertArrayNotHasKey('password', $array);
        $this->assertArrayNotHasKey('remember_token', $array);
        $this->assertArrayNotHasKey('otp', $array);
        $this->assertArrayNotHasKey('otp_expires_at', $array);
        $this->assertArrayNotHasKey('fake_reason', $array);
        $this->assertArrayNotHasKey('admin_verified', $array);
        $this->assertArrayNotHasKey('deleted_at', $array);

        // Assert sub-profile array is strictly whitelisted
        if ($array['profile']) {
            $this->assertArrayNotHasKey('user_id', $array['profile']);
            $this->assertArrayNotHasKey('id', $array['profile']);
            $this->assertArrayNotHasKey('admin_notes', $array['profile']);
        }
    }
}
