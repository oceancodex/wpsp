<?php
echo $this->include('components.admin-pages.common.popup', [
	'id'      => 'popup_demo',
	'title'   => 'Popup demo',
	'content' => 'Đây là popup demo',
	'footer'  => '<button class="button button-secondary me-2 button-close-popup">Hủy bỏ</button> '
		. '<button class="button button-primary">Lưu lại</button>',
]);
