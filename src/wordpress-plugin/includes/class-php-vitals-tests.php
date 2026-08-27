<?php

if (!defined('ABSPATH')) {
	exit;
}

class PHPVitals_Tests
{
	/** @var array|null In-memory cache for the current request */
	private static $request_cache = null;

	/** Hard cap on remote iteration counts (DoS / runaway API values). */
	private const MAX_ITERATIONS = 50000;

	/**
	 * Fetches a single test by index.
	 *
	 * Order, name, category, and iterations come from phpvitals.com/api/tests.
	 * Callable bodies are always local (matched by test name). Remote function_code
	 * is never executed.
	 *
	 * @param int $index
	 * @return array|null
	 */
	public static function get_test(int $index = 0)
	{
		$tests = self::get_resolved_tests();

		if (empty($tests) || !isset($tests[$index])) {
			return null;
		}

		$test = $tests[$index];
		$test['total_tests'] = count($tests);

		return $test;
	}

	/**
	 * Test names in run order (remote suite matched to local callables).
	 *
	 * @return array<int, string>
	 */
	public static function get_test_names(): array
	{
		$names = [];
		foreach (self::get_resolved_tests() as $test) {
			$names[] = (string) $test['name'];
		}

		return $names;
	}

	/**
	 * Clears the in-request suite cache (for unit tests).
	 */
	public static function reset_request_cache(): void
	{
		self::$request_cache = null;
	}

	/**
	 * Builds the runnable suite: remote metadata + local callables by name.
	 *
	 * @return array
	 */
	private static function get_resolved_tests(): array
	{
		if (self::$request_cache !== null) {
			return self::$request_cache;
		}

		$remote = self::get_remote_tests();
		$local = self::get_local_callables();
		$resolved = [];

		foreach ($remote as $remote_test) {
			$name = isset($remote_test['name']) ? (string) $remote_test['name'] : '';
			if ($name === '' || !isset($local[$name])) {
				continue;
			}

			$iterations = isset($remote_test['iterations']) ? (int) $remote_test['iterations'] : 0;
			if ($iterations < 1) {
				continue;
			}

			$iterations = min($iterations, self::MAX_ITERATIONS);

			$resolved[] = [
				'name' => $name,
				'category' => isset($remote_test['category']) ? (string) $remote_test['category'] : '',
				'iterations' => $iterations,
				'function' => $local[$name],
			];
		}

		self::$request_cache = $resolved;

		return $resolved;
	}

	/**
	 * Fetches test metadata from the API (1-hour transient cache).
	 * Stores only safe fields — never executes remote code.
	 *
	 * @return array
	 */
	private static function get_remote_tests(): array
	{
		$cached = get_transient('phpvitals_tests');
		if ($cached !== false && is_array($cached)) {
			return $cached;
		}

		$response = wp_remote_get(
			'https://phpvitals.com/api/tests',
			['timeout' => 15]
		);

		if (is_wp_error($response)) {
			return [];
		}

		$body = json_decode(wp_remote_retrieve_body($response), true);
		$tests = (isset($body['data']) && is_array($body['data'])) ? $body['data'] : [];

		$safe = [];
		foreach ($tests as $test) {
			if (!is_array($test) || empty($test['name'])) {
				continue;
			}

			$safe[] = [
				'name' => (string) $test['name'],
				'category' => isset($test['category']) ? (string) $test['category'] : '',
				'iterations' => isset($test['iterations']) ? (int) $test['iterations'] : 0,
			];
		}

		if (!empty($safe)) {
			set_transient('phpvitals_tests', $safe, HOUR_IN_SECONDS);
		}

		return $safe;
	}

