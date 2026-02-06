<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;
use CodeIgniter\Database\Config;

class Database extends BaseConfig
{
    public array $default = [
        'DSN'          => '',
        'hostname'     => 'localhost',
        'username'     => 'root',
        'password'     => '',
        'database'     => 'teamhub',
        'DBDriver'     => 'MySQLi',
        'DBPrefix'     => '',
        'pConnect'     => false,
        'DBDebug'      => true,
        'charset'      => 'utf8mb4',
        'DBCollat'     => 'utf8mb4_unicode_ci',
        'swapPre'      => '',
        'encrypt'      => false,
        'compress'     => false,
        'strictOn'     => false,
        'failover'     => [],
        'port'         => 3306,
    ];

    public array $tests = [
        'DSN'         => '',
        'hostname'    => '127.0.0.1',
        'username'    => 'root',
        'password'    => '',
        'database'    => 'teamhub_test',
        'DBDriver'    => 'MySQLi',
        'DBPrefix'    => 'db_',
        'pConnect'    => false,
        'DBDebug'     => true,
        'charset'     => 'utf8mb4',
        'DBCollat'    => 'utf8mb4_unicode_ci',
        'swapPre'     => '',
        'encrypt'     => false,
        'compress'    => false,
        'strictOn'    => false,
        'failover'    => [],
        'port'        => 3306,
        'foreignKeys' => true,
        'busyTimeout' => 1000,
    ];

    public function __construct()
    {
        parent::__construct();

        // Load environment variables
        if (isset($_ENV['database.default.hostname'])) {
            $this->default['hostname'] = $_ENV['database.default.hostname'];
        }
        if (isset($_ENV['database.default.database'])) {
            $this->default['database'] = $_ENV['database.default.database'];
        }
        if (isset($_ENV['database.default.username'])) {
            $this->default['username'] = $_ENV['database.default.username'];
        }
        if (isset($_ENV['database.default.password'])) {
            $this->default['password'] = $_ENV['database.default.password'];
        }
        if (isset($_ENV['database.default.port'])) {
            $this->default['port'] = $_ENV['database.default.port'];
        }
    }
}
