<?php

namespace WPSP\App\Exceptions;

use WPSP\App\Widen\Traits\InstancesTrait;
use WPSP\Funcs;
use WPSPCORE\App\Exceptions\BaseException;

class ORMMappingException extends BaseException {

	use InstancesTrait;

	protected $originalException;

	public function __construct($message = "", $code = 500, ?\Throwable $previous = null) {
		parent::__construct($message, $code, $previous);
		$this->originalException = $previous;
	}

	/**
	 * Render exception response
	 */
	public function render() {
		status_header(500);

		$message = $this->getMessage();

		/**
		 * Với request AJAX hoặc REST API.
		 */
		if (Funcs::expectsJson()) {

			// Debug mode - hiển thị thông tin chi tiết
			if (Funcs::isDebug()) {
				wp_send_json([
					'success' => false,
					'data'    => null,
					'errors'  => [
						[
							'type'      => 'ORMMappingException',
							'message'   => $message,
							'file'      => $this->getFile(),
							'line'      => $this->getLine(),
							'exception' => get_class($this->originalException ?: $this),
						]
					],
					'message' => $message,
				], 500);
			}
			// Production mode - ẩn thông tin nhạy cảm
			else {
				wp_send_json([
					'success' => false,
					'data'    => null,
					'errors'  => [
						[
							'type' => 'ORMMappingException',
						]
					],
					'message' => 'Lỗi cấu hình ORM. Vui lòng liên hệ quản trị viên.',
				], 500);
			}
			exit;
		}

		/**
		 * Với request thông thường.
		 */

		// Debug mode
		if (Funcs::isDebug()) {
			// Sử dụng view.
			try {
				// Plugin không có view này → rơi xuống wp_die() bên dưới.
				if (!Funcs::instance()->_viewInstance()->exists('errors.orm-mapping')) {
					throw new \RuntimeException('View errors.orm-mapping not found.');
				}

				echo Funcs::view('errors.orm-mapping', [
					'message'   => $message,
					'exception' => get_class($this->originalException ?: $this),
					'file'      => $this->getFile(),
					'line'      => $this->getLine(),
					'trace'     => $this->getTraceAsString(),
				]);
				exit;
			}
			catch (\Throwable $viewException) {
			}

			// Sử dụng wp_die.
			wp_die(
				'<h1>ERROR: 500 - Lỗi cấu hình ORM Mapping</h1>' .
				'<p><strong>Message:</strong> ' . esc_html($message) . '</p>' .
				'<p><strong>File:</strong> ' . esc_html($this->getFile()) . '</p>' .
				'<p><strong>Line:</strong> ' . esc_html($this->getLine()) . '</p>',
				'ERROR: 500 - Lỗi cấu hình ORM Mapping',
				[
					'response'  => 500,
					'back_link' => true,
				]
			);
		}

		// Production mode
		else {
			// Sử dụng view.
			try {
				echo Funcs::view('errors.default', [
					'message' => 'Đã xảy ra lỗi hệ thống. Vui lòng thử lại sau hoặc liên hệ quản trị viên.',
					'code'    => 500,
					'status'  => 'Lỗi hệ thống',
				]);
				exit;
			}
			catch (\Throwable $viewException) {
			}

			// Sử dụng wp_die.
			wp_die(
				'<h1>ERROR: 500 - Lỗi hệ thống</h1>' .
				'<p>Đã xảy ra lỗi hệ thống. Vui lòng thử lại sau hoặc liên hệ quản trị viên.</p>',
				'ERROR: 500 - Lỗi hệ thống',
				[
					'response'  => 500,
					'back_link' => true,
				]
			);
		}
	}

	/**
	 * Report exception to log
	 *
	 * Luôn ghi log: khi tắt debug, trang lỗi 500 không nêu nguyên nhân.
	 */
	public function report() {
		error_log(sprintf(
			'[ORMMappingException] %s in %s:%s',
			$this->getMessage(),
			$this->getFile(),
			$this->getLine()
		));
	}

}