<?php

namespace WPSP\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use WPSP\App\Models\UsersModel;
use WPSP\Tests\TestCase;

class AuthTest extends TestCase {

	use RefreshDatabase;

	public function test_a_user_can_log_in_and_out() {
		$user = UsersModel::withoutEvents(fn() => UsersModel::query()->forceCreate([
			'name'     => 'tester',
			'email'    => 'tester@example.test',
			'password' => Hash::make('secret-for-test'),
		]));

		$this->assertFalse(Auth::attempt(['email' => 'tester@example.test', 'password' => 'wrong']));
		$this->assertGuest();

		$this->assertTrue(Auth::attempt(['email' => 'tester@example.test', 'password' => 'secret-for-test']));
		$this->assertAuthenticatedAs($user);

		Auth::logout();
		$this->assertGuest();
	}

}
