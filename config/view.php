<?php

use WPSP\Funcs;

$compiled = Funcs::instance()->_getMainPath('storage/framework/views');

// Thư mục plugin chỉ đọc: lưu trong uploads. Tên kèm ngày của main.php để bản cập nhật không dùng lại tệp cũ.
if (!is_writable($compiled)) {
	$compiled = Funcs::instance()->_getStoragePath('framework/views-' . filemtime(Funcs::instance()->_getMainPath('main.php')));
}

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
    | mỗi khi plugin cập nhật. Chỉ dùng uploads khi thư mục plugin không ghi được (xem đầu tệp).
    |
    */

	'compiled' => env('WPSP_VIEW_COMPILED_PATH', $compiled),

];