<?php
/**
 * 预约管理系统 - 配置文件
 */

return [
    // 数据库配置（与原项目一致）
    'db' => [
        'type'     => 'mysql',
        'host'     => '127.0.0.1',
        'port'     => 3306,
        'database' => 'yyxt1',
        'username' => 'root',
        'password' => 'fm7220050129',
        'charset'  => 'utf8mb4',
    ],

    // 系统配置
    'app' => [
        'name'    => '预约管理系统',
        'version' => '1.0.0',
        'debug'   => true,
    ],

    // 默认管理员账号（与原项目一致）
    'admin' => [
        'username' => 'admin',
        'password' => '12345678',
    ],
];