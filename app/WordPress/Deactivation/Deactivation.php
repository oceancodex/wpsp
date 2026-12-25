<?php

namespace WPSP\App\WordPress\Deactivation;

use WPSP\App\Widen\Traits\InstancesTrait;
use WPSP\Funcs;
use WPSPCORE\App\WordPress\Deactivation\BaseDeactivation;

/**
 * Hộp thoại khi ngừng kích hoạt plugin: hỏi lý do, và hỏi giữ hay xoá dữ liệu khi plugin bị xoá.
 * Giao diện: resources/views/deactivation/modal. Phần xoá dữ liệu: uninstall.php.
 */
class Deactivation extends BaseDeactivation {

	use InstancesTrait;

//	public $enabled = false; // Tắt hộp thoại.

	/*
	 *
	 */

	/** Các lý do cho sẵn: [mã => nhãn]. Mã được lưu lại nên không đổi mã sau khi phát hành. */
	public function reasons(): array {
		return [
			'temporary'    => Funcs::trans('I only need to turn it off temporarily', null, true),
			'not_working'  => Funcs::trans('The plugin does not work properly', null, true),
			'missing'      => Funcs::trans('It lacks a feature I need', null, true),
			'found_better' => Funcs::trans('I found a better plugin', null, true),
			'not_needed'   => Funcs::trans('I no longer need it', null, true),
			'other'        => Funcs::trans('Other reason', null, true),
		];
	}

	/** Option riêng của plugin, ngoài phần đã tự tìm được (OptionModel, widget, bản cập nhật). */
	public function options(): array {
		return array_merge(parent::options(), [
//			'wpsp_my_option',
		]);
	}

	/** Bảng riêng của plugin, ngoài các bảng do migration tạo (đã tự tìm được). Ghi tên đầy đủ, có tiền tố. */
	public function tables(): array {
		return array_merge(parent::tables(), [
//			$GLOBALS['wpdb']->base_prefix . 'wpsp_my_table',
		]);
	}

	/** User meta riêng của plugin. */
	public function userMeta(): array {
		return array_merge(parent::userMeta(), [
			'wpsp_phone', // App\WordPress\UserMetaBoxes\custom_user_meta_box.
		]);
	}

	/**
	 * Chạy sau khi lưu. Muốn nhận lý do về máy chủ của bạn thì gửi ở đây; hãy nói rõ với người dùng trong hộp thoại.
	 *
	 * @param array{reason: string, note: string, user_id: int, at: int, delete_data: bool, data: array} $record
	 */
	public function saved(array $record): void {
//		wp_remote_post('https://domain.com/api/feedback', ['blocking' => false, 'body' => ['reason' => $record['reason'], 'note' => $record['note']]]);
	}

}