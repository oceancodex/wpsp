<?php

namespace WPSP\App\Http\Requests;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use WPSP\App\Exceptions\InvalidDataException;
use WPSP\App\Rules\ValidUtf8;
use WPSP\Funcs;

class UsersUpdateRequest extends FormRequest {

	// Đặt "input_user_id" để đảm bảo 2 việc:
	// 1. User hiện tại giữ nguyên "email, username" thì vẫn validate thành công.
	// 2. User hiện tại không thể đổi "email, username" thành email, username của một người khác.
	public $input_user_id = null;
	public $authUser      = null;

	/**
	 * Xác định xem người dùng hiện tại có được phép gửi request này không.
	 *
	 * Bạn có thể thêm logic kiểm tra phân quyền tại đây.
	 * Ví dụ: chỉ admin mới được phép cập nhật settings.
	 */
	public function authorize() {
		$authUserId    = $this->user()->id ?? $this->authUser->id ?? $this->authUser->ID ?? null;
		$currentUserId = $this->input_user_id ?? $this->route('id') ?? $this->input('id') ?? null;
		return current_user_can('administrator') || ($currentUserId == $authUserId && $currentUserId && $authUserId);
	}

	/**
	 * Chỉnh sửa dữ liệu trước khi validate.
	 *
	 * Ví dụ: ép kiểu boolean, cắt khoảng trắng,...
	 */
	public function prepareForValidation() {
//		if ($this->has('name')) {
//			$this->merge([
//				'name' => filter_var(
//					$this->input('name'),
//					FILTER_VALIDATE_BOOLEAN,
//					FILTER_NULL_ON_FAILURE
//				),
//			]);
//		}
	}

	/**
	 * Các rules (luật) validate cho dữ liệu gửi lên.
	 *
	 * Mỗi key tương ứng với tên field trong request.
	 * Tự động kiểm tra dữ liệu và trả về lỗi 422 nếu không hợp lệ.
	 */
	public function rules() {
		return [
			'name' => [
				'bail', // Sai ký tự thì không truy vấn "unique".
				'required',
				'string',
				new ValidUtf8(),
				'max:255',
				Rule::unique('users', 'name')->ignore($this->input_user_id ?: $this->route('id') ?: $this->user()->id)
			],
			'email' => [
				'required',
				'email',
				'max:255',
				Rule::unique('users', 'email')->ignore($this->input_user_id ?: $this->route('id') ?: $this->user()->id)
			],
		];
	}

	/**
	 * Tùy chỉnh message lỗi trả về cho từng rule.
	 * Ứng dụng sẽ dùng các message này nếu rule tương ứng bị vi phạm.
	 */
	public function messages() {
		return [
			'email.required' => 'Email là bắt buộc.',
			'email.email'    => 'Email không hợp lệ.',
			'email.unique'   => 'Email đã được sử dụng.',
		];
	}

	/**
	 * (Tùy chọn) Tùy chỉnh tên hiển thị cho các field.
	 */
	public function attributes() {
		return [
			'email' => 'Email',
			'name'  => 'Tên',
		];
	}

	/**
	 * Xử lý dữ liệu sau khi validated.
	 */
	public function passedValidation() {}

	/**
	 * Tùy biến logic sau khi chạy xong validate và trước khi validate thành công.
	 */
	public function after() {
		return [
//			function($validator) {
//				$value = $this->input('settings.setting_1');
//
//				if (!$value && current_user_can('administrator')) {
//					$validator->errors()->add('settings.logo', 'Bạn là admin, bạn cần điền "setting_1".');
//				}
//			},
		];
	}

	/**
	 * Xử lý ủy quyền không thành công.
	 */
//	protected function failedAuthorization() {
//		// Nếu là Rest API thì cần phải chuyển header content type sang HTML.
//		header('Content-Type: text/html; charset=utf-8');
//		throw new AuthorizationException('This action is unauthorized.');
//	}

	/**
	 * Tùy chỉnh cách phản hồi khi validate không thành công.
	 */
	public function failedValidation($validator) {
		if (Funcs::wantsJson()) {
			wp_send_json([
				'success' => false,
				'errors'  => $validator->errors()->messages(),
				'message' => 'Dữ liệu không hợp lệ',
			], 422);
			exit;
		}

		redirect()->back()->withErrors($validator)->withInput()->setContent(null)->send();
		exit;

		// Nếu là Rest API thì cần phải chuyển header content type sang HTML.
		header('Content-Type: text/html; charset=utf-8');

		// Kèm lỗi validate gốc: InvalidDataException tự tạo danh sách lỗi. Không truyền sẵn HTML, vì HTML sẽ bị mã hóa thành chữ.
		$e = new ValidationException($validator);
		throw new InvalidDataException($e->getMessage(), 422, $e);

//		parent::failedValidation($validator);
	}

}