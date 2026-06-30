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

    // 微信小程序配置
    // 获取方式：登录微信公众平台 -> 设置 -> 开发设置
    // AppID(小程序ID) 和 AppSecret(小程序密钥)
    'wechat' => [
        'appid' => 'wxf2c9eaf62913cb6d',
        'secret' => 'b3bf838d373f3ab7355df904dc3d1b7c',
    ],

    // 默认管理员账号
    'admin' => [
        'username' => 'admin',
        'password' => 'admin888',
    ],
];
