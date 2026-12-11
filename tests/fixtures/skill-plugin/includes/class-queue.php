<?php

class Skill_Fixture_Queue {
	private const PRIORITY_LOW  = 'low';
	private const PRIORITY_HIGH = 'high';

	private $priority = self::PRIORITY_LOW;

	public function bump() {
		$this->priority = self::PRIORITY_HIGH;
	}

	public function is_urgent() {
		return self::PRIORITY_HIGH === $this->priority;
	}
}
