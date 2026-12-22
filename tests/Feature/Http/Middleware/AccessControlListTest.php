<?php

namespace Tests\Feature\Http\Middleware;

use App\Models\User;
use Base\ACL\Models\Permission;
use Base\ACL\Models\Role;
use Base\User\Models\Profile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccessControlListTest extends TestCase
{
	use RefreshDatabase;

	public function test_invalid_token_is_rejected(): void
	{
		$this->withToken('invalid')
			->getJson('/api/profile')
			->assertUnauthorized()
			->assertJson(['message' => 'Unauthenticated.']);
	}

	public function test_user_without_permission_is_rejected(): void
	{
		$user = $this->createUserWithMethods(['token.view']);

		$this->withToken($user->createToken('test')->plainTextToken)
			->getJson('/api/profile')
			->assertUnauthorized()
			->assertExactJson(['Unauthorized']);
	}

	public function test_user_with_permission_is_allowed(): void
	{
		$user = $this->createUserWithMethods(['user.view']);
		$profile = Profile::factory()->create(['user_id' => $user->id]);

		$this->withToken($user->createToken('test')->plainTextToken)
			->getJson('/api/profile')
			->assertOk()
			->assertJson(['id' => $profile->id, 'user_id' => $user->id]);
	}

	private function createUserWithMethods(array $methods): User
	{
		$permission = Permission::factory()->create([
			'name' => 'TEST_PERMISSION',
			'description' => 'Test permission',
			'type' => 'METHOD',
			'content' => $methods,
		]);

		$role = Role::factory()->create([
			'name' => 'TEST_ROLE',
			'description' => 'Test role',
		]);
		$role->permissions()->attach($permission);

		$user = User::factory()->create();
		$user->roles()->attach($role);

		return $user;
	}
}
