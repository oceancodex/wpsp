<?php

declare(strict_types=1);

/**
 * Cấu hình PHP-Scoper: đóng gói plugin kèm bản Laravel riêng, để nhiều plugin dùng các phiên bản Laravel khác nhau
 * vẫn chạy được trên cùng một website. Cách dùng: xem mục "Package your plugin" trong README.
 *
 * Mọi class và hàm trong vendor được thêm tiền tố, vd: Illuminate\Support\Str => WPSPVendor\Illuminate\Support\Str.
 * Danh sách cần thêm tiền tố được lấy từ chính thư mục vendor, nên cài thêm package thì không phải sửa tệp này.
 * Thứ không có trong vendor (WordPress, WooCommerce, plugin khác...) và mã của plugin được giữ nguyên tên.
 */

// Mỗi plugin phải có một tiền tố riêng.
$prefix = 'WPSPVendor';

// Thư mục kết quả. Đổi tên thành tên thư mục của plugin trước khi nén zip.
$output = dirname(__DIR__) . '/wpsp-bundled';

// Class và namespace trong vendor phải giữ nguyên tên.
$keep = [
	'Composer',    // Composer tạo lại các tệp này khi chạy dump-autoload.
	'YahnisElsts', // Thư viện cập nhật plugin, tự nó đã chạy được nhiều phiên bản cùng lúc.
];

/*
 * Kiểm tra trước khi đóng gói.
 */

if (!is_file(__DIR__ . '/vendor/composer/autoload_classmap.php') || is_dir(__DIR__ . '/vendor/phpunit')) {
	throw new RuntimeException('Run "composer install --no-dev --optimize-autoloader" before running PHP-Scoper.');
}

foreach (glob(__DIR__ . '/vendor/*/*', GLOB_ONLYDIR) as $package) {
	if (!str_starts_with(realpath($package), realpath(__DIR__))) {
		$name = basename(dirname($package)) . '/' . basename($package);
		throw new RuntimeException("The package $name is a link to another folder. Set \"symlink\": false for it in composer.json, delete the link vendor/$name, then run \"composer update $name --no-dev\".");
	}
}

/*
 * Tìm các class và hàm có trong vendor.
 */

$isVendor = static fn(string $file): bool => (bool)preg_match('~^' . preg_quote(str_replace('\\', '/', __DIR__), '~') . '/vendor/(?!symfony/polyfill-)~i', str_replace('\\', '/', $file));

$namespaces = $classes = $functions = [];
$sharedFiles = []; // Mã của các tệp giữ nguyên tên hàm: mọi plugin dùng chung, chỉ nạp một lần.

foreach ((static fn() => require __DIR__ . '/vendor/composer/autoload_classmap.php')() as $class => $file) {
	if (!$isVendor($file)) continue;

	$root = strstr($class, '\\', true);
	if ($root === false) {
		$classes[$class] = $class;
	}
	elseif (!in_array($root, $keep, true)) {
		$namespaces[$root] = $root;
	}
}

foreach ((static fn() => require __DIR__ . '/vendor/composer/autoload_files.php')() as $id => $file) {
	if (!$isVendor($file)) {
		if (str_contains(str_replace('\\', '/', $file), '/vendor/symfony/polyfill-')) $sharedFiles[$id] = true;
		continue;
	}

	$namespace = '';
	$class     = null; // Đang ở trong một class: null là không, số là số ngoặc { đang mở.
	$tokens    = array_values(array_filter(PhpToken::tokenize(file_get_contents($file)), static fn($token) => !$token->isIgnorable()));
	foreach ($tokens as $i => $token) {
		if ($class !== null) {
			// Method của class không phải hàm: bỏ qua tới hết class.
			if (in_array($token->text, ['{', '${'], true)) {
				$class++;
			}
			elseif ($token->text === '}' && --$class === 0) {
				$class = null;
			}
		}
		elseif ($token->is(T_NAMESPACE) && $tokens[$i + 1]->is([T_STRING, T_NAME_QUALIFIED])) {
			$namespace = $tokens[$i + 1]->text . '\\';
		}
		elseif ($token->is([T_CLASS, T_TRAIT, T_INTERFACE, T_ENUM]) && !$tokens[$i - 1]->is(T_DOUBLE_COLON)) {
			$class = 0;
		}
		elseif ($token->is(T_FUNCTION)) {
			$name = $tokens[$i + 1]->text === '&' ? $tokens[$i + 2] : $tokens[$i + 1];
			if ($name->is(T_STRING)) {
				$functions[$namespace . $name->text] = $namespace . $name->text;
			}
		}
	}

	if (in_array(strstr($namespace, '\\', true), $keep, true)) $sharedFiles[$id] = true;
}

