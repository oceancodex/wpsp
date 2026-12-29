<?php

namespace WPSP\App\Widen\Traits;

use WPSP\Funcs;

trait InstancesTrait {

	public static $instances = [];

	/**
	 * @return static
	 */
	public static function instance() {
		$class = static::class;

		if (!isset(self::$instances[$class])) {
			// Bảng danh sách có constructor riêng ($args, $allowScreenIds...), tự lấy các giá trị bên dưới trong beforeInstanceConstruct().
			if (is_subclass_of($class, \WP_List_Table::class)) {
				return self::$instances[$class] = new static();
			}

			$funcs = Funcs::instance();

			self::$instances[$class] = new static(
				$funcs->_getMainPath(),
				$funcs->_getRootNamespace(),
				$funcs->_getPrefixEnv(),
				[]
			);
		}

		return self::$instances[$class];
	}

	/*
	 *
	 */

	public function beforeInstanceConstruct() {
		$funcs               = Funcs::instance();
		$this->funcs         = $funcs;
		$this->mainPath      = $funcs->_getMainPath();
		$this->rootNamespace = $funcs->_getRootNamespace();
		$this->prefixEnv     = $funcs->_getPrefixEnv();
	}

}