<?php

namespace WPSP\Routes;

use WPSP\App\Widen\Routes\TaxonomyColumns\TaxonomyColumns as Route;
use WPSP\App\WordPress\TaxonomyColumns\custom_column;
use WPSP\App\WordPress\TaxonomyColumns\custom_column_view;
use WPSPCORE\App\Routes\TaxonomyColumns\TaxonomyColumnsRouteTrait;

class TaxonomyColumns {

	use TaxonomyColumnsRouteTrait;

	/*
	 *
	 */

	public function taxonomy_columns() {
//		Route::name('wpsp_taxonomy_columns.')->prefix('wpsp-taxonomy-columns')->group(function() {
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