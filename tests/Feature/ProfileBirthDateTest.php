<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileBirthDateTest extends TestCase
{
    use RefreshDatabase;

    public function test_birth_date_can_be_read_updated_and_cleared_in_the_authenticated_profile(): void
    {
        $user = User::factory()->create(['phone' => null]);

        $this->getJson('/api/v1/auth/profile')->assertUnauthorized();
        $this->actingAs($user)->getJson('/api/v1/auth/profile')
            ->assertOk()->assertJsonPath('user.birth_date', null);

        $this->putJson('/api/v1/auth/profile', ['birth_date' => '2000-02-29'])
            ->assertOk()->assertJsonPath('user.birth_date', '2000-02-29');
        $this->getJson('/api/v1/auth/profile')->assertOk()->assertJsonPath('user.birth_date', '2000-02-29');

        foreach (['2001-02-29', today()->addDay()->toDateString()] as $invalidDate) {
            $this->putJson('/api/v1/auth/profile', ['birth_date' => $invalidDate])
                ->assertUnprocessable()->assertJsonValidationErrors('birth_date');
        }

        $this->putJson('/api/v1/auth/profile', ['birth_date' => null])
            ->assertOk()->assertJsonPath('user.birth_date', null);
        $this->assertNull($user->fresh()->birth_date);
    }
}
