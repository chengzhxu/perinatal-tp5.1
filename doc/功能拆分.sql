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