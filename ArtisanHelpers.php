<?php

/**
 * Thư mục gốc của website (nơi có wp-content), tính từ thư mục plugin.
 *
 * Thư mục plugin là symlink/junction (monorepo, Composer path, công cụ deploy...) thì __DIR__ là đường dẫn thật, nằm ngoài website.
 * Khi đó tìm theo đường dẫn đã dùng để gọi artisan.
 */
function getWPSitePath(): string {
	static $path = null;

	if ($path !== null) {
		return $path;
	}

	$script = $_SERVER['argv'][0] ?? '';

	$pluginPaths = [
		__DIR__,
		getcwd() ?: '',              // cmd, PowerShell.
		getenv('PWD') ?: '',         // bash, zsh: getcwd() trả về đường dẫn thật.
		str_contains(strtr($script, '\\', '/'), '/') ? dirname($script) : '', // php /site/wp-content/plugins/ten-plugin/artisan (cron, Supervisor).
	];

	foreach ($pluginPaths as $pluginPath) {
		// Chỉ nhận đường dẫn trỏ đúng tới plugin này. Dùng dirname() vì "/.." đi theo đường dẫn thật của symlink.
		if ($pluginPath === '' || realpath($pluginPath) !== realpath(__DIR__)) {
			continue;
		}

		$sitePath = dirname($pluginPath, 3);

		if (file_exists($sitePath . '/wp-config.php') || file_exists($sitePath . '/wp-load.php')) {
			return $path = $sitePath;
		}
	}

	return $path = dirname(__DIR__, 3);
}

function getWPConfig($file = null): array {
	if (!$file) {
		$file = getWPSitePath() . '/wp-config.php';
	}

	if (!file_exists($file)) {
		return [];
	}

	$result  = [];
	$dynamic = false;

	$tokens = token_get_all(file_get_contents($file));
	$count  = count($tokens);

	for ($i = 0; $i < $count; $i++) {

		/* ===============================
		 * Parse define('KEY', 'VALUE')
		 * =============================== */
		if (
			is_array($tokens[$i]) &&
			$tokens[$i][0] === T_STRING &&
			strtolower($tokens[$i][1]) === 'define'
		) {
			$j = $i + 1;

			while ($j < $count && is_array($tokens[$j]) &&
				in_array($tokens[$j][0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT])) {
				$j++;
			}

			if ($j >= $count || $tokens[$j] !== '(') {
				continue;
			}

			$j++;
			while ($j < $count && is_array($tokens[$j]) && $tokens[$j][0] === T_WHITESPACE) {
				$j++;
			}

			if (!is_array($tokens[$j]) || $tokens[$j][0] !== T_CONSTANT_ENCAPSED_STRING) {
				continue;
			}
			$key = trim($tokens[$j][1], "\"'");

			while ($j < $count && $tokens[$j] !== ',') {
				$j++;
			}
			if ($j >= $count) continue;

			$j++;
			while ($j < $count && is_array($tokens[$j]) && $tokens[$j][0] === T_WHITESPACE) {
				$j++;
			}

			$value = getWPConfigString($tokens, $j);

			if ($value === null || isset($result[$key])) {
				$dynamic = $dynamic || str_starts_with($key, 'DB_');
				continue;
			}

			$result[$key] = $value;
		}

		/* ===============================
		 * Parse $table_prefix = 'wp_';
		 * =============================== */
		if (
			is_array($tokens[$i]) &&
			$tokens[$i][0] === T_VARIABLE &&
			$tokens[$i][1] === '$table_prefix'
		) {
			$j = $i + 1;

			while ($j < $count && is_array($tokens[$j]) && $tokens[$j][0] === T_WHITESPACE) {
				$j++;
			}

			if ($j >= $count || $tokens[$j] !== '=') {
				continue;
			}

			$j++;
			while ($j < $count && is_array($tokens[$j]) && $tokens[$j][0] === T_WHITESPACE) {
				$j++;
			}

			$value = getWPConfigString($tokens, $j);

			if ($value === null || isset($result['table_prefix'])) {
				$dynamic = true;
				continue;
			}

			$result['table_prefix'] = $value;
		}
	}

	// Giá trị không được ghi thẳng trong tệp, hoặc được khai báo nhiều lần (if/else): phải chạy tệp mới biết.
	if ($dynamic || !isset($result['DB_NAME'], $result['DB_USER'], $result['DB_PASSWORD'], $result['DB_HOST'], $result['table_prefix'])) {
		$result = runWPConfig($file) + $result;
	}

	return $result;
}

