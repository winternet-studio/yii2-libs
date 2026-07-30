<?php
use PHPUnit\Framework\TestCase;
use winternet\yii2\UserException;

final class UserExceptionTest extends TestCase {

	private $basePath;

	protected function setUp(): void {
		$this->basePath = sys_get_temp_dir() .'/yii2libs-tests';
		YiiTestApp::create($this->basePath);
	}

	protected function tearDown(): void {
		YiiTestApp::cleanup($this->basePath);
	}

	private function baseOptions($extra = []) {
		return array_merge([
			'terminate' => false,
			'silent' => true,
			'notify' => 'developer',
			'senderEmail' => 'sender@example.com',
			'developerEmail' => 'developer@example.com',
		], $extra);
	}

	public function testSafeMessage() {
		// No safeMessage -> subject unchanged
		new UserException('Something broke', [], $this->baseOptions());
		$this->assertSame('ERROR in test-app (instant-notif)', FakeMailer::$lastMessage->subject);

		// safeMessage string -> appended to subject
		new UserException('Something broke', [], $this->baseOptions(['safeMessage' => 'Order payment failed']));
		$this->assertSame('ERROR in test-app (instant-notif): Order payment failed', FakeMailer::$lastMessage->subject);

		// safeMessage string with multiple lines -> only first line used in subject
		new UserException('Something broke', [], $this->baseOptions(['safeMessage' => "First line\nSecond line"]));
		$this->assertSame('ERROR in test-app (instant-notif): First line', FakeMailer::$lastMessage->subject);

		// safeMessage string longer than 200 chars -> truncated in subject
		$longMessage = str_repeat('x', 250);
		new UserException('Something broke', [], $this->baseOptions(['safeMessage' => $longMessage]));
		$this->assertSame('ERROR in test-app (instant-notif): '. str_repeat('x', 200), FakeMailer::$lastMessage->subject);

		// safeMessage === true -> raw message used in subject
		new UserException('Something broke', [], $this->baseOptions(['safeMessage' => true]));
		$this->assertSame('ERROR in test-app (instant-notif): Something broke', FakeMailer::$lastMessage->subject);

		// safeMessage string, no databaseTable -> prefixed onto body (trailing period trimmed)
		new UserException('The real error message', [], $this->baseOptions(['safeMessage' => 'Nice summary.']));
		$this->assertStringContainsString("Nice summary: The real error message\r\n", FakeMailer::$lastMessage->textBody);

		// safeMessage === true, no databaseTable -> raw message appears exactly once in body
		new UserException('The real error message', [], $this->baseOptions(['safeMessage' => true]));
		$this->assertSame(1, substr_count(FakeMailer::$lastMessage->textBody, 'The real error message'));

		// safeMessage string, with databaseTable -> DB msg field prefixed, body starts with summary
		$msg = 'The real error message';
		new UserException($msg, [], $this->baseOptions(['databaseTable' => 'system_errors_detailed', 'safeMessage' => 'Nice summary']));
		$this->assertSame('Nice summary: '. $msg, FakeDbConnection::$lastParams['msg']);
		$this->assertStringStartsWith("Nice summary\r\nAll details registered in database", FakeMailer::$lastMessage->textBody);

		// safeMessage === true, with databaseTable -> DB msg field is just the raw message, body includes it
		new UserException($msg, [], $this->baseOptions(['databaseTable' => 'system_errors_detailed', 'safeMessage' => true]));
		$this->assertSame($msg, FakeDbConnection::$lastParams['msg']);
		$this->assertStringStartsWith($msg ."\r\nAll details registered in database", FakeMailer::$lastMessage->textBody);

		// no safeMessage, with databaseTable -> body has no message content at all
		new UserException($msg, [], $this->baseOptions(['databaseTable' => 'system_errors_detailed']));
		$this->assertSame($msg, FakeDbConnection::$lastParams['msg']);
		$this->assertStringStartsWith('All details registered in database', FakeMailer::$lastMessage->textBody);
	}

}