// __() là của WordPress. Bản dịch của package: xem "package_translations" trong config/app.php.
unset($functions['__']);

$polyfills = [];
foreach (glob(__DIR__ . '/vendor/symfony/polyfill-*', GLOB_ONLYDIR) as $package) {
	foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($package, FilesystemIterator::SKIP_DOTS)) as $file) {
		$polyfills[] = $file->getPathname();
	}
}

$globalFunctions = array_filter($functions, static fn($name) => !str_contains($name, '\\'));
$oneOf           = static fn(array $names): string => implode('|', array_map(static fn($name) => preg_quote($name, '~'), $names)) ?: '(?!)';

/*
 * PHP-Scoper không sửa được bốn chỗ sau, nên phải tự sửa thêm.
 */

/**
 * Hàm toàn cục của Laravel gọi không kèm namespace: app() => \WPSPVendor\app().
 * Nếu để nguyên, PHP sẽ gọi app() của plugin Laravel khác đã được nạp trước.
 */
$prefixFunctions = static function(string $code) use ($prefix, $functions, $globalFunctions): string {
	$tokens    = PhpToken::tokenize($code);
	$namespace = '';
	$skip      = [];
	$result    = '';
	$previous  = null; // Token liền trước, không tính khoảng trắng và chú thích.
	$use       = false; // Đang trong câu "use function ...;".

	foreach ($tokens as $i => $token) {
		$text = $token->text;

		if ($previous?->is(T_NAMESPACE) && $token->is([T_STRING, T_NAME_QUALIFIED])) {
			$namespace = preg_replace('~^' . preg_quote($prefix, '~') . '\\\\?~', '', $text);
		}
		elseif ($previous?->is(T_USE) && $token->is(T_FUNCTION)) {
			$use = true;
		}
		elseif ($use && $token->is([T_STRING, T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED])) {
			// Tên đã được import từ namespace khác, vd: use function Laravel\Prompts\info;
			$skip[substr(strrchr('\\' . $text, '\\'), 1)] = true;
		}
		elseif ($use && $text === ';') {
			$use = false;
		}
		elseif ($token->is(T_STRING) && isset($globalFunctions[$text]) && !isset($skip[$text])
			&& !($namespace !== '' && isset($functions[$namespace . '\\' . $text]))
			&& !$previous?->is([T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR, T_DOUBLE_COLON, T_FUNCTION, T_NEW, T_CONST])
			&& !($previous?->text === '&' && ($before ?? null)?->is(T_FUNCTION))
		) {
			for ($next = $i + 1; isset($tokens[$next]) && $tokens[$next]->isIgnorable(); $next++) ;
			if (($tokens[$next]->text ?? '') === '(') {
				$text = '\\' . $prefix . '\\' . $text;
			}
		}

		if (!$token->isIgnorable()) {
			$before   = $previous;
			$previous = $token;
		}

		$result .= $text;
	}

	return $result;
};

/**
 * Tên class viết không có "\" ở đầu: Laravel\Sanctum\Sanctum::class => \WPSPVendor\Laravel\Sanctum\Sanctum::class.
 *
 * Trong tệp không có namespace (config, view...), PHP-Scoper giữ nguyên các tên này và thêm "namespace WPSPVendor;"
 * vào đầu tệp. Dòng namespace đó sẽ được bỏ đi, nên phải ghi tiền tố thẳng vào tên.
 */
