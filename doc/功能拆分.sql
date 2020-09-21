Create table `perinatal`.`t_permissions_list`(
  `id` int NOT NULL AUTO_INCREMENT,
  `model_code` varchar(128) COMMENT '模块code',
  `model_name` varchar(128) COMMENT '模块名',
  `create_by` varchar(128) COMMENT '创建人',
  `is_delete` tinyint(1) DEFAULT 0 COMMENT '是否删除：0否 1是',
  `delete_time` datetime COMMENT '删除时间',
  `operate_remark` varchar(128) COMMENT '操作备注',
  `create_time` datetime DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `update_time` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  primary key (`id`)
) COMMENT '功能权限列表';

CREATE TABLE `perinatal`.`t_permissions_role` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `permissions_id` int(11) DEFAULT NULL COMMENT '权限id',
  `role_id` int(11) DEFAULT NULL COMMENT '角色id',
  `create_by` varchar(128) DEFAULT NULL COMMENT '创建人',
  `is_delete` tinyint(1) DEFAULT '0' COMMENT '是否删除：0否 1是',
  `delete_time` datetime DEFAULT NULL COMMENT '删除时间',
  `operate_remark` varchar(128) DEFAULT NULL COMMENT '操作备注',
  `create_time` datetime DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `update_time` datetime DEFAULT CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`)
) COMMENT='权限-角色表' ;

CREATE TABLE `perinatal`.`t_role_list`(
  `id` INT NOT NULL AUTO_INCREMENT,
  `role_name` VARCHAR(128) COMMENT '角色名称',
  `role_status` TINYINT(1) DEFAULT 0 COMMENT '角色状态',
  `is_delete` TINYINT(1) DEFAULT 0 COMMENT '是否删除：0否 1删除',
  `delete_time` DATETIME COMMENT '删除时间',
  `operate_remark` VARCHAR(128) COMMENT '操作备注',
  `create_time` DATETIME DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `update_time` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`)
) COMMENT '权限角色表' ;