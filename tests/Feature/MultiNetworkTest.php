<?php

namespace WPSP\Tests\Feature;

use Illuminate\Support\Facades\Crypt;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use WPSP\Funcs;
use WPSP\Tests\TestCase;
use WPSPCORE\App\Console\Commands\Extends\KeyGenerateCommand;

/** Website có nhiều mạng (multi-network). */
#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
class MultiNetworkTest extends TestCase {

	private const RECORD = 'wpsp_deactivation';

	protected function setUp(): void {
		parent::setUp();

		require_once __DIR__ . '/../Support/wordpress-networks.php';
	}

	/** Bảng queue dùng chung: worker ở mạng này phải đọc được job của mạng khác. */
	public function test_every_network_uses_the_same_application_key() {
		$key = Funcs::instance()->_siteAppKey('env');
		$this->assertStringStartsWith('base64:', $key);

		$GLOBALS['fake_wp']['network'] = 2;
		$this->assertSame($key, Funcs::instance()->_siteAppKey('env'));
		$this->assertSame([], Funcs::instance()->_siteAppPreviousKeys());
	}

	/** Bản cũ lưu mỗi mạng một khóa. */
	public function test_the_old_key_of_a_network_still_decrypts_its_data() {
		$option = Funcs::instance()->_siteAppKeyOption();
		$old    = 'base64:' . base64_encode(random_bytes(32));
		update_network_option(2, $option, $old);

		config(['app.key' => $old]);
		$this->app->forgetInstance('encrypter');
		Crypt::clearResolvedInstances();
		$encrypted = Crypt::encryptString('bí mật');

		$GLOBALS['fake_wp']['network'] = 2;
		config(['app' => require dirname(__DIR__, 2) . '/config/app.php']);
		$this->assertNotSame($old, config('app.key'));
		$this->app->forgetInstance('encrypter');
		Crypt::clearResolvedInstances();
		$this->assertSame('bí mật', Crypt::decryptString($encrypted));
	}

	/** Thay khóa vì bị lộ thì khóa cũ của từng mạng cũng phải hết tác dụng. */
	public function test_key_generate_site_replaces_the_key_of_every_network() {
		$option = Funcs::instance()->_siteAppKeyOption();
		config(['app.key' => $old = Funcs::instance()->_siteAppKey()]);
		update_network_option(2, $option, 'base64:old');
		$GLOBALS['fake_wp']['network'] = 2;

		$this->app->instance('funcs', Funcs::instance());
		$this->app[\Illuminate\Contracts\Console\Kernel::class]->registerCommand(new KeyGenerateCommand());
		$this->artisan('key:generate', ['--site' => true, '--force' => true])->assertExitCode(0);

		$this->assertNotSame($old, get_network_option(1, $option));
		$this->assertSame(config('app.key'), get_network_option(1, $option));
		$this->assertSame([], Funcs::instance()->_siteAppPreviousKeys());
	}

	/** @param array<int, bool> $choices Mạng => có xóa dữ liệu không. */
	private function uninstall(array $choices, array $activeNetworks = []): void {
		$data = ['options' => ['demo'], 'network_options' => ['net_demo'], 'user_meta' => ['demo_meta'], 'tables' => ['wp_wpsp_demo']];

		foreach ([1, 2] as $network) {
			update_network_option($network, 'net_demo', 'x');
			update_network_option($network, 'active_sitewide_plugins', in_array($network, $activeNetworks, true) ? ['wpsp/main.php' => 1] : []);
		}
		foreach ($choices as $network => $delete) {
			update_network_option($network, self::RECORD, ['delete_data' => $delete, 'updated_at' => 100, 'data' => $delete ? $data : []]);
		}
		foreach (get_sites() as $site) {
			$GLOBALS['fake_wp']['options'][$site]['demo'] = 'x';
		}

		define('WP_UNINSTALL_PLUGIN', 'wpsp/main.php');
		require dirname(__DIR__, 2) . '/uninstall.php';
	}

	private function sitesWithData(): array {
		return array_keys(array_filter($GLOBALS['fake_wp']['options'], fn($options) => isset($options['demo'])));
	}

	private function droppedTables(): array {
		return array_values(array_filter($GLOBALS['fake_wp']['queries'], fn($query) => str_starts_with($query, 'DROP')));
	}

	public function test_uninstall_keeps_the_data_of_a_network_that_chose_to_keep_it() {
		$this->uninstall([1 => true, 2 => false]);

		$this->assertSame([3, 4], $this->sitesWithData());
		$this->assertSame([], $this->droppedTables());
		$this->assertSame([], $GLOBALS['fake_wp']['deleted_meta']);
		$this->assertSame('x', get_network_option(2, 'net_demo'));
	}

	public function test_uninstall_keeps_the_data_of_a_network_that_still_uses_the_plugin() {
		$this->uninstall([1 => true, 2 => true], [2]);

		$this->assertSame([3, 4], $this->sitesWithData());
		$this->assertSame([], $this->droppedTables());
	}

	public function test_uninstall_deletes_everything_when_every_network_chose_to() {
		$this->uninstall([1 => true, 2 => true]);

		$this->assertSame([], $this->sitesWithData());
		$this->assertCount(1, $this->droppedTables());
		$this->assertSame(['demo_meta'], $GLOBALS['fake_wp']['deleted_meta']);

		foreach ([1, 2] as $network) {
			$this->assertFalse(get_network_option($network, 'net_demo'));
			$this->assertFalse(get_network_option($network, self::RECORD));
		}
	}

}
