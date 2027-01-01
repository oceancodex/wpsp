<?php

namespace WPSP\App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** Từ chối chuỗi có byte không phải UTF-8: database không lưu được và báo lỗi, khiến trang trả về 500. */
class ValidUtf8 implements ValidationRule {

	public function validate(string $attribute, mixed $value, Closure $fail): void {
		if (is_string($value) && !mb_check_encoding($value, 'UTF-8')) {
			$fail(':attribute chứa ký tự không hợp lệ.');
		}
	}

}
