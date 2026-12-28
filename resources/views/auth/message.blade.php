{{-- Thông báo theo mã ?auth=... do ApisController::redirectWithMessage() thêm vào URL. --}}
@php
	$authMessages = [
		'login-missing'         => wpsp_trans('Please enter your username and password.', null, true),
		'login-failed'          => wpsp_trans('Incorrect username or password.', null, true),
		'reset-link-sent'       => wpsp_trans('If an account uses this email address, a password reset link has been sent to your inbox.', null, true),
		'reset-password-failed' => wpsp_trans('This password reset link is invalid or has expired. Please request a new one.', null, true),
		'changed-password'      => wpsp_trans('Your password has been changed. Please log in with your new password.', null, true),
	];
	$authCode = $_GET['auth'] ?? null;
@endphp

@if (is_string($authCode) && isset($authMessages[$authCode]))
    <div class="form" role="status" style="background: #fffed3; margin-bottom: 15px;">{{ $authMessages[$authCode] }}</div>
@endif
