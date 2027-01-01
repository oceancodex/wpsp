<?php

namespace WPSP\Tests\Feature;

use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use WPSP\App\WordPress\RewriteFrontPages\wpsp_with_template;
use WPSP\Tests\TestCase;

/** Trang rewrite dùng template của theme khi website không có Page "rewrite-front-pages". */
#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
class RewriteFrontPageTest extends TestCase {

	protected function setUp(): void {
		require_once __DIR__ . '/../Support/wordpress-admin.php';

		parent::setUp();
	}

	private function runPage(bool $notFound, ?object $queriedObject = null): object {
		$GLOBALS['fake_wp']['query_vars'] = ['is_rewrite' => 'true'];
		$GLOBALS['wp_query']              = (object)['is_404' => $notFound, 'queried_object' => $queriedObject, 'queried_object_id' => $queriedObject?->ID];

		(new \ReflectionClass(wpsp_with_template::class))->newInstanceWithoutConstructor()->preventNotFound();

		return $GLOBALS['wp_query'];
	}

	/** body_class() của WordPress đọc ID, post_type và post_parent của queried object. */
	public function test_a_route_without_a_page_has_a_queried_object() {
		$query = $this->runPage(true);

		$this->assertFalse($query->is_404);
		$this->assertTrue($query->is_singular);
		$this->assertInstanceOf(\WP_Post::class, $query->queried_object);
		$this->assertSame([0, 'page', 0], [$query->queried_object->ID, $query->queried_object->post_type, $query->queried_object->post_parent]);
		$this->assertSame(0, $query->queried_object_id);
		$this->assertArrayNotHasKey('post', $GLOBALS);
		// WordPress 6.4 đọc comment_count của $post khi in link RSS bình luận.
		$this->assertSame('__return_false', $GLOBALS['fake_wp']['filters']['feed_links_extra_show_post_comments_feed']);
	}

	public function test_a_real_page_is_not_replaced() {
		$page = new \WP_Post((object)['ID' => 7]);

		$this->assertSame($page, $this->runPage(false, $page)->queried_object);
	}

}
