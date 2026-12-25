<?php

namespace WPSP\App\Widen\Support\Facades;

use WPSP\App\Widen\Traits\InstancesTrait;
use WPSPCORE\App\Database\Migration as MigrationCore;

class Migration extends MigrationCore {

	use InstancesTrait;

	/**
	 * Migration không bọc facade nào của Laravel → dùng chung instance với instance().
	 *
	 * @return static
	 */
	public static function wpspInstance() {
		return static::instance();
	}

}