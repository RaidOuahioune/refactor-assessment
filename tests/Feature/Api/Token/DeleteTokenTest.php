<?php

namespace Tests\Feature\Api\Token;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DeleteTokenTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_delete_their_token(): void
    {
        $user = User::factory()->create();

        $token1 = $user->createToken('token-1');
        $token2 = $user->createToken('token-2');

        Sanctum::actingAs($user, ['*']);

        $response = $this->deleteJson("/api/tokens/{$token2->accessToken->id}");

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Token revoked successfully',
            ]);

        // Token 2 should be deleted
        $this->assertDatabaseMissing('personal_access_tokens', [
            'id' => $token2->accessToken->id,
        ]);

        // Token 1 should still exist
        $this->assertDatabaseHas('personal_access_tokens', [
            'id' => $token1->accessToken->id,
        ]);
    }    public function test_user_can_delete_their_current_token(): void
    {
        $user = User::factory()->create();

        $token1 = $user->createToken('token-1');
        $token2 = $user->createToken('token-2');

        Sanctum::actingAs($user, ['*']);

        // Delete a token
        $response = $this->deleteJson("/api/tokens/{$token1->accessToken->id}");

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Token revoked successfully',
            ]);

        // Token should be deleted
        $this->assertDatabaseMissing('personal_access_tokens', [
            'id' => $token1->accessToken->id,
        ]);

        // Other token should still exist
        $this->assertDatabaseHas('personal_access_tokens', [
            'id' => $token2->accessToken->id,
        ]);
    }

    public function test_user_cannot_delete_nonexistent_token(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('test-token');

        Sanctum::actingAs($user);

        $nonexistentId = 99999;
        $response = $this->deleteJson("/api/tokens/{$nonexistentId}");

        $response->assertStatus(404)
            ->assertJson([
                'message' => 'Token not found',
            ]);
    }

    public function test_user_cannot_delete_another_users_token(): void
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();

        $user1Token = $user1->createToken('user1-token');
        $user2Token = $user2->createToken('user2-token');

        Sanctum::actingAs($user1);

        // Try to delete user2's token
        $response = $this->deleteJson("/api/tokens/{$user2Token->accessToken->id}");

        $response->assertStatus(404)
            ->assertJson([
                'message' => 'Token not found',
            ]);

        // User2's token should still exist
        $this->assertDatabaseHas('personal_access_tokens', [
            'id' => $user2Token->accessToken->id,
        ]);
    }

    public function test_unauthenticated_user_cannot_delete_token(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('test-token');

        $response = $this->deleteJson("/api/tokens/{$token->accessToken->id}");

        $response->assertStatus(401);

        // Token should still exist
        $this->assertDatabaseHas('personal_access_tokens', [
            'id' => $token->accessToken->id,
        ]);
    }

    public function test_delete_token_with_invalid_id_format(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('test-token');

        Sanctum::actingAs($user);

        $response = $this->deleteJson('/api/tokens/invalid-id');

        $response->assertStatus(404)
            ->assertJson([
                'message' => 'Token not found',
            ]);
    }

    public function test_delete_token_with_string_id(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('test-token');

        Sanctum::actingAs($user);

        $response = $this->deleteJson('/api/tokens/abc');

        $response->assertStatus(404)
            ->assertJson([
                'message' => 'Token not found',
            ]);
    }

    public function test_delete_token_removes_only_specified_token(): void
    {
        $user = User::factory()->create();

        $tokens = collect();
        for ($i = 1; $i <= 5; $i++) {
            $tokens->push($user->createToken("token-{$i}"));
        }

        Sanctum::actingAs($user);

        // Delete the third token
        $tokenToDelete = $tokens->get(2);
        $response = $this->deleteJson("/api/tokens/{$tokenToDelete->accessToken->id}");

        $response->assertStatus(200);

        // Only the specified token should be deleted
        $this->assertDatabaseMissing('personal_access_tokens', [
            'id' => $tokenToDelete->accessToken->id,
        ]);

        // All other tokens should still exist
        foreach ($tokens->except(2) as $token) {
            $this->assertDatabaseHas('personal_access_tokens', [
                'id' => $token->accessToken->id,
            ]);
        }
    }

    public function test_delete_last_remaining_token(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('last-token');

        Sanctum::actingAs($user);

        $response = $this->deleteJson("/api/tokens/{$token->accessToken->id}");

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Token revoked successfully',
            ]);

        // Token should be deleted
        $this->assertDatabaseMissing('personal_access_tokens', [
            'id' => $token->accessToken->id,
        ]);

        // User should have no tokens
        $this->assertCount(0, $user->fresh()->tokens);
    }
}
