<?php
namespace WPSP\App\WordPress\MediaColumns;

use Illuminate\Http\Request;
use WPSP\App\Services\TestService;
use WPSP\App\Widen\Traits\InstancesTrait;
use WPSP\Funcs;
use WPSPCORE\App\WordPress\MediaColumns\BaseMediaColumn;

class custom_column_view extends BaseMediaColumn {

	use InstancesTrait;

//	public $column_name             = 'wpsp_custom_column_view';
	public $column_title            = 'Custom column view';
	public $column_add_priority     = 9999;
	public $column_content_priority = 9999;
//	public $before_column           = [];
//	public $after_column            = ['name'];
	public $position                = 2;
	public $sortable                = true;

	/*
	 *
	 */

	public function customProperties() {}

	/*
	 *
	 */

	public function index($column_name, $post_id, Request $request, TestService $testService) {
//		echo $column_name . ' - ' . $post_id . ' - ' . $testService->test() . ' > ' . $testService->subTestService->subTest();
		echo Funcs::view('media-columns.custom_column_view');
	}

	/*
	 *
	 */

	public function sort($query) {
		if (!is_admin()) return;

		$orderby = $query->query_vars['orderby'] ?? null;

		if ($orderby === $this->column_name) {
			// Sort theo meta key.
//			$query->query_vars['meta_key'] = 'icon';
//			$query->query_vars['orderby'] = 'meta_value';

			$query->query_vars['orderby'] = 'ID'; // WP_Query (attachment) không có cột term_id.
		}
	}

}