$prefixNames = static function(string $code) use ($prefix, $namespaces): string {
	$aliases  = []; // Tên đã được import, vd: có "use Laravel\Sanctum;" thì Sanctum\Sanctum không cần sửa.
	$name     = '';
	$result   = '';
	$previous = null;
	$import   = false; // Đang trong câu "use ...;" ở đầu tệp.
	$depth    = 0;     // Số ngoặc { đang mở: "use" trong class là dùng trait, không phải import.

	foreach (PhpToken::tokenize($code) as $token) {
		$text = $token->text;

		if ($import) {
			if ($token->is([T_STRING, T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED])) {
				$name = substr(strrchr('\\' . $text, '\\'), 1);
			}
			elseif (in_array($text, [',', ';', '}'], true)) {
				$aliases[strtolower($name)] = true;
				$import = $text !== ';';
			}
		}
		elseif ($token->is(T_USE) && $depth === 0 && $previous?->text !== ')') {
			$import = true;
		}
		elseif (in_array($text, ['{', '${'], true)) {
			$depth++;
		}
		elseif ($text === '}') {
			$depth--;
		}
		elseif ($token->is(T_NAME_QUALIFIED) && !$previous?->is(T_NAMESPACE)) {
			$root = strstr($text, '\\', true);
			if (isset($namespaces[$root]) && !isset($aliases[strtolower($root)])) {
				$text = '\\' . $prefix . '\\' . $text;
			}
		}

		if (!$token->isIgnorable()) {
			$previous = $token;
		}

		$result .= $text;
	}

	return $result;
};

/**
 * Tên class nằm trong một chuỗi được ghép lại, hoặc trong tệp Blade:
 * 'Illuminate\\Support\\Facades\\' . $name => 'WPSPVendor\\Illuminate\\Support\\Facades\\' . $name.
 */
$classInText  = '~(?<![\w\\\\$])(\\\\{0,4})(' . $oneOf($namespaces) . ')(?:(\\\\{1,4})(?=[A-Z])|(\\\\{2,4})(?=[\'"{]|$))~';
$prefixText   = static fn(string $text): string => preg_replace_callback(
	$classInText,
	static fn($match) => $match[1] . $prefix . ($match[3] ?: $match[4]) . $match[2] . ($match[3] ?: $match[4]),
	$text
);
$prefixTexts  = static function(string $code) use ($prefix, $prefixText): string {
	$result = '';
	foreach (PhpToken::tokenize($code) as $token) {
		$result .= $token->is([T_CONSTANT_ENCAPSED_STRING, T_ENCAPSED_AND_WHITESPACE, T_INLINE_HTML]) ? $prefixText($token->text) : $token->text;
	}

	// Dữ liệu serialize ghi kèm độ dài của tên: 'O:47:"Laravel\\... => 'O:58:"WPSPVendor\\Laravel\\...
	// Tên thuộc tính private bắt đầu bằng ký tự \0, thường được viết là: 's:68:"' . "\0" . 'Laravel\\...
	return preg_replace_callback(
		'~\b([sOCE]):(\d+):(\\\\?"(?:\'\s*\.\s*"\\\\0"\s*\.\s*\'|\\\\0)?' . preg_quote($prefix, '~') . '\\\\{1,4})~',
		static fn($match) => $match[1] . ':' . ($match[2] + strlen($prefix) + 1) . ':' . $match[3],
		$result
	);
};

/**
 * Composer đánh dấu các tệp hàm đã nạp (helpers.php...) trong một biến dùng chung cho cả website, theo tên package.
 * Nếu để nguyên, khi một plugin khác đã nạp cùng package thì các hàm có tiền tố của plugin này sẽ không được nạp.
 *
 * Khi chạy không có WordPress (public/index.php trên tên miền riêng) thì chưa có hàm __(): dùng hàm của Laravel.
 */