/**
 * Giá trị của chuỗi ở vị trí $index, hoặc null nếu phải chạy PHP mới biết: biến, hàm, chuỗi nối, ký tự đặc biệt trong "...".
 */
function getWPConfigString(array $tokens, int $index): ?string {
	$token = $tokens[$index] ?? null;
	if (!is_array($token) || $token[0] !== T_CONSTANT_ENCAPSED_STRING) {
		return null;
	}

	do {
		$next = $tokens[++$index] ?? null;
	}
	while (is_array($next) && in_array($next[0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true));

	if (!in_array($next, [')', ',', ';'], true)) {
		return null;
	}

	$value = substr($token[1], 1, -1);

	return match (true) {
		$token[1][0] === "'"                                => preg_replace("/\\\\(['\\\\])/", '$1', $value),
		$token[1][0] === '"' && !str_contains($value, '\\') => $value,
		default                                             => null,
	};
}

/**
 * Đọc wp-config.php bằng cách chạy nó trong một tiến trình PHP riêng, bỏ câu lệnh nạp WordPress (wp-settings.php).
 *
 * Dùng khi wp-config.php không ghi thẳng giá trị, vd: getenv_docker() của bản Docker chính thức, env() của Bedrock.\
 * Chạy ở tiến trình riêng để các hằng số không bị khai báo trước khi WordPress được nạp thật.
 */
function runWPConfig(string $file): array {
	if (!function_exists('proc_open') || !$file = realpath($file)) {
		return [];
	}

	$code   = '';
	$skip   = false;
	$last   = null;
	$tokens = PhpToken::tokenize(file_get_contents($file));
	foreach ($tokens as $i => $token) {
		if (!$skip && $token->is([T_REQUIRE, T_REQUIRE_ONCE, T_INCLUDE, T_INCLUDE_ONCE])) {
			for ($j = $i, $statement = ''; isset($tokens[$j]) && $tokens[$j]->text !== ';'; $j++) {
				$statement .= $tokens[$j]->text;
			}
			$skip = str_contains($statement, 'wp-settings.php');
		}

		if ($skip) {
			$skip = $token->text !== ';';
			continue;
		}

		// Mã không chạy từ tệp gốc nên __FILE__, __DIR__ phải được thay bằng đường dẫn thật.
		$code .= match (true) {
			$token->is(T_FILE) => var_export($file, true),
			$token->is(T_DIR)  => var_export(dirname($file), true),
			default            => $token->text,
		};
		$last = $token;
	}

	// wp-config.php có thể tự in nội dung khác, nên kết quả được đặt sau một dấu riêng.
	$code .= ($last?->is([T_CLOSE_TAG, T_INLINE_HTML]) ? '<?php ' : "\n") . <<<'PHP'
		$result = [];
		foreach (['DB_NAME', 'DB_USER', 'DB_PASSWORD', 'DB_HOST', 'DB_PORT', 'DB_SOCKET', 'DB_CHARSET', 'DB_COLLATE', 'ABSPATH'] as $name) {
			if (defined($name)) $result[$name] = constant($name);
		}
		if (isset($table_prefix)) $result['table_prefix'] = $table_prefix;
		echo '@@WP_CONFIG@@', base64_encode(serialize($result)), '@@';
		PHP;

	$process = proc_open(
		[PHP_BINARY, '-d', 'display_errors=0', '-d', 'log_errors=0'],
		[['pipe', 'r'], ['pipe', 'w'], ['null']],
		$pipes,
		dirname($file)
	);
	if (!is_resource($process)) {
		return [];
	}

	fwrite($pipes[0], $code);
	fclose($pipes[0]);
	$output = stream_get_contents($pipes[1]);
	fclose($pipes[1]);
	proc_close($process);

	if (!preg_match('/@@WP_CONFIG@@([\w+\/=]*)@@/', $output, $matches)) {
		return [];
	}

	return unserialize(base64_decode($matches[1]), ['allowed_classes' => false]) ?: [];
}

/**
 * Tệp wp-load.php của website, hoặc null nếu không tìm thấy.
 */
function getWPLoadFile(): ?string {
	$file = getWPSitePath() . '/wp-load.php';

	// WordPress nằm trong thư mục riêng (vd: "web/wp" của Bedrock): lấy theo ABSPATH trong wp-config.php.
	if (!file_exists($file)) {
		$file = rtrim(getWPConfig()['ABSPATH'] ?? '', '/\\') . '/wp-load.php';
	}

	return file_exists($file) ? $file : null;
}

function getEnvironmentVariables(string $file = '.env'): array {
	$result = [];

	if (!file_exists($file)) {
		return $result;
	}

	foreach (file($file, FILE_IGNORE_NEW_LINES) as $line) {
		$line = trim($line);

		if ($line === '' || str_starts_with($line, '#')) {
			continue;
		}

		if (!str_contains($line, '=')) {
			continue;
		}

		[$key, $value] = explode('=', $line, 2);

		$key   = trim($key);
		$value = trim($value);

		// Xóa comment cuối dòng
		// VD: value # comment
		// nhưng giữ lại # nếu nằm trong dấu nháy
		if (
			@preg_match(
				'/^("([^"\\\\]|\\\\.)*"|\'([^\'\\\\]|\\\\.)*\'|[^#]*)/',
				$value,
				$matches
			)
		) {
			$value = trim($matches[0]);
		}

		// Bỏ dấu nháy bao ngoài
		if (
			strlen($value) >= 2 &&
			(
				($value[0] === '"' && $value[-1] === '"') ||
				($value[0] === "'" && $value[-1] === "'")
			)
		) {
			$value = substr($value, 1, -1);
		}

		$result[$key] = $value;
	}

	return $result;
}

/**
 * Kiểm tra kết nối MySQL/MariaDB
 *
 * @param array $wpConfig
 *
 * @return bool
 */
function ensureDBConnect(array $wpConfig = [], array $environment = []): bool {
	// Thư mục tạm dùng chung cho cả máy: mỗi website một file, không lấy nhầm kết quả của nhau.
	$cacheFile = sys_get_temp_dir() . '/wpsp_db_connect_' . md5(__DIR__) . '.cache';
	$ttl       = 3600;

	// Nếu cache còn hạn thì dùng lại.
	if (file_exists($cacheFile)) {
		$cache = json_decode((string)@file_get_contents($cacheFile), true);

		if (
			is_array($cache) &&
			isset($cache['time'], $cache['result']) &&
			(time() - $cache['time']) < $ttl
		) {
			return (bool)$cache['result'];
		}
	}

	if (empty($wpConfig)) {
		$wpConfig = getWPConfig();
	}

	if (empty($environment)) {
		$environmentVariables = getEnvironmentVariables();
	}

	try {
		$connection = $wpConfig['DB_CONNECTION'] ?? $environmentVariables['WPSP_DB_CONNECTION'] ?? 'wp_wpsp';
		$host       = $wpConfig['DB_HOST'] ?? $environmentVariables['WPSP_DB_HOST'] ?? 'localhost';
		$port       = $wpConfig['DB_PORT'] ?? $environmentVariables['WPSP_DB_PORT'] ?? '3306';
		$socket     = $wpConfig['DB_SOCKET'] ?? $environmentVariables['WPSP_DB_SOCKET'] ?? '';
		$database   = $wpConfig['DB_NAME'] ?? $environmentVariables['WPSP_DB_DATABASE'] ?? 'local';
		$user       = $wpConfig['DB_USER'] ?? $environmentVariables['WPSP_DB_USERNAME'] ?? 'root';
		$password   = $wpConfig['DB_PASSWORD'] ?? $environmentVariables['WPSP_DB_PASSWORD'] ?? '';
		$charset    = $wpConfig['DB_CHARSET'] ?? $environmentVariables['WPSP_DB_CHARSET'] ?? 'utf8mb4';

		if ($socket) {
			$host = explode(':', $host)[0];
			$dsn  = sprintf(
				'mysql:host=%s;port=%s;unix_socket=%s;dbname=%s;charset=%s',
				$host,
				$port,
				$socket,
				$database,
				$charset
			);
		}
		else {
			$dsn = sprintf(
				'mysql:host=%s;port=%s;dbname=%s;charset=%s',
				$host,
				$port,
				$database,
				$charset
			);
		}

		$pdo = new PDO(
			$dsn,
			$user,
			$password,
			[
				PDO::ATTR_TIMEOUT            => 3,
				PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
				PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
			]
		);

		$table = $wpConfig['table_prefix'] . 'options';

		$stmt = $pdo->prepare('SHOW TABLES LIKE ?');
		$stmt->execute([$table]);

		$result = (bool)$stmt->fetch();

		// Lưu cache 60 phút. Không ghi được (vd: file của user khác) thì lần sau kiểm tra lại.
		if ($result) {
			@file_put_contents($cacheFile, json_encode([
				'time'   => time(),
				'result' => $result,
			]));
		}
		elseif (file_exists($cacheFile)) {
			@unlink($cacheFile);
		}

	}
	catch (Throwable $e) {
		$result = false;
	}

	return $result;
}