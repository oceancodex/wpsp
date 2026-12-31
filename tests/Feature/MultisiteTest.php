<?php

namespace WPSP\Tests\Feature;

use Illuminate\Queue\WorkerOptions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use WPSP\Tests\Support\RecordSiteJob;
use WPSP\Tests\TestCase;
use WPSPCORE\App\Support\SiteContext;

/** Cache, URL và job phải theo đúng site con đang chạy. */
#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
class MultisiteTest extends TestCase {

	protected string $cachePath;

	protected function setUp(): void {
		require_once __DIR__ . '/../Support/wordpress-multisite.php';

		parent::setUp();

		$this->cachePath = sys_get_temp_dir() . '/wpsp-multisite-' . uniqid();

		config([
			'cache.default'                       => 'file',
			'cache.limiter'                       => null,
			'cache.stores.file.path'              => $this->cachePath,
			'cache.stores.file.lock_path'         => $this->cachePath,
			'app.url'                             => 'https://main.test',
			'mail.mailers.smtp.local_domain'      => 'main.test',
			'sanctum.stateful'                    => ['main.test'],
			'permission.cache.store'              => 'default',
		]);
	}

	protected function tearDown(): void {
		foreach (glob($this->cachePath . '*') ?: [] as $directory) {
			$this->app['files']->deleteDirectory($directory);
		}

		parent::tearDown();
	}

	protected function start(): SiteContext {
		$context = new SiteContext($this->app);
		$context->register();
		$context->useSiteUrl();

		return $context;
	}

	protected function onSite(int $id, callable $callback) {
		switch_to_blog($id);

		try {
			return $callback();
		}
		finally {
			restore_current_blog();
		}
	}

	public function test_urls_follow_switch_to_blog() {
		$this->start();
		Route::get('demo', fn() => null)->name('demo');
		Route::getRoutes()->refreshNameLookups();
		$links = fn() => [url('/x'), route('demo')];

		$this->assertSame(['https://main.test/x', 'https://main.test/demo'], $links());
		$this->assertSame(['https://two.test/x', 'https://two.test/demo'], $this->onSite(2, $links));
		$this->assertSame('https://main.test/three/x', $this->onSite(3, fn() => url('/x')));
		$this->assertSame('https://main.test/x', url('/x'));

		// Code của plugin tự đặt địa chỉ gốc thì giữ nguyên.
		url()->forceRootUrl('https://cdn.test');
		$this->assertSame('https://cdn.test/x', $this->onSite(2, fn() => url('/x')));
	}

	public function test_each_site_has_its_own_cache() {
		$this->start();

		Cache::put('key', 'main', 60);
		$this->assertNull($this->onSite(2, fn() => Cache::get('key')));

		$this->onSite(2, fn() => Cache::put('key', 'two', 60));
		$this->assertSame('main', Cache::get('key'));
		$this->assertSame('two', $this->onSite(2, fn() => Cache::get('key')));
		$this->assertNull($this->onSite(3, fn() => Cache::get('key')));
	}

	public function test_shared_drivers_get_a_prefix_per_site_and_the_main_site_keeps_its_own() {
		$this->start();
		$main = config('cache.prefix');

		$this->assertNull(config('cache.stores.redis.prefix'));
		$this->assertSame("site2-$main", $this->onSite(2, fn() => config('cache.stores.redis.prefix')));
		$this->assertSame("site2-$main", $this->onSite(2, fn() => config('cache.stores.memcached.prefix')));
		$this->assertNull(config('cache.stores.redis.prefix'));
	}

	public function test_data_of_network_tables_stays_in_a_shared_store() {
		$this->start();

		$this->assertSame('network_file', config('permission.cache.store'));
		$this->assertSame('network_file', config('cache.limiter'));

		Cache::store('network_file')->put('roles', 'x', 60);
		$this->assertSame('x', $this->onSite(2, fn() => Cache::store('network_file')->get('roles')));
	}

	public function test_a_cached_config_can_be_loaded_again() {
		$this->start();
		$cached = config()->all();

		// Request sau, ở site 2, đọc lại config đã lưu bằng config:cache ở site chính.
		switch_to_blog(2);
		config()->set($cached);
		$this->start();

		$this->assertSame('network_file', config('permission.cache.store'));
		$this->assertStringEndsWith('-site2', config('cache.stores.file.path'));
		$this->assertStringEndsNotWith('-site2', config('cache.stores.network_file.path'));
		$this->assertSame('https://two.test', config('app.url'));
		$this->assertSame('two.test', config('mail.mailers.smtp.local_domain'));
		$this->assertContains('two.test', config('sanctum.stateful'));
	}

	public function test_cache_clear_clears_every_site() {
		$this->start();

		Cache::put('key', 'main', 60);
		$this->onSite(2, fn() => Cache::put('key', 'two', 60));
		$this->artisan('cache:clear')->assertExitCode(0);

		$this->assertNull(Cache::get('key'));
		$this->assertNull($this->onSite(2, fn() => Cache::get('key')));
	}

	public function test_per_site_cache_can_be_turned_off() {
		config(['cache.per_site' => false]);
		$this->start();

		Cache::put('key', 'main', 60);
		$this->assertSame('main', $this->onSite(2, fn() => Cache::get('key')));
	}

	public function test_a_job_runs_on_the_site_that_queued_it() {
		$this->start();
		$this->useDatabaseQueue();

		$this->onSite(2, function() {
			RecordSiteJob::dispatch();
			RecordSiteJob::dispatch(fail: true);
		});
		RecordSiteJob::dispatch();
		$this->work(3);

		$this->assertSame([
			[2, 'https://two.test/x', 'https://two.test'],
			[2, 'https://two.test/x', 'https://two.test'],
			[1, 'https://main.test/x', 'https://main.test'],
		], RecordSiteJob::$ran);
		$this->assertSame(1, get_current_blog_id());
		$this->assertSame([], $GLOBALS['fake_wp']['stack']);
	}

	public function test_a_job_of_a_deleted_site_does_not_run_on_another_site() {
		$this->start();
		$this->useDatabaseQueue();

		// Không dùng fn(): Laravel chỉ đẩy job khi object mà dispatch() trả về bị huỷ, lúc đó đã rời site 3.
		$this->onSite(3, function() {
			RecordSiteJob::dispatch();
		});
		$GLOBALS['fake_wp']['sites'] = [1, 2];
		$this->work(1);

		$this->assertSame([], RecordSiteJob::$ran);
		$this->assertSame(1, get_current_blog_id());
	}

	protected function useDatabaseQueue(): void {
		config(['queue.default' => 'database', 'queue.failed.driver' => 'null']);

		Schema::create(config('queue.connections.database.table'), function($table) {
			$table->id();
			$table->string('queue')->index();
			$table->longText('payload');
			$table->unsignedTinyInteger('attempts');
			$table->unsignedInteger('reserved_at')->nullable();
			$table->unsignedInteger('available_at');
			$table->unsignedInteger('created_at');
		});
	}

	protected function work(int $jobs): void {
		for ($i = 0; $i < $jobs; $i++) {
			$this->app['queue.worker']->runNextJob('database', 'default', new WorkerOptions(maxTries: 1));
		}
	}

}
