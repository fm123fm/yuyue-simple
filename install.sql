-- 小程序用户表
CREATE TABLE IF NOT EXISTS `general_user_list` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `openid` varchar(100) NOT NULL DEFAULT '' COMMENT '微信openid',
  `nick` varchar(50) NOT NULL DEFAULT '' COMMENT '昵称',
  `headimg` varchar(255) NOT NULL DEFAULT '' COMMENT '头像',
  `status` tinyint(1) NOT NULL DEFAULT 1 COMMENT '状态',
  `addtime` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '添加时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_openid` (`openid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='用户表';

-- 预约时间段表
CREATE TABLE IF NOT EXISTS `general_yuyue_time` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `list_id` int(11) NOT NULL DEFAULT 0 COMMENT '项目ID',
  `p_val` varchar(20) NOT NULL DEFAULT '' COMMENT '开始时间',
  `t_val` varchar(20) NOT NULL DEFAULT '' COMMENT '结束时间',
  `number` int(11) NOT NULL DEFAULT 10 COMMENT '可预约数量',
  `status` tinyint(1) NOT NULL DEFAULT 1 COMMENT '状态',
  `paiid` int(11) NOT NULL DEFAULT 0 COMMENT '排序',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='预约时间段表';

-- 预约订单表
CREATE TABLE IF NOT EXISTS `general_yuyue_order` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `list_id` int(11) NOT NULL DEFAULT 0 COMMENT '项目ID',
  `uid` int(11) NOT NULL DEFAULT 0 COMMENT '用户ID',
  `money` decimal(10,2) NOT NULL DEFAULT 0.00 COMMENT '金额',
  `addtime` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '下单时间',
  `status` tinyint(1) NOT NULL DEFAULT 0 COMMENT '状态 0待核销 1已核销 2已取消',
  `pay_order` varchar(50) NOT NULL DEFAULT '' COMMENT '订单号',
  `y_data` varchar(20) NOT NULL DEFAULT '' COMMENT '预约日期',
  `y_time` varchar(50) NOT NULL DEFAULT '' COMMENT '预约时间',
  `y_timeid` int(11) NOT NULL DEFAULT 0 COMMENT '时间段ID',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='预约订单表';

INSERT INTO `general_yuyue_time` (`id`, `list_id`, `p_val`, `t_val`, `number`, `status`, `paiid`) VALUES
(1, 1, '11:00', '12:00', 10, 1, 1),
(2, 1, '12:00', '13:00', 10, 1, 2),
(3, 1, '17:00', '18:00', 10, 1, 3),
(4, 1, '18:00', '19:00', 10, 1, 4),
(5, 2, '14:00', '15:00', 5, 1, 1),
(6, 2, '15:00', '16:00', 5, 1, 2),
(7, 3, '10:00', '11:00', 8, 1, 1),
(8, 3, '11:00', '12:00', 8, 1, 2),
(9, 4, '09:00', '10:00', 6, 1, 1),
(10, 4, '10:00', '11:00', 6, 1, 2);
