<?php

namespace WPSP\App\WordPress\Shortcodes;

use Illuminate\Http\Request;
use WPSP\App\Widen\Traits\InstancesTrait;
use WPSP\App\WordPress\NavigationMenus\Menus\Menu1;
use WPSP\App\WordPress\NavigationMenus\Menus\Menu2;
use WPSPCORE\App\WordPress\Shortcodes\BaseShortcode;

class custom_shortcode extends BaseShortcode {

	use InstancesTrait;

//	public $shortcode = null;

	/*
	 *
	 */

	public function customProperties() {
//		$this->shortcode = 'wpsp_custom_shortcode';
	}

	/*
	 *
	 */

	public function index($atts, $content, $tag, Request $request, Menu1 $menu1) {
		// Shortcode nên return nội dung. Phần echo cũng được giữ đúng chỗ, nhưng luôn đứng trước phần return.
		$html = '<pre style="background:white;z-index:9999;position:relative">' . esc_html(print_r($this->request->route('endpoint') ?? null, true)) . '</pre>';
//		return $html . Menu1::render() . Menu2::render();
		return $html . $menu1->render();
//		return Funcs::view('shortcodes.custom_shortcode', compact('content'))->render();
	}

}