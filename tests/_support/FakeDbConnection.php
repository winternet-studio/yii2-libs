<?php
class FakeDbCommand {
	private $sql;
	private $params;

	public function __construct($sql, $params) {
		$this->sql = $sql;
		$this->params = $params;
	}

	public function execute() {
		FakeDbConnection::$lastSql = $this->sql;
		FakeDbConnection::$lastParams = $this->params;
		return 1;
	}
}

class FakeDbConnection {
	public static $lastSql;
	public static $lastParams;
	public static $lastInsertId = 42;

	public function createCommand($sql, $params = []) {
		return new FakeDbCommand($sql, $params);
	}

	public function getTransaction() {
		return null;
	}

	public function getLastInsertID() {
		return static::$lastInsertId;
	}
}
