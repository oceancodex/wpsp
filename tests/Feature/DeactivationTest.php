<?php

namespace WPSP\Tests\Feature;

use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use WPSP\App\WordPress\Deactivation\Deactivation;
use WPSP\Funcs;
use WPSP\Tests\TestCase;

/** Hộp thoại ngừng kích hoạt ở trang Plugin. */
#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
class DeactivationTest extends TestCase {

	/** get_plugin_data() trả về tên đã đổi "&" thành "&amp;", Blade không được đổi thêm lần nữa. */
	public function test_the_plugin_name_is_escaped_once() {
		require_once __DIR__ . '/../Support/wordpress-admin.php';

		$GLOBALS['fake_wp']['caps']        = ['deactivate_plugin'];
		$GLOBALS['fake_wp']['plugin_name'] = 'A &amp; B "C"';

		$this->expectOutputRegex('~<h2[^>]*>[^<]*: A &amp; B &quot;C&quot;</h2>~');

		(new Deactivation(extraParams: ['funcs' => Funcs::instance()]))->render();
	}

}
