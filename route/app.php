<?php
/**
 * 路由配置
 * 简单的页面路由映射
 */

return [
    // 前台路由
    '/' => 'index.php',
    
    // 后台路由
    'admin' => 'admin.php',
    'admin/dashboard' => 'admin.php?p=dashboard',
    'admin/category' => 'admin.php?p=category',
    'admin/reservation' => 'admin.php?p=reservation',
    'admin/time' => 'admin.php?p=time',
    'admin/seat' => 'admin.php?p=seat',
    'admin/order' => 'admin.php?p=order',
    'admin/user' => 'admin.php?p=user',
    'admin/setting' => 'admin.php?p=setting',
    
    // 其他
    'login' => 'login.php',
    'install' => 'install.php',
];