<?php

use WPSP\Funcs;

return [

	/*
    |--------------------------------------------------------------------------
    | View Storage Paths
    |--------------------------------------------------------------------------
    |
    | Most templating systems load templates from disk. Here you may specify
    | an array of paths that should be checked for your views. Of course
    | the usual WPSP view path has already been registered for you.
    |
    */

	'paths' => [
		Funcs::instance()->_getResourcesPath('views'),
	],

	/*
    |--------------------------------------------------------------------------
    | Compiled View Path
    |--------------------------------------------------------------------------
    |
    | This option determines where all the compiled Blade templates will be
    | stored for your application.
    |
    | Giữ trong thư mục plugin, không theo storage trong wp-content/uploads: đây là mã PHP, và cần được bỏ đi
    | mỗi khi plugin cập nhật.
    |
    */

	'compiled' => env('WPSP_VIEW_COMPILED_PATH', Funcs::instance()->_getMainPath('storage/framework/views')),

];