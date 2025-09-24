<?php

namespace Tests\Feature\Api\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class LogoutAllTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_logout_from_all_devices(): void
    {
        $user = User::factory()->create();
        $token1 = $user->createToken('token-1');
        $token2 = $user->createToken('token-2');
        $token3 = $user->createToken('token-3');

        Sanctum::actingAs($user, ['*']);

        $response = $this->postJson('/api/logout-all');

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Logged out from all devices successfully',
            ]);

        // All tokens should be deleted
        $this->assertDatabaseMissing('personal_access_tokens', [
            'id' => $token1->accessToken->id,
        ]);
        $this->assertDatabaseMissing('personal_access_tokens', [
            'id' => $token2->accessToken->id,
        ]);
        $this->assertDatabaseMissing('personal_access_tokens', [
            'id' => $token3->accessToken->id,
        ]);
    }    public function test_unauthenticated_user_cannot_logout_from_all_devices(): void
    {
        $response = $this->postJson('/api/logout-all');

        $response->assertStatus(401);
    }

    public function test_logout_all_only_affects_current_user_tokens(): void
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();

        $user1Token = $user1->createToken('user1-token');
        $user2Token = $user2->createToken('user2-token');

        Sanctum::actingAs($user1, ['*']);

        $response = $this->postJson('/api/logout-all');

        $response->assertStatus(200);

        // User 1's token should be deleted
        $this->assertDatabaseMissing('personal_access_tokens', [
            'id' => $user1Token->accessToken->id,
        ]);

        // User 2's token should still exist
        $this->assertDatabaseHas('personal_access_tokens', [
            'id' => $user2Token->accessToken->id,
        ]);
    }    public function test_logout_all_with_no_tokens(): void
    {
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        $response = $this->postJson('/api/logout-all');

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Logged out from all devices successfully',
            ]);
    }
}
