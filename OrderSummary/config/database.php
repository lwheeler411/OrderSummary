<?php
// /config/database.php

class Database {
    private static $connections = [];
    
    public static function getConnection($name = 'primary') {
        if (!isset(self::$connections[$name])) {
            $configs = [
                'primary' => [
                    'serverName' => 'm1.williams-pyro.com',
                    'options' => [
                        'database' => 'M1_L1',
                        'uid' => 'larry',
                        'pwd' => '!Nfr4r3d',
                        'TrustServerCertificate' => 'yes'
                    ]
                ],
                'secondary' => [
                    'serverName' => '192.168.168.126',
                    'options' => [
                        'database' => 'M1_L1',
                        'uid' => 'larry',
                        'pwd' => '!Nfr4r3d',
                        'TrustServerCertificate' => 'yes'
                    ]
                ]
            ];
            
            if (!isset($configs[$name])) {
                throw new Exception("Database configuration '$name' not found");
            }
            
            $config = $configs[$name];
            $conn = sqlsrv_connect($config['serverName'], $config['options']);
            
            if ($conn === false) {
                throw new Exception('Database connection failed for ' . $name . ': ' . print_r(sqlsrv_errors(), true));
            }
            
            self::$connections[$name] = $conn;
        }
        
        return self::$connections[$name];
    }
    
    public static function closeAll() {
        foreach (self::$connections as $conn) {
            if ($conn) {
                sqlsrv_close($conn);
            }
        }
        self::$connections = [];
    }
}