$loadOwnFiles = static function(string $code, string $path) use ($prefix, $sharedFiles): string {
	$translate = "\\$prefix\\__";
	$shared = '[' . implode(', ', array_map(static fn($id) => "'$id' => true", array_keys($sharedFiles))) . ']';

	$code = preg_replace_callback(
		'~^([ \t]*)(@?require(?:_once)?\b[^;\n]*vendor/autoload\.php[\'"]\s*\)?;)~m',
		static fn($match) => $match[1] . '(static function() {'
			. ' $shared = ' . $shared . ';'
			. ' $loaded = $GLOBALS[\'__composer_autoload_files\'] ?? [];'
			. ' $GLOBALS[\'__composer_autoload_files\'] = array_intersect_key($loaded, $shared);'
			. ' ' . $match[2]
			. ' $GLOBALS[\'__composer_autoload_files\'] = $loaded + array_intersect_key($GLOBALS[\'__composer_autoload_files\'], $shared);'
			. ' if (!function_exists(\'__\') && function_exists(\'' . $translate . '\')) {'
			. ' function __($key = null, $replace = [], $locale = null) { return ' . $translate . '($key, $replace, $locale); } }'
			. ' })();',
		$code, -1, $count
	);

	if ($count === 0 && preg_match('~^[^*/\n]*\brequire(_once)?\b[^;\n]*vendor/autoload\.php~m', $code)) {
		throw new RuntimeException("Write the line that loads vendor/autoload.php in $path as a separate statement: require_once __DIR__ . '/vendor/autoload.php';");
	}

	return $code;
};

