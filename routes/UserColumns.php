<?php

namespace WPSP\Routes;

use WPSP\App\Widen\Routes\UserColumns\UserColumns as Route;
use WPSP\App\WordPress\UserColumns\custom_column;
use WPSP\App\WordPress\UserColumns\custom_column_view;
use WPSPCORE\App\Routes\UserColumns\UserColumnsRouteTrait;

class UserColumns {

	use UserColumnsRouteTrait;

	/*
	 *
	 */

	public function user_columns() {
//		Route::name('wpsp_user_columns.')->prefix('wpsp-user-columns')->group(function() {
			Route::column('wpsp_custom_column', [custom_column::class, 'index']);
			Route::column('wpsp_custom_column_view', [custom_column_view::class, 'index']);
//		});
	}

	/*
	 *
	 */

	public function actions() {}

	public function filters() {}

}