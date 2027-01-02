<?php

// Quyền mở các công cụ quản trị trong "package_routes". Dữ liệu của chúng dùng chung cho cả mạng trên multisite,
// nên quản trị viên của một site con không được xem (giống App\Http\Middleware\SharedDataCapability).
$adminCapability = function_exists('is_multisite') && is_multisite() ? 'manage_network_options' : 'manage_options';

return [

    /*
    |--------------------------------------------------------------------------
    | Application Name
    |--------------------------------------------------------------------------
    |
    | This value is the name of your application, which will be used when the
    | framework needs to place the application's name in a notification or
    | other UI elements where an application name needs to be displayed.
    |
    */

	'name' => env('WPSP_APP_NAME', 'WPSP Framework - WordPress Starter Plugin'),

	/*
	|--------------------------------------------------------------------------
	| Application Short Name
	|--------------------------------------------------------------------------
	*/

	'short_name' => env('WPSP_APP_SHORT_NAME', 'wpsp'),

    /*
    |--------------------------------------------------------------------------
    | Application Environment
    |--------------------------------------------------------------------------
    |
    | This value determines the "environment" your application is currently
    | running in. This may determine how you prefer to configure various
    | services the application utilizes. Set this in your ".env" file.
    |
    */

	'env' => env('WPSP_APP_ENV', 'production'),

    /*
    |--------------------------------------------------------------------------
    | Application Debug Mode
    |--------------------------------------------------------------------------
    |
    | When your application is in debug mode, detailed error messages with
    | stack traces will be shown on every error that occurs within your
    | application. If disabled, a simple generic error page is shown.
    |
    */

    'debug' => (bool)env('WPSP_APP_DEBUG', false),

    'debug_handler' => env('WPSP_APP_DEBUG_HANDLER', ''),

    'debug_monitor' => (bool)env('WPSP_APP_DEBUG_MONITOR', false),

    'debug_type' => env('WPSP_APP_DEBUG_TYPE', 'simple'),

    'debug_live_reload' => (bool)env('WPSP_APP_DEBUG_LIVE_RELOAD', false),

    /*
    |--------------------------------------------------------------------------
    | Application URL
    |--------------------------------------------------------------------------
    |
    | This URL is used by the console to properly generate URLs when using
    | the Artisan command line tool. You should set this to the root of
    | the application so that it's available within Artisan commands.
    |
    */

	// Để trống WPSP_APP_URL thì lấy địa chỉ của site WordPress đang cài plugin.
	'url' => env('WPSP_APP_URL') ?: (function_exists('home_url') ? home_url() : 'https://localhost'),

	/*
	|--------------------------------------------------------------------------
	| Application Assets URL
	|--------------------------------------------------------------------------
	*/

	// Để trống WPSP_ASSET_URL thì asset(), mix(), @vite... tự lấy đúng địa chỉ thư mục public/ của plugin,
	// kể cả khi WordPress nằm trong thư mục con hoặc đổi thư mục wp-content.
	'asset_url' => defined('WPSP_ORIGINAL_START')
		? env('WPSP_ASSET_ORIGINAL_URL')
		: (env('WPSP_ASSET_URL') ?: (function_exists('plugin_dir_url') ? \WPSP\Funcs::instance()->_getPublicUrl() : null)),

    /*
    |--------------------------------------------------------------------------
    | Application Timezone
    |--------------------------------------------------------------------------
    |
    | The timezone used to display dates and to run the schedule. Leave
    | WPSP_APP_TIMEZONE empty to use the timezone chosen in WordPress settings
    | (UTC when WordPress is not loaded). PHP itself and the database always
    | stay in UTC, because WordPress and the other plugins need it.
    | To display a date in this timezone:
    | $model->created_at->timezone(config('app.timezone'))
    |
    */

    'timezone' => env('WPSP_APP_TIMEZONE') ?: 'UTC',

	// WPSP_APP_TIMEZONE để trống: dùng múi giờ trong Cài đặt → Tổng quan của WordPress.
	'timezone_from_wordpress' => !env('WPSP_APP_TIMEZONE'),

    /*
    |--------------------------------------------------------------------------
    | Application Locale Configuration
    |--------------------------------------------------------------------------
    |
    | The application locale determines the default locale that will be used
    | by WPSP's translation / localization methods. This option can be
    | set to any locale for which you plan to have translation strings.
    |
    */

	'locale' => \WPSP\Funcs::locale() ?? env('WPSP_APP_LOCALE', 'en'),

	// true: theo ngôn ngữ WordPress đang dùng, gồm ngôn ngữ riêng trong hồ sơ người dùng và switch_to_locale().
	// false: luôn dùng giá trị "locale" ở trên. Khi đó hãy ghi thẳng ngôn ngữ, vd: 'locale' => 'vi'.
	'locale_from_wordpress' => true,

	'fallback_locale' => env('WPSP_APP_FALLBACK_LOCALE', 'en'),

	'faker_locale' => env('WPSP_APP_FAKER_LOCALE', 'en_US'),

    /*
    |--------------------------------------------------------------------------
    | Encryption Key
    |--------------------------------------------------------------------------
    |
    | This key is utilized by WPSP's encryption services and should be set
    | to a random, 32 character string to ensure that all encrypted values
    | are secure. You should do this prior to deploying the application.
    |
    | Khoá trong .env đi kèm tệp zip phát hành, nên ai có tệp zip cũng biết. Vì vậy mỗi website tự tạo khoá riêng và
    | giữ trong CSDL (option "wpsp_app_key"); muốn tự đặt thì khai báo hằng WPSP_APP_KEY trong wp-config.php.
    | Khoá trong .env chỉ dùng khi chạy không có WordPress (public/index.php, PHPUnit).
    |
    | WPSP_APP_KEY_PER_SITE=false: luôn dùng khoá trong .env. Chỉ nên tắt khi plugin chạy trên một website của riêng bạn,
    | hoặc khi plugin đã phát hành đang có dữ liệu mã hoá bằng khoá cũ.
    |
    */

	'cipher' => 'AES-256-CBC',

	'key' => env('WPSP_APP_KEY_PER_SITE', true)
		? \WPSP\Funcs::instance()->_siteAppKey(env('WPSP_APP_KEY'))
		: env('WPSP_APP_KEY'),

	'previous_keys' => [
		...array_filter(
			explode(',', (string) env('WPSP_APP_PREVIOUS_KEYS', ''))
		),
		// Khoá cũ của từng mạng, khi website có nhiều mạng (multi-network).
		...(env('WPSP_APP_KEY_PER_SITE', true) ? \WPSP\Funcs::instance()->_siteAppPreviousKeys() : []),
	],

	/*
	|--------------------------------------------------------------------------
	| License server
	|--------------------------------------------------------------------------
	|
	| Địa chỉ API kiểm tra license key (xem app/WordPress/License/License.php).
	| Để trống: không gửi license key đi đâu cả.
	|
	*/

	'license_check_url' => '',

    /*
    |--------------------------------------------------------------------------
    | Maintenance Mode Driver
    |--------------------------------------------------------------------------
    |
    | These configuration options determine the driver used to determine and
    | manage WPSP's "maintenance mode" status. The "cache" driver will
    | allow maintenance mode to be controlled across multiple machines.
    |
    | Supported drivers: "file", "cache"
    |
    */

	'maintenance' => [
		'driver' => env('WPSP_APP_MAINTENANCE_DRIVER', 'file'),
		'store' => env('WPSP_APP_MAINTENANCE_STORE', 'database'),
	],

    /*
    |--------------------------------------------------------------------------
    | Package Routes
    |--------------------------------------------------------------------------
    |
    | Package Laravel (Livewire, Telescope, MCP...) tự đăng ký địa chỉ trong Router
    | của Laravel, WordPress không biết nên trả 404. Địa chỉ nào khớp danh sách này
    | thì được chuyển cho Laravel xử lý, địa chỉ khác vẫn là của WordPress.
    |
    | Mỗi dòng là một trong hai dạng:
    |   'livewire*'                       Ai cũng truy cập được, package tự kiểm tra quyền.
    |   'telescope*' => 'manage_options'  Chỉ user WordPress có quyền này. Chưa đăng nhập
    |                                     thì được đưa tới trang đăng nhập của WordPress.
    |
    | Các dòng đang bật chỉ có tác dụng khi package đã được cài. Package không có ở đây:
    | chạy "php artisan route:list --only-vendor" để xem địa chỉ của nó rồi thêm vào.
    | Đổi địa chỉ trong config của package (vd: telescope.path) thì sửa cả dòng ở đây.
    |
    | Vài plugin WPSP cùng dùng một package thì plugin nạp trước nhận hết request:
    | hãy đặt cho mỗi plugin một địa chỉ riêng trong config của package.
    |
    */

	'package_routes' => [

		// --- Giao diện ---
		'livewire*',                                    // Livewire 3 (livewire/...) và 4 (livewire-<mã>/...)
		'flux/*',                                       // Flux UI
		'rappasoft/*',                                  // Livewire Tables: tệp CSS, JS
		'filament/*',                                   // Filament: tải tệp export, import
		'filemanager*'           => 'upload_files',     // UniSharp Laravel Filemanager

		// --- API ---
		'graphql',                                      // Lighthouse
		'mcp/*',                                        // Laravel MCP
		'.well-known/oauth-*',                          // Laravel MCP dùng OAuth
		'oauth/*',                                      // Passport, Laravel MCP dùng OAuth
		'stripe/*',                                     // Cashier (Stripe): webhook, trang xác nhận thanh toán
		'paddle/*',                                     // Cashier (Paddle): webhook

		// --- Công cụ quản trị: lộ dữ liệu của website nếu mở cho mọi người ---
		'telescope*'             => $adminCapability,   // Telescope
		'horizon*'               => $adminCapability,   // Horizon
		'pulse*'                 => $adminCapability,   // Pulse
		'log-viewer*'            => $adminCapability,   // Opcodes Log Viewer
		'graphiql*'              => $adminCapability,   // GraphiQL
		'nova*'                  => $adminCapability,   // Nova: nova, nova-api, nova-vendor

		// --- Tài liệu API: đổi thành null nếu muốn ai cũng xem được ---
		'docs'                   => $adminCapability,   // Scribe, L5 Swagger
		'docs.*'                 => $adminCapability,   // Scribe: docs.postman, docs.openapi
		'docs/*'                 => $adminCapability,   // Scramble: docs/api; L5 Swagger: docs/asset
		'api/documentation'      => $adminCapability,   // L5 Swagger
		'api/oauth2-callback'    => $adminCapability,   // L5 Swagger

		// --- Công cụ lập trình ---
		'_debugbar/*',                                 // Debugbar: chỉ có khi bật debug, tự kiểm tra IP. Đặt WPSP_DEBUGBAR_ROUTE_DOMAIN="" trong .env.
		'clockwork*'             => $adminCapability,   // Clockwork
		'__clockwork/*'          => $adminCapability,   // Clockwork
		'_ignition/*'            => $adminCapability,   // Ignition
		'_boost/*'               => $adminCapability,   // Boost

		/**
		 * Các địa chỉ dưới đây có sẵn trong mọi plugin WPSP hoặc dễ trùng với WordPress, nên chỉ bật khi cần.
		 */

		// 'broadcasting/*',                            // Kênh private, presence của Laravel Echo. Xem README khi có nhiều plugin.
		// 'sanctum/csrf-cookie',                       // Sanctum cho SPA
		// 'storage/*',                                 // Storage::disk('local')->temporaryUrl(). Nên đặt "url" riêng cho disk, vd: '/wpsp-files'.
		// 'up',                                        // Kiểm tra plugin còn chạy (health check)

		// Panel của Filament: dùng địa chỉ khác "admin" (WordPress chuyển /admin tới wp-admin), vd: ->path('my-panel').
		// 'my-panel*',

		// Fortify, Passkeys: WordPress đã dùng /login. Đặt 'prefix' => 'account' trong config/fortify.php rồi bật dòng dưới.
		// 'account/*', 'passkeys/*', 'user/passkeys*',

		// Route của chính plugin trong routes/original/web.php và api.php, vd: Route::get('my-app/{page}', ...).
		// 'my-app*',

	],

    /*
    |--------------------------------------------------------------------------
    | Package Translations
    |--------------------------------------------------------------------------
    |
    | Laravel packages call __('...', ['name' => 'value']), but inside WordPress
    | that function belongs to WordPress and fails when it receives an array.
    | Enable this for packages such as Filament or Laravel Permission: their
    | __() calls will use Laravel translations. WordPress is not affected.
    |
    */

	'package_translations' => env('WPSP_PACKAGE_TRANSLATIONS', false),

];