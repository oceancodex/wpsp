<?php

namespace WPSP\App\WordPress\NavigationMenus\Locations;

use WPSP\App\Widen\Traits\InstancesTrait;
use WPSPCORE\App\WordPress\NavigationMenus\Locations\BaseNavigationLocation;

class nav_primary extends BaseNavigationLocation {

	use InstancesTrait;

	// Args.
//	public $location    = 'wpsp_nav_primary';
	public $description = 'Navigation primary';

	/*
	 *
	 */

	public function customProperties() {
//		$this->location    = 'wpsp_nav_primary';
//		$this->description = 'Primary navigation menu';
	}

}