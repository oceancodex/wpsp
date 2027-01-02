<?php

namespace WPSP\Tests\Feature;

use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Symfony\Component\Finder\Finder;
use WPSP\Tests\TestCase;

/** Chạy không có WordPress, như khi dùng Pest hoặc Larastan. */
#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
class AppClassesTest extends TestCase {

	/** Package như laravel-event-sourcing nạp mọi lớp trong app/, kể cả lớp kế thừa từ WordPress. */
	public function test_every_class_can_be_loaded_without_wordpress(): void {
		$this->assertFalse(defined('ABSPATH'));

		$loaded = [];
		foreach ((new Finder())->files()->name('*.php')->in(app_path()) as $file) {
			$class = 'WPSP\\App\\' . str_replace(['/', '\\', '.php'], ['\\', '\\', ''], $file->getRelativePathname());
			if (class_exists($class)) {
				$loaded[] = $class;
			}
		}

		$this->assertContains(\WPSP\App\WordPress\ListTables\Roles::class, $loaded);
		$this->assertContains(\WPSP\App\WordPress\NavigationMenus\Walkers\CustomWalkerNavMenu::class, $loaded);
		$this->assertTrue(class_exists(\WPSPCORE\App\WordPress\Widgets\BaseWidget::class));
		$this->assertTrue(class_exists(\WP_Customize_Control::class));
	}

}