	/**
	 * Local benchmark implementations keyed by API test name.
	 *
	 * @return array<string, callable>
	 */
	private static function get_local_callables(): array
	{
		$string_test = "    the quick <b>brown</b> fox jumps <i>over</i> the lazy
		dog and eat <span>lorem ipsum</span><br/> Valar morghulis  <br/>\n\r
		hello \n we are out of spoons, Neo! <span class='alert alert-danger'>
		We are out of spoons, Neo!</span>      ";

		$string_complex = str_repeat($string_test, 2);
		$file_payload_size = 8192;
		$file_payload = str_repeat('a', $file_payload_size);
		$regex_pattern = '/[\s,]+/';
		$array_test = range(0, 999);
		$json_data = [
			'menu' => [
				'id' => 'file',
				'value' => 'File',
				'popup' => [
					'menuitem' => [
						['value' => 'New', 'onclick' => 'CreateNewDoc()'],
						['value' => 'Open', 'onclick' => 'OpenDoc()'],
						['value' => 'Close', 'onclick' => 'CloseDoc()'],
					],
				],
			],
		];

		return [
			'PHP: Exception' => static function () {
				try {
					throw new Exception('Test Exception');
				} catch (Exception $e) {
					unset($e);
				}
			},
			'PHP: Type Hints' => static function () {
				$test_func = static function (string $a, int $b): string {
					return $a . $b;
				};
				$test_func('test', 123);
			},
			'PHP: OOP Public Properties' => static function () {
				$obj = new class {
					public $number = 0;
				};
				for ($i = 0; $i < 50; $i++) {
					$obj->number = $i;
				}
			},
			'PHP: OOP Getter/Setter' => static function () {
				$obj = new class {
					private $number = 0;

					public function getNumber()
					{
						return $this->number;
					}

					public function setNumber($n)
					{
						$this->number = $n;
					}
				};
				for ($i = 0; $i < 50; $i++) {
					$obj->setNumber($i);
					$obj->getNumber();
				}
			},
			'PHP: Magic Methods' => static function () {
				$obj = new class {
					private $number = 0;

					public function __get($n)
					{
						return $this->number;
					}

					public function __set($n, $v)
					{
						$this->number = $v;
					}
				};
				for ($i = 0; $i < 50; $i++) {
					$obj->number = $i;
				}
			},
			'PHP: Null Coalesce' => static function () {
				$arr = [0 => 0, 2 => 2, 4 => 4];
				for ($i = 0; $i < 50; $i++) {
					$arr[$i % 5] ?? 0;
				}
			},
			'PHP: Spaceship Operator' => static function () {
				for ($i = 0; $i < 50; $i++) {
					$i % 5 <=> 2;
				}
			},
			'Math: Simple' => static function () {
				$a = 0;
				for ($i = 0; $i < 50; $i++) {
					$a += $i;
					$a *= 2;
					$a -= $i;
					$a /= 2;
				}
			},
			'Math: Complex' => static function () {
				$a = 0;
				for ($i = 0; $i < 50; $i++) {
					$a += sin($i) * cos($i);
					$a *= exp($i / 1000);
					$a = sqrt($a * $a);
				}
			},
			'Math: Increment' => static function () {
				$a = 0;
				for ($i = 0; $i < 50; $i++) {
					++$a;
					++$a;
					++$a;
					++$a;
				}
			},
			'Math: Decrement' => static function () {
				$a = 0;
				for ($i = 0; $i < 50; $i++) {
					--$a;
					--$a;
					--$a;
					--$a;
				}
			},
			'String: Concatenation' => static function () use ($string_test) {
				$str = '';
				for ($i = 0; $i < 50; $i++) {
					$str .= $string_test;
				}
			},
			'String: str_replace' => static function () use ($string_complex) {
				str_replace(
					['quick', 'brown', 'fox', 'lazy'],
					['slow', 'black', 'bear', 'active'],
					$string_complex
				);
			},
			'String: Regular Expression' => static function () use ($string_complex, $regex_pattern) {
				preg_match_all($regex_pattern, $string_complex, $matches);
			},
			'String: Strpos' => static function () use ($string_complex) {
				strpos($string_complex, 'quick');
				strpos($string_complex, 'brown');
				strpos($string_complex, 'fox');
				strpos($string_complex, 'lazy');
			},
			'String: Explode' => static function () use ($string_complex) {
				explode(' ', $string_complex);
			},
			'Array: Loop' => static function () use ($array_test) {
				foreach ($array_test as $key => $value) {
					unset($key, $value);
				}
			},
			'Array: Sorting' => static function () use ($array_test) {
				$arr = $array_test;
				sort($arr);
			},
			'Array: Complex Sort' => static function () use ($array_test) {
				$arr = $array_test;
				usort($arr, static function ($a, $b) {
					return strlen((string) $a) - strlen((string) $b);
				});
			},
			'Array: Fill' => static function () {
				array_fill(0, 10000, 'test');
			},
			'Array: Unset' => static function () {
				$arr = range(0, 500);
				for ($i = 0; $i < 500; $i++) {
					unset($arr[$i]);
				}
			},
			'Array: Copy' => static function () use ($array_test) {
				$arr = $array_test;
				$copy = $arr;
				unset($copy);
			},
			'Hash: MD5' => static function () use ($string_complex) {
				md5($string_complex);
			},
			'Hash: SHA256' => static function () use ($string_complex) {
				hash('sha256', $string_complex);
			},
			'Crypto: Password Hash' => static function () {
				$hash = password_hash('test_password', PASSWORD_DEFAULT, ['cost' => 14]);
				password_verify('test_password', $hash);
			},
			// Stream Operations: reused disk-backed temp stream (maxmemory:1), 8KB; no fflush/open storm. WPCS-allowlisted.
			'File: Stream Operations' => static function () use ($file_payload, $file_payload_size) {
				static $stream = null;

				// phpcs:disable WordPress.WP.AlternativeFunctions.file_system_operations_fwrite, WordPress.WP.AlternativeFunctions.file_system_operations_fread -- PHP stream I/O on allowlisted php://temp; not WP filesystem writes.
				if ($stream === null) {
					$stream = fopen('php://temp/maxmemory:1', 'r+');
					if ($stream === false) {
						throw new RuntimeException('Failed to open temp stream');
					}
				}
				ftruncate($stream, 0);
				rewind($stream);
				fwrite($stream, $file_payload);
				rewind($stream);
				fread($stream, $file_payload_size);
				// phpcs:enable WordPress.WP.AlternativeFunctions.file_system_operations_fwrite, WordPress.WP.AlternativeFunctions.file_system_operations_fread
			},
			// Memory Stream: high maxmemory keeps the payload in RAM (stand-in for php://memory, which is not allowlisted).
			'File: Memory Stream' => static function () use ($string_complex) {
				// phpcs:disable WordPress.WP.AlternativeFunctions.file_system_operations_fwrite, WordPress.WP.AlternativeFunctions.file_system_operations_fread, WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- PHP stream I/O on allowlisted php://temp; not WP filesystem writes.
				$temp = fopen('php://temp/maxmemory:10485760', 'r+');
				if ($temp === false) {
					throw new RuntimeException('Failed to open memory stream');
				}
				fwrite($temp, $string_complex);
				rewind($temp);
				fread($temp, strlen($string_complex));
				fclose($temp);
				// phpcs:enable WordPress.WP.AlternativeFunctions.file_system_operations_fwrite, WordPress.WP.AlternativeFunctions.file_system_operations_fread, WordPress.WP.AlternativeFunctions.file_system_operations_fclose
			},
			'Serialize: PHP' => static function () use ($array_test) {
				serialize($array_test);
			},
			'Serialize: JSON' => static function () use ($json_data) {
				json_encode($json_data);
				json_decode(json_encode($json_data), true);
			},
		];
	}
}