return [
	'prefix'     => $prefix,
	'output-dir' => $output,

	'finders' => [
		Isolated\Symfony\Component\Finder\Finder::create()
			->files()
			->in(__DIR__)
			->ignoreVCS(true)
			->ignoreDotFiles(false)
			->exclude(['node_modules', '.git', '.github', '.idea'])
			// Tệp chỉ dùng khi lập trình.
			->notPath('~^(bin|tests|vendor/bin|public/(\.osp|localwp|node))/~')
			->notPath('~^(scoper\.inc\.php|phpunit\.xml|composer\.lock|package(-lock)?\.json|tsconfig\.json|vite\.config\.mjs|webpack\.mix\.js|ide\.json|\.npmrc|\.env\.example|\.gitignore|\.gitattributes|\.phpunit\.result\.cache|\.wpsp-routes\.json)$~')
			// Cache, log và tệp tải lên trên máy lập trình. Giữ .gitkeep để có đủ thư mục, và danh sách migration của
			// package (package-migrations.php): website của khách cần nó để tạo bảng.
			->notPath('~^(storage|bootstrap/cache)/(?!(.*\.gitkeep|package-migrations\.php)$)~')
			->notPath('~^database/.*\.sqlite$~')
			// Tệp mẫu của các lệnh make:*. Laravel vẫn cần hai tệp này khi chạy thật.
			->notPath('~(?<!/facade|/maintenance-mode)\.stub$~'),
	],

	// Polyfill khai báo class và hàm của PHP mới hơn: phải giữ nguyên, các plugin dùng chung được.
	'exclude-files' => $polyfills,

	// Chỉ thêm tiền tố cho thứ có trong vendor.
	'exclude-namespaces' => ['~^(?!(?:' . $oneOf($namespaces) . ')(?:\\\\|$)).+$~', 'Symfony\Polyfill'],
	'exclude-classes'    => ['~^(?!(?:' . $oneOf([...$classes, ...$namespaces]) . ')$)[^\\\\]+$~'], // Kèm tên namespace gốc: use Nette;
	'exclude-functions'  => ['~^(?!(?:' . $oneOf($globalFunctions) . ')$)[^\\\\]+$~'],
	'exclude-constants'  => ['~^[^\\\\]+$~'],

	// Không tạo app(), config()... dùng chung cho cả website: plugin Laravel khác sẽ gọi nhầm sang plugin này.
	'expose-global-constants' => false,
	'expose-global-classes'   => false,
	'expose-global-functions' => false,

	'patchers' => [
		static function(string $file, string $prefix, string $content) use ($isVendor, $prefixFunctions, $prefixNames, $prefixText, $prefixTexts, $loadOwnFiles, $globalFunctions): string {
			$path = str_replace('\\', '/', substr($file, strlen(__DIR__) + 1));

			// Website của khách tự tạo khoá riêng, không gửi kèm khoá của bạn.
			if ($path === '.env') {
				return preg_match('/^\w*APP_KEY_PER_SITE\s*=\s*"?false/mi', $content) ? $content : preg_replace('/^(\w*?_?APP_KEY)=base64:\S*/m', '$1=', $content);
			}

			// Tệp Blade không phải mã PHP hoàn chỉnh: lấy lại tệp gốc và chỉ sửa tên class. Hàm được sửa khi Blade biên dịch, xem bên dưới.
			if (str_ends_with($path, '.blade.php')) {
				return $prefixText(file_get_contents($file));
			}

			// Tệp mẫu của facade tự động: use Facades\MyPlugin\App\Services\Example;
			if (str_ends_with($path, 'Illuminate/Foundation/stubs/facade.stub')) {
				return $prefixText($content);
			}

			if (!str_ends_with($path, '.php') && $path !== 'artisan') {
				return $content;
			}

			$content = $prefixTexts($prefixFunctions($content));

			// Tệp không có namespace của plugin (main.php, config, view, helper...) vẫn ở ngoài mọi namespace như trước.
			if (!$isVendor($file)) {
				if (preg_match('/^namespace ' . preg_quote($prefix, '/') . ';/m', $content)) {
					$content = $prefixNames($content);
				}
				$content = preg_replace('/^namespace ' . preg_quote($prefix, '/') . ';\R*/m', '', $content, 1);
				$content = preg_replace('/^\s*\\\\class_alias\(\'' . preg_quote($prefix, '/') . '\\\\[^;]*;\R?/m', '', $content);
				$content = $loadOwnFiles($content, $path);
			}

			// View Blade sau khi biên dịch không có namespace: import các hàm của Laravel vào đầu tệp.
			if (str_ends_with($path, 'Illuminate/View/Compilers/BladeCompiler.php')) {
				$import  = '<?php use function ' . $prefix . '\{' . implode(', ', $globalFunctions) . '}; ?>';
				$content = str_replace('$contents = $this->compileString(', '$contents = ' . var_export($import, true) . ' . $this->compileString(', $content, $count);
				if ($count !== 1) {
					throw new RuntimeException('BladeCompiler::compile() has changed. Update the patcher in scoper.inc.php.');
				}
			}

			// Facade tự động được lưu trong uploads: không dùng lại tệp do bản chưa đóng gói tạo ra.
			if (str_ends_with($path, 'Illuminate/Foundation/AliasLoader.php')) {
				$content = str_replace("'framework/cache/facade-'", "'framework/cache/facade-$prefix-'", $content);
			}

			// Tệp do lệnh route:cache tạo ra cũng phải gọi app() của plugin này. Tệp mẫu không phải mã PHP hoàn chỉnh nên viết thẳng vào đây.
			if (str_ends_with($path, 'Illuminate/Foundation/Console/RouteCacheCommand.php')) {
				$stub    = "<?php\n\n\\$prefix\\app('router')->setCompiledRoutes(\n    {{routes}}\n);\n";
				$content = preg_replace_callback('~\$this->files->get\(__DIR__\s*\.\s*\'/stubs/routes\.stub\'\)~', static fn() => var_export($stub, true), $content, -1, $count);
				if ($count !== 1) {
					throw new RuntimeException('RouteCacheCommand::buildRouteCacheFile() has changed. Update the patcher in scoper.inc.php.');
				}
			}

			return $content;
		},
	],
];
