<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Mailer
    |--------------------------------------------------------------------------
    |
    | This option controls the default mailer that is used to send all email
    | messages unless another mailer is explicitly specified when sending
    | the message. All additional mailers can be configured within the
    | "mailers" array. Examples of each type of mailer are provided.
    |
    */

	'default' => env('WPSP_MAIL_MAILER', 'log'),

    /*
    |--------------------------------------------------------------------------
    | Mailer Configurations
    |--------------------------------------------------------------------------
    |
    | Here you may configure all of the mailers used by your application plus
    | their respective settings. Several examples have been configured for
    | you and you are free to add your own as your application requires.
    |
    | WPSP supports a variety of mail "transport" drivers that can be used
    | when delivering an email. You may specify which one you're using for
    | your mailers below. You may also add additional mailers if needed.
    |
    | Supported: "smtp", "sendmail", "mailgun", "ses", "ses-v2",
    |            "postmark", "resend", "log", "array",
    |            "failover", "roundrobin"
    |
    */

	'mailers' => [

		'smtp' => [
			'transport' => 'smtp',
			'scheme' => env('WPSP_MAIL_SCHEME'),
			'url' => env('WPSP_MAIL_URL'),
			'host' => env('WPSP_MAIL_HOST', '127.0.0.1'),
			'port' => env('WPSP_MAIL_PORT', 2525),
			'username' => env('WPSP_MAIL_USERNAME'),
			'password' => env('WPSP_MAIL_PASSWORD'),
			'timeout' => null,
			// Để trống WPSP_APP_URL thì lấy tên miền của site WordPress. Không có WordPress (PHPUnit, public/index.php) thì là localhost.
			'local_domain' => env('WPSP_MAIL_EHLO_DOMAIN') ?: parse_url(
				env('WPSP_APP_URL') ?: (function_exists('home_url') ? home_url() : 'http://localhost'),
				PHP_URL_HOST
			),
		],

		'ses' => [
			'transport' => 'ses',
		],

		'postmark' => [
			'transport' => 'postmark',
			// 'message_stream_id' => env('WPSP_POSTMARK_MESSAGE_STREAM_ID'),
			// 'client' => [
			//     'timeout' => 5,
			// ],
		],

		'resend' => [
			'transport' => 'resend',
		],

		'sendmail' => [
			'transport' => 'sendmail',
			'path' => env('WPSP_MAIL_SENDMAIL_PATH', '/usr/sbin/sendmail -bs -i'),
		],

		'log' => [
			'transport' => 'log',
			'channel' => env('WPSP_MAIL_LOG_CHANNEL'),
		],

		'array' => [
			'transport' => 'array',
		],

		'failover' => [
			'transport' => 'failover',
			'mailers' => [
				'smtp',
				'log',
			],
			'retry_after' => 60,
		],

		'roundrobin' => [
			'transport' => 'roundrobin',
			'mailers' => [
				'ses',
				'postmark',
			],
			'retry_after' => 60,
		],

	],

    /*
    |--------------------------------------------------------------------------
    | Global "From" Address
    |--------------------------------------------------------------------------
    |
    | You may wish for all emails sent by your application to be sent from
    | the same address. Here you may specify a name and address that is
    | used globally for all emails that are sent by your application.
    |
    */

	'from' => [
		'address' => env('WPSP_MAIL_FROM_ADDRESS', 'hello@example.com'),
		'name' => env('WPSP_MAIL_FROM_NAME', 'Example'),
	],

];