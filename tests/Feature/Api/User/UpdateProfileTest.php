<?php

namespace Tests\Feature\Api\User;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class UpdateProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_update_their_profile(): void
    {
        $user = User::factory()->create([
            'name' => 'Old Name',
            'email' => 'old@example.com',
        ]);

        Sanctum::actingAs($user);

        $updateData = [
            'name' => 'New Name',
            'email' => 'new@example.com',
        ];

        $response = $this->putJson('/api/user', $updateData);

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Profile updated successfully',
                'user' => [
                    'id' => $user->id,
                    'name' => 'New Name',
                    'email' => 'new@example.com',
                ],
            ]);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'New Name',
            'email' => 'new@example.com',
        ]);
    }

    public function test_user_can_update_only_name(): void
    {
        $user = User::factory()->create([
            'name' => 'Old Name',
            'email' => 'user@example.com',
        ]);

        Sanctum::actingAs($user);

        $updateData = [
            'name' => 'New Name',
        ];

        $response = $this->putJson('/api/user', $updateData);

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Profile updated successfully',
                'user' => [
                    'name' => 'New Name',
                    'email' => 'user@example.com', // Should remain unchanged
                ],
            ]);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'New Name',
            'email' => 'user@example.com',
        ]);
    }

    public function test_user_can_update_only_email(): void
    {
        $user = User::factory()->create([
            'name' => 'User Name',
            'email' => 'old@example.com',
        ]);

        Sanctum::actingAs($user);

        $updateData = [
            'email' => 'new@example.com',
        ];

        $response = $this->putJson('/api/user', $updateData);

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Profile updated successfully',
                'user' => [
                    'name' => 'User Name', // Should remain unchanged
                    'email' => 'new@example.com',
                ],
            ]);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'User Name',
            'email' => 'new@example.com',
        ]);
    }

    public function test_user_cannot_update_with_existing_email(): void
    {
        $user1 = User::factory()->create(['email' => 'user1@example.com']);
        $user2 = User::factory()->create(['email' => 'user2@example.com']);

        Sanctum::actingAs($user1);

        $updateData = [
            'email' => 'user2@example.com',
        ];

        $response = $this->putJson('/api/user', $updateData);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email']);

        // Original email should remain unchanged
        $this->assertDatabaseHas('users', [
            'id' => $user1->id,
            'email' => 'user1@example.com',
        ]);
    }

    public function test_user_can_keep_same_email(): void
    {
        $user = User::factory()->create([
            'name' => 'Old Name',
            'email' => 'user@example.com',
        ]);

        Sanctum::actingAs($user);

        $updateData = [
            'name' => 'New Name',
            'email' => 'user@example.com', // Same email
        ];

        $response = $this->putJson('/api/user', $updateData);

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Profile updated successfully',
                'user' => [
                    'name' => 'New Name',
                    'email' => 'user@example.com',
                ],
            ]);
    }

    public function test_user_cannot_update_with_invalid_email_format(): void
    {
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        $updateData = [
            'email' => 'invalid-email',
        ];

        $response = $this->putJson('/api/user', $updateData);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    public function test_user_cannot_update_with_empty_name(): void
    {
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        $updateData = [
            'name' => '',
        ];

        $response = $this->putJson('/api/user', $updateData);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['name']);
    }

    public function test_user_cannot_update_with_too_long_name(): void
    {
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        $updateData = [
            'name' => str_repeat('a', 256),
        ];

        $response = $this->putJson('/api/user', $updateData);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['name']);
    }

    public function test_user_cannot_update_with_too_long_email(): void
    {
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        $updateData = [
            'email' => str_repeat('a', 250) . '@example.com',
        ];

        $response = $this->putJson('/api/user', $updateData);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    public function test_unauthenticated_user_cannot_update_profile(): void
    {
        $updateData = [
            'name' => 'New Name',
            'email' => 'new@example.com',
        ];

        $response = $this->putJson('/api/user', $updateData);

        $response->assertStatus(401);
    }

    public function test_update_profile_with_no_data_returns_success(): void
    {
        $user = User::factory()->create([
            'name' => 'Original Name',
            'email' => 'original@example.com',
        ]);

        Sanctum::actingAs($user);

        $response = $this->putJson('/api/user', []);

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Profile updated successfully',
                'user' => [
                    'name' => 'Original Name',
                    'email' => 'original@example.com',
                ],
            ]);
    }
}
