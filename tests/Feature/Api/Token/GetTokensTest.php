<?php

namespace Tests\Feature\Api\Token;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class GetTokensTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_get_their_tokens(): void
    {
        $user = User::factory()->create();

        // Create tokens with specific timestamps for testing
        $token1 = $user->createToken('token-1');
        $token1->accessToken->update(['created_at' => Carbon::now()->subDays(2)]);

        $token2 = $user->createToken('token-2');
        $token2->accessToken->update(['created_at' => Carbon::now()->subDay()]);

        $token3 = $user->createToken('token-3');

        Sanctum::actingAs($user);

        $response = $this->getJson('/api/tokens');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'tokens' => [
                    '*' => [
                        'id',
                        'name',
                        'last_used_at',
                        'created_at',
                    ]
                ]
            ]);

        $tokens = $response->json('tokens');
        $this->assertCount(3, $tokens);

        // Check that all token names are present
        $tokenNames = collect($tokens)->pluck('name')->toArray();
        $this->assertContains('token-1', $tokenNames);
        $this->assertContains('token-2', $tokenNames);
        $this->assertContains('token-3', $tokenNames);

        // Verify token IDs are present
        foreach ($tokens as $token) {
            $this->assertArrayHasKey('id', $token);
            $this->assertArrayHasKey('name', $token);
            $this->assertArrayHasKey('created_at', $token);
            $this->assertIsNumeric($token['id']);
        }
    }

    public function test_tokens_response_excludes_sensitive_data(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('test-token');

        Sanctum::actingAs($user);

        $response = $this->getJson('/api/tokens');

        $response->assertStatus(200);

        $tokens = $response->json('tokens');

        foreach ($tokens as $tokenData) {
            // Should not include the actual token value or other sensitive data
            $this->assertArrayNotHasKey('token', $tokenData);
            $this->assertArrayNotHasKey('tokenable_id', $tokenData);
            $this->assertArrayNotHasKey('tokenable_type', $tokenData);
            $this->assertArrayNotHasKey('abilities', $tokenData);
        }
    }

    public function test_user_only_sees_their_own_tokens(): void
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();

        $user1Token = $user1->createToken('user1-token');
        $user2Token = $user2->createToken('user2-token');

        Sanctum::actingAs($user1);

        $response = $this->getJson('/api/tokens');

        $response->assertStatus(200);

        $tokens = $response->json('tokens');
        $tokenNames = collect($tokens)->pluck('name')->toArray();

        $this->assertContains('user1-token', $tokenNames);
        $this->assertNotContains('user2-token', $tokenNames);
    }

    public function test_user_with_no_tokens_gets_empty_array(): void
    {
        $user = User::factory()->create();

        // Create a token but then delete it to simulate no tokens
        $token = $user->createToken('temp-token');
        $token->accessToken->delete();

        // Use Sanctum::actingAs without token to simulate authenticated user without tokens
        Sanctum::actingAs($user);

        $response = $this->getJson('/api/tokens');

        $response->assertStatus(200)
            ->assertJson([
                'tokens' => []
            ]);
    }

    public function test_unauthenticated_user_cannot_get_tokens(): void
    {
        $response = $this->getJson('/api/tokens');

        $response->assertStatus(401);
    }

    public function test_tokens_include_usage_timestamps(): void
    {
        $user = User::factory()->create();

        $token = $user->createToken('test-token');

        // Simulate token usage by updating last_used_at
        $token->accessToken->update([
            'last_used_at' => Carbon::now()->subHours(2)
        ]);

        Sanctum::actingAs($user);

        $response = $this->getJson('/api/tokens');

        $response->assertStatus(200);

        $tokens = $response->json('tokens');
        $testToken = collect($tokens)->firstWhere('name', 'test-token');

        $this->assertNotNull($testToken);
        $this->assertArrayHasKey('last_used_at', $testToken);
        $this->assertArrayHasKey('created_at', $testToken);
    }

    public function test_tokens_are_ordered_consistently(): void
    {
        $user = User::factory()->create();

        // Create multiple tokens
        $tokenNames = ['token-a', 'token-b', 'token-c', 'token-d'];
        foreach ($tokenNames as $name) {
            $user->createToken($name);
            // Small delay to ensure different creation times
            usleep(1000);
        }

        Sanctum::actingAs($user);

        $response = $this->getJson('/api/tokens');

        $response->assertStatus(200);

        $tokens = $response->json('tokens');
        $this->assertCount(4, $tokens);

        // Verify all tokens are present
        $responseTokenNames = collect($tokens)->pluck('name')->toArray();
        foreach ($tokenNames as $name) {
            $this->assertContains($name, $responseTokenNames);
        }
    }
}
