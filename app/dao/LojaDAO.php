<?php

class LojaDAO
{
	private PDO $conn;

    public function __construct() {
        $this->conn = Database::getInstance()->getConnection();
    }
}