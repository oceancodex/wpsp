<?php

namespace WPSP\Tests\Feature;

use Illuminate\Support\Facades\Route;
use WPSP\Tests\TestCase;

class RoutesTest extends TestCase {

	public function test_the_health_route_works() {
		$this->get('/up')->assertOk();
	}

	public function test_an_unknown_path_is_not_found() {
		$this->get('/this-path-does-not-exist')->assertNotFound();
	}

	public function test_a_named_route_receives_its_parameters() {
		Route::get('/hello/{name}', fn(string $name) => ['name' => $name])->name('test.hello');
		Route::getRoutes()->refreshNameLookups();

		$this->getJson(route('test.hello', ['name' => 'wpsp']))->assertOk()->assertExactJson(['name' => 'wpsp']);
	}

}
