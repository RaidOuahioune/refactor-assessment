<?php

namespace Tests\Feature\Api\User;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DeleteAccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_delete_their_account(): void
    {
        $user = User::factory()->create([
            'password' => bcrypt('password123'),
        ]);

        $token1 = $user->createToken('token-1');
        $token2 = $user->createToken('token-2');

        Sanctum::actingAs($user);

        $deleteData = [
            'password' => 'password123',
        ];

        $response = $this->deleteJson('/api/user', $deleteData);

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Account deleted successfully',
            ]);

        // User should be deleted
        $this->assertDatabaseMissing('users', [
            'id' => $user->id,
        ]);

        // All tokens should be deleted
        $this->assertDatabaseMissing('personal_access_tokens', [
            'id' => $token1->accessToken->id,
        ]);
        $this->assertDatabaseMissing('personal_access_tokens', [
            'id' => $token2->accessToken->id,
        ]);
    }

    public function test_user_cannot_delete_account_with_wrong_password(): void
    {
        $user = User::factory()->create([
            'password' => bcrypt('password123'),
        ]);

        Sanctum::actingAs($user);

        $deleteData = [
            'password' => 'wrongpassword',
        ];

        $response = $this->deleteJson('/api/user', $deleteData);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['password']);

        // User should still exist
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
        ]);
    }

    public function test_user_cannot_delete_account_without_password(): void
    {
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        $response = $this->deleteJson('/api/user', []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['password']);

        // User should still exist
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
        ]);
    }

    public function test_unauthenticated_user_cannot_delete_account(): void
    {
        $deleteData = [
            'password' => 'password123',
        ];

        $response = $this->deleteJson('/api/user', $deleteData);

        $response->assertStatus(401);
    }

    public function test_account_deletion_only_affects_current_user(): void
    {
        $user1 = User::factory()->create([
            'password' => bcrypt('password123'),
        ]);
        $user2 = User::factory()->create();

        $user1Token = $user1->createToken('user1-token');
        $user2Token = $user2->createToken('user2-token');

        Sanctum::actingAs($user1);

        $deleteData = [
            'password' => 'password123',
        ];

        $response = $this->deleteJson('/api/user', $deleteData);

        $response->assertStatus(200);

        // User 1 should be deleted
        $this->assertDatabaseMissing('users', [
            'id' => $user1->id,
        ]);

        // User 2 should still exist
        $this->assertDatabaseHas('users', [
            'id' => $user2->id,
        ]);

        // User 1's tokens should be deleted
        $this->assertDatabaseMissing('personal_access_tokens', [
            'id' => $user1Token->accessToken->id,
        ]);

        // User 2's tokens should still exist
        $this->assertDatabaseHas('personal_access_tokens', [
            'id' => $user2Token->accessToken->id,
        ]);
    }

    public function test_deleted_user_tokens_are_completely_removed(): void
    {
        $user = User::factory()->create([
            'password' => bcrypt('password123'),
        ]);

        // Create multiple tokens
        $tokens = collect();
        for ($i = 1; $i <= 5; $i++) {
            $tokens->push($user->createToken("token-{$i}"));
        }

        Sanctum::actingAs($user);

        // Verify tokens exist before deletion
        $this->assertCount(5, $user->tokens);

        $deleteData = [
            'password' => 'password123',
        ];

        $response = $this->deleteJson('/api/user', $deleteData);

        $response->assertStatus(200);

        // Verify all tokens are deleted
        foreach ($tokens as $token) {
            $this->assertDatabaseMissing('personal_access_tokens', [
                'id' => $token->accessToken->id,
            ]);
        }
    }
}
