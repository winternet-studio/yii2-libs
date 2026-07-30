<?php
class FakeMailerMessage {
	public $from;
	public $to;
	public $subject;
	public $textBody;

	public function setFrom($from) {
		$this->from = $from;
		return $this;
	}

	public function setTo($to) {
		$this->to = $to;
		return $this;
	}

	public function setSubject($subject) {
		$this->subject = $subject;
		return $this;
	}

	public function setTextBody($body) {
		$this->textBody = $body;
		return $this;
	}

	public function send() {
		FakeMailer::$lastMessage = $this;
		return true;
	}
}

class FakeMailer {
	public static $lastMessage;

	public function compose() {
		return new FakeMailerMessage();
	}
}
