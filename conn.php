<?php

class Conn extends PDO
{
    private $hostDB = "127.0.0.1";
    private $nameDB = "clientes";
    private $userDB = "root";
    private $passDB = "";


    public function __construct(){
        $dsn = "mysql:host={$this->hostDB};dbname={$this->nameDB};charset=utf8mb4";
        parent::__construct(
            $dsn,
            $this->userDB,
            $this->passDB,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false
            ]
        );
    }
}


?>