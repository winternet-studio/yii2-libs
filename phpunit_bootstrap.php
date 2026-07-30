<?php
error_reporting(E_ALL);
ini_set('display_errors', true);

require_once(__DIR__ .'/vendor/autoload.php');
require_once(__DIR__ .'/vendor/yiisoft/yii2/Yii.php');
require_once(__DIR__ .'/tests/_support/FakeMailer.php');
require_once(__DIR__ .'/tests/_support/FakeDbConnection.php');

$GLOBALS['phpunit_is_running'] = true;
$_SERVER['REQUEST_METHOD'] = $_SERVER['REQUEST_METHOD'] ?? 'CLI';

/**
 * Manage Yii2 app as a minimal console application for tests
 *
 * Uses fake `mailer`/`db` components (see tests/_support/) that just capture what was sent/inserted.
 */
class YiiTestApp {

	/**
	 * Create a Yii2 test application
	 *
	 * Call from a test's setUp(). $basePath must be a dedicated, writable directory - it's used as-is (not created per test),
	 * so pair with cleanup() in tearDown().
	 */
	public static function create($basePath) {
		FakeMailer::$lastMessage = null;
		FakeDbConnection::$lastSql = null;
		FakeDbConnection::$lastParams = null;

		if (!is_dir($basePath)) {
			mkdir($basePath, 0777, true);
		}

		return new \yii\console\Application([
			'id' => 'test-app',
			'basePath' => $basePath,
			'components' => [
				'mailer' => ['class' => FakeMailer::class],
				'db' => ['class' => FakeDbConnection::class],
			],
		]);
	}

	/**
	 * Tear down the Yii2 application
	 *
	 * Counterpart to create() - call from tearDown(). Restores the error/exception handlers that yii\base\Application registers (avoids PHPUnit's
	 * "risky test" warning) and wipes the runtime/ directory the tested code may have written to.
	 */
	public static function cleanup($basePath) {
		restore_error_handler();
		restore_exception_handler();

		$runtimePath = $basePath .'/runtime';
		if (is_dir($runtimePath)) {
			static::removeDirectory($runtimePath);
		}
	}

	private static function removeDirectory($path) {
		foreach (scandir($path) as $item) {
			if ($item === '.' || $item === '..') {
				continue;
			}
			$itemPath = $path .'/'. $item;
			if (is_dir($itemPath)) {
				static::removeDirectory($itemPath);
			} else {
				unlink($itemPath);
			}
		}
		rmdir($path);
	}

}
