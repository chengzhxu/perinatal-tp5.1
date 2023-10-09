<?php
// +----------------------------------------------------------------------
// | ThinkPHP [ WE CAN DO IT JUST THINK ]
// +----------------------------------------------------------------------
// | Copyright (c) 2006~2018 http://thinkphp.cn All rights reserved.
// +----------------------------------------------------------------------
// | Licensed ( http://www.apache.org/licenses/LICENSE-2.0 )
// +----------------------------------------------------------------------
// | Author: liu21st <liu21st@gmail.com>
// +----------------------------------------------------------------------

// +----------------------------------------------------------------------
// | 应用设置
// +----------------------------------------------------------------------

use think\facade\Env;

return [
    // 应用名称
    'app_name'               => '',
    // 应用地址
    'app_host'               => '',
    // 应用调试模式
    'app_debug'              => Env::get('APP_DEBUG', FALSE),
    // 应用调试模式
    'app_exception'          => Env::get('APP_EXCEPTION', FALSE),
    // 应用Trace
    'app_trace'              => Env::get('APP_TRACE', FALSE),
    // 是否支持多模块
    'app_multi_module'       => TRUE,
    // 入口自动绑定模块
    'auto_bind_module'       => FALSE,
    // 注册的根命名空间
    'root_namespace'         => [],
    // 默认输出类型
    'default_return_type'    => 'html',
    // 默认AJAX 数据返回格式,可选json xml ...
    'default_ajax_return'    => 'json',
    // 默认JSONP格式返回的处理方法
    'default_jsonp_handler'  => 'jsonpReturn',
    // 默认JSONP处理方法
    'var_jsonp_handler'      => 'callback',
    // 默认时区
    'default_timezone'       => 'Asia/Shanghai',
    // 是否开启多语言
    'lang_switch_on'         => FALSE,
    // 默认全局过滤方法 用逗号分隔多个
    'default_filter'         => '',
    // 默认语言
    'default_lang'           => 'zh-cn',
    // 应用类库后缀
    'class_suffix'           => FALSE,
    // 控制器类后缀
    'controller_suffix'      => 'Controller',

    // +----------------------------------------------------------------------
    // | 模块设置
    // +----------------------------------------------------------------------

    // 默认模块名
    'default_module'         => 'index',
    // 禁止访问模块
    'deny_module_list'       => ['common'],
    // 默认控制器名
    'default_controller'     => 'Index',
    // 默认操作名
    'default_action'         => 'index',
    // 默认验证器
    'default_validate'       => '',
    // 默认的空模块名
    'empty_module'           => 'common',
    // 默认的空控制器名
    'empty_controller'       => 'Index',
    // 操作方法前缀
    'use_action_prefix'      => FALSE,
    // 操作方法后缀
    'action_suffix'          => '',
    // 自动搜索控制器
    'controller_auto_search' => FALSE,

    // +----------------------------------------------------------------------
    // | URL设置
    // +----------------------------------------------------------------------

    // PATHINFO变量名 用于兼容模式
    'var_pathinfo'           => 's',
    // 兼容PATH_INFO获取
    'pathinfo_fetch'         => ['ORIG_PATH_INFO', 'REDIRECT_PATH_INFO', 'REDIRECT_URL'],
    // pathinfo分隔符
    'pathinfo_depr'          => '/',
    // HTTPS代理标识
    'https_agent_name'       => '',
    // IP代理获取标识
    'http_agent_ip'          => 'X-REAL-IP',
    // URL伪静态后缀
    'url_html_suffix'        => 'html',
    // URL普通方式参数 用于自动生成
    'url_common_param'       => FALSE,
    // URL参数方式 0 按名称成对解析 1 按顺序解析
    'url_param_type'         => 0,
    // 是否开启路由延迟解析
    'url_lazy_route'         => FALSE,
    // 是否强制使用路由
    'url_route_must'         => FALSE,
    // 合并路由规则
    'route_rule_merge'       => FALSE,
    // 路由是否完全匹配
    'route_complete_match'   => FALSE,
    // 使用注解路由
    'route_annotation'       => FALSE,
    // 域名根，如thinkphp.cn
    'url_domain_root'        => '',
    // 是否自动转换URL中的控制器和操作名
    'url_convert'            => TRUE,
    // 默认的访问控制器层
    'url_controller_layer'   => 'controller',
    // 表单请求类型伪装变量
    'var_method'             => '_method',
    // 表单ajax伪装变量
    'var_ajax'               => '_ajax',
    // 表单pjax伪装变量
    'var_pjax'               => '_pjax',
    // 是否开启请求缓存 true自动缓存 支持设置请求缓存规则
    'request_cache'          => FALSE,
    // 请求缓存有效期
    'request_cache_expire'   => NULL,
    // 全局请求缓存排除规则
    'request_cache_except'   => [],
    // 是否开启路由缓存
    'route_check_cache'      => FALSE,
    // 路由缓存的Key自定义设置（闭包），默认为当前URL和请求类型的md5
    'route_check_cache_key'  => '',
    // 路由缓存类型及参数
    'route_cache_option'     => [],

    // 默认跳转页面对应的模板文件
    'dispatch_success_tmpl'  => Env::get('think_path') . 'tpl/dispatch_jump.tpl',
    'dispatch_error_tmpl'    => Env::get('think_path') . 'tpl/dispatch_jump.tpl',

    // 异常页面的模板文件
    'exception_tmpl'         => Env::get('think_path') . 'tpl/think_exception.tpl',

    // 错误显示信息,非调试模式有效
    'error_message'          => '页面错误！请稍后再试～',
    // 显示错误信息
    'show_error_msg'         => FALSE,
    // 异常处理handle类 留空使用 \think\exception\Handle
    'exception_handle'       => '\\app\\common\\exception\\ExceptionHandle',

    // +----------------------------------------------------------------------
    // | 微信公众号统一授权中心相关信息配置
    // +----------------------------------------------------------------------
    'yly_wxoauth'            => [
        'doctor_wechat_code'   => 'yoy:perinatal', // 默认101TOKEN对应的公众号
        'consumer_wechat_code' => 'yoy:perinatal_consumer', // 默认101TOKEN对应的公众号
    ],

    //阿里云SMS短信配置
    'oss_sms_config'         => [
        'accessKeyId'     => 'LTAIHLw0T2DsH71I',                            //测试
        'accessKeySecret' => 'HckUrRh8J0EnfDmRNayxpjjLJnbqqS',          //测试
        'sign_name'       => '围产营养在线管理工具',                                      //测试
    ],

    // +----------------------------------------------------------------------
    // | Redis 服务器配置信息
    // +----------------------------------------------------------------------
    'yly_redis'              => [
        'hostname' => Env::get('REDIS_HOSTNAME', '120.79.29.193'),
        'port'     => Env::get('REDIS_POST', '6380'),
        'password' => Env::get('REDIS_PASSWORD', 'NnsGPH^t%lV1'),
    ],

    // 视图输出字符串内容替换
    'view_replace_str'       => [
        '__STATIC__' => '../public/static',
    ],

    //七牛云配置
    'qiniuyun_config'        => [
        'accessKey'      => 'yHJ79I7qsSeIECAxccrCqwH2xcByFGilJgWe9pZr',
        'secretKey'      => '8Eas9xtnsgjf67CSnNysxrRqEnRFlaZJW-fBMvSk',
        'qiNiuYunBucket' => 'perinatalpic',
        'filehost'       => 'https://perinatalpic.doctopia.com.cn/'
    ],

    // 跳转链接
    'location'               => [
        'doctor'   => [

        ],
        'consumer' => [
            // 跳转用户测评问卷页面
            'measurement' => 'https://testperinatalpeople.doctopia.com.cn/consumer.html#/measurement'
        ],

        'web_host' => Env::get('CONSUMER_WEB_HOST', 'https://t-perinatal-people.doctopia.com.cn'),
        'api_host' => Env::get('API_HOST', 'https://t-perinatal-api.doctopia.com.cn')
    ],

    'yly_partner' => [
        'encryptKey' => Env::get('PARTNER_ENCRYPTKEY', '1564BB30561FCCDB7A6A193B5FE49BB8'),
        'signKey'    => Env::get('PARTNER_SIGNKEY', '74794556921C9B89A642BFE8DEDF9219'),
    ],

    'middle_config'        => [
        'host'      => env('MIDDLE_HOST', 'https://t-ylygw.doctopia.com.cn'),
        'client_id' => env('MIDDLE_CLIENT_ID', 1001),
        'app_id'    => env('MIDDLE_APP_ID', 'D1C0haMwbmI0mbhl'),
    ],

    //家医小程序
    'family_doctor_config' => [
        'consumer_open_hospital' => env('FM_MINI_PROGRAM_CONSUMER_HOSPITAL', ''),       //妈妈端 - 医院ID
    ],

    //用户付费
    'consumer_combo_mchid' => Env::get('CONSUMER_COMBO_MCHID', ''),
    'middle_pay_order_url' => '/yly-pay/pay/payOrder',

    'doctopia_config'                  => [
        'studioapi_host' => Env::get('STUDIOAPI_HOST', 'https://t-appgw.doctopia.com.cn/studioapi')
    ],

    //医院服务续费提醒次数
    'hospital_renew_remind_count'      => Env::get('HOSPITAL_RENEW_REMIND_COUNT', 3),

    //医院患者人数套餐 - 下限阈值
    'hospital_consumer_combo_min_ttz'  => Env::get('HOSPITAL_CONSUMER_COMBO_MIN_TTZ', 30),

    //医生PC端万能密码
    'doctor_pc_general_password'       => env('DOCTOR_PC_GENERAL_PASSWORD', 'perinatalpwd#101'),

    //医院默认可创建医共体数量
    'hospital_medical_community_count' => env('HOSPITAL_MEDICAL_COMMUNITY_COUNT', 20),

    //小程序 AppId
    "miniProgramAppId"                 => Env::get('MINI_PROGRAM_APPID', 'wx8d45881c365e9526'),

    //血压记录工具
    'blood_pressure_set_low_val'       => env('BLOOD_PRESSURE_SET_LOW_VAL', 40),                  //记录最小值
    'blood_pressure_set_high_val'      => env('BLOOD_PRESSURE_SET_HIGH_VAL', 200),               //记录最大值

    //HIS
    'his_config'                       => [
        'cfEncryptKey' => env('HIS_CF_ENCRYPT_KEY', 'CPmSYhbCbBwVd6En'),
        'cfChannel'    => env('HIS_CF_CHANNEL', 'CFDRKWPG765791'),
    ],

    //医院驾驶仓 hospitalId 加密盐
    'hospital_cage_salt'               => 'AdBpfEQjyxXeS7X7S2',

    //血糖仪
    'cgm_config'             => [
        //硅基配置
        'sisensing' => [
            'appKey' => env('CGM_SISENSING_APPKEY', 'yibkkm4x3md3it7u'),
            'secret' => env('CGM_SISENSING_SECRET', 'NNfhRBnACz3YQzhUV0r6Z0YHumMO2ecv'),
            'sign_secret' => env('CGM_SISENSING_SIGNSECRET', 'IC5C10JIeYIuGF7b'),
            'host' => env('CGM_SISENSING_HOST', 'https://api-open.sisensing.com')
        ]
    ],

    'hospital_group_visit_total_count' => 30,               //随访群发医院初始次数
    'hospital_group_visit_day_num'     => 300,              //随访群发医院每天可发送用户数

    //中台上传配置
    'uploadConf' => [
        'host'         => env('MIDDLE_HOST', 'https://t-ylygw.doctopia.com.cn'),
        'uploadBucket' => env('UPLOAD_BUCKET', 'ylyoss-dev-app'),
        'uploadType'   => "1",
        'uploadToken'  => env('UPLOAD_TOKEN', 'Basic c2FiZXI6c2FiZXJfc2VjcmV0'),
    ],
];
