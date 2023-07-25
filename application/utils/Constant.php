<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2019/7/9 16:57
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\utils;

class Constant
{
    /** 检验手机号正则 */
    const CHECK_MOBILE = "/^1(?:3\\d|4[4-9]|5[0-35-9]|6[67]|7[013-8]|8\\d|9\\d)\\d{8}$/";

    /** 校验字符中是否存在汉字 */
    const CHECK_CHINESE = '/[\x{4e00}-\x{9fa5}]/u';

    /** 发送验证码url */
    const  OSS_SMS_SEND_URL = 'dysmsapi.aliyuncs.com';

    /** 短信模板id */
    const TEMPLATE_ID = 'SMS_172595324';

    /** 短信消息模板id */
    const MESSAGE_TEMPLATE_ID = 'SMS_215795231';

    /** 生成签名时所需的盐 */
    const SIGN_SALT = 'super101star';

    /** 二十四小时*/
    const TWO_HOURS = 24 * 60 * 60;

    /**一周时间*/
    const WEEK = 7;

    /** 天 */
    const  DAY = '天';

    /** 周 */
    const WEEK_DAY = '周';

    const CUSTOM_WEEK_DAY = '%s周%s天';

    /** 热卡计算*/
    const KCAL_EIGHT = 105;

    /**低限体重比例*/
    const BEFORE_LOWESTWEIGHT = 1 / 26;

    /**高限体重比例*/
    const BEFORE_HIGHESTWEIGHT = 2 / 13;

    /* 中线曲线 */
    const BEFORE_MIDLINEWEIGHT = 5 / 52;

    /** 永久码 字符串场景值 */
    const STR_SCENE = '{"action_name": "QR_LIMIT_STR_SCENE", "action_info": {"scene": {"scene_str": "%s"}}}';

    /** 永久码 数字场景值 */
    const ID_SCENE = '{"action_name": "QR_LIMIT_SCENE", "action_info": {"scene": {"scene_id": "%s"}}}';

    /**末次月经日期+280*/
    const EXPECTED_DATE = 280;

    /** 限制请求次数 */
    const LIMIT_NUM = 10;

    /** 签名有效时间 */
    const VALID_TIME = 5;

    /** redis手机验证码前缀 */
    const REDIS_MOBILE_PREFIX = 'mobile:%s:openid:%s';

    /** 医生二维码场景值前缀 */
    const DOCTOR_QR_CODE = 'doctor_';

    /**肥胖分界口*/
    const MAX_BIM = 28;

    /**体重不足分界口*/
    const LIMIT_BIM = 18.5;

    /**孕早期分接口*/
    const EARLY_PREGNANCY = 14;
    const LATE_PREGNANCY = 28;

    /**体重增加上限*/
    const WEIGHT_UPPER = 2;

    /**体重增加下限*/
    const WEIGHT_LIMIT = 0;

    /**体重增加下限*/
    const WEIGHT_MINIMUM = -1;

    /** 数据字典用户组 */
    const USER_GROUP = 'user_group';

    /** 数据字典疾病标签 */
    const ILLNESS_LABEL = 'illness_label';

    /**用户登陆信息*/
    const USER_INFO = "admin_api:user_id:%s";

    /** 低危组 */
    const LOW_RISK_GROUP = 'low_risk_group';

    /** 其他疾病组 */
    const OTHER_DISEASE_GROUP = 'other_disease_group';

    /** 疾病组 */
    const DISEASE_GROUP = 'disease_group';

    /** 高危组 */
    const HIGH_RISK_GROUP = 'high_risk_group';

    /** 疾病组 */
    const OGTT_EXCEPTION = 'ogtt_exception';

    const REPLACE_NUMBER = '.00';

    /** 干预缓存 */
    const REDIS_INTERVENTION = 'intervention:%s:activity:%s:hotcard:%s';

    /** redis consumer token */
    const REDIS_CONSUMER_TOKEN = 'token:consumer:%s';

    /** redis consumer last delivery id*/
    const REDIS_CONSUMER_LAST_BIRTH_ID = 'delivery:consumer:last:id:%s';

    /** redis doctor token */
    const REDIS_DOCTOR_TOKEN = 'token:doctor:%s';

    const REDIS_CLIENT_LOGIN = 'redis:client:login:%s';

    const REDIS_ADMIN_LOGIN = 'redis:admin:login:%s';

    const REDIS_BLOOD_CONTEXT = 'blood:context';

    const LOGIN_ERROR_COUNT = 5;

    /** 食物交换表 */
    const REDIS_FOOD_EXCHANGE = 'food:%s:%s';

    /** 热卡模板 */
    const REDIS_HOT_CARD_TEMPLATE = 'hotcard:template:%s';

    /** 查询食物交换表模板 */
    const REDIS_FOOD_EXCHANGE_TEMPLATE = 'food:exchange:template';

    /** 查询GI table */
    const REDIS_GI_TABLE_LOW_TEMPLATE = 'food:gi:table:low';

    const REDIS_CONSUMER_INIT_DELIVERY = 'consumer:init:delivery:flag:%s';

    /** 查询中GI table */
    const REDIS_GI_TABLE_MEDIUM_TEMPLATE = 'food:gi:table:medium';

    /** 微信 ticket */
    const WEIXIN_JS_TICKET = 'weixin:js:ticket:%s';

    /** 随访微信模板 */
    const VISIT_TEMPLATE = 'visit_template';

    /** 取消随访微信模板 */
    const CANCEL_VISIT_TEMPLATE = 'cancel_visit_template';

    /** 健康报告微信模板 */
    const HEALTH_TEMPLATE = 'health_template';

    /** 膳食报告微信模板 */
    const DIETARY_TEMPLATE = 'dietary_template';

    /** 用户注册微信模板 */
    const CONSUMER_REGISTER_TEMPLATE = 'consumer_register';

    /** 筛查报告 */
    const SCREENING_REPORT_TEMPLATE = 'screening_report';
    const SCREENING_REPORT_TEMPLATE_MESSAGE = 'screening:report:message:%s';
    const SCREENING_HIGH_REPORT_URL = '/hight-report?utm_source=myreport';

    const CONSUMER_MY_REPORT_URL = '/report-center?utm_source=mypage';

    /** 膳食报告微信模板 */
    const ACCURATE_TEMPLATE = 'accurate_template';

    /** 体重报告微信模板 */
    const WEIGHT_REPORT_TEMPLATE = 'weight_report_template';

    /** 体重报告微信模板 */
    const RISK_SCREENING_TEMPLATE = 'risk_screening';

    /** 检测启动提醒 */
    const DETECTION_START_REMINDER = 'detection_start_reminder';

    /** 体重微信模板 */
    const WEIGHT_TEMPLATE = 'weight_template';

    /** 微信模板 */
    const WX_TEMPLATE = 'wx_template';

    /** 测评推送模板 */
    const EVALUATION_TEMPLATE = 'evaluation_template';

    /** 孕前测评推送模板 */
    const PREGNANCY_EVALUATION_TEMPLATE = 'pregnancy_evaluation_template';

    /** 测评推送模板 */
    const FFQ_REJECT_TEMPLATE = 'ffq_reject_template';

    /** 孕前测评推送模板 */
    const PREGNANCY_FFQ_REJECT_TEMPLATE = 'pregnancy_ffq_reject_template';

    /** 指标异常微信模板 */
    const INDICATORS_EXCEPTION = 'indicators_exception';

    /** 孕周随访模板 */
    const AUTO_VISIT_TEMPLATE = 'auto_visit_template';

    /** 患者随访推送提醒消息 */
    const CONSUMER_VISIT_TEMPLATE = 'consumer_visit_template';

    /** GDM审核通知 */
    const AUDIT_TEMPLATE = 'audit_template';

    /** 血糖预警随访低微信模板 */
    const BLOOD_SUGAR_LOW = 'blood_sugar_low';

    /** 血糖预警随访偏低微信模板 */
    const BLOOD_SUGAR_WARNING = 'blood_sugar_warning';

    /** 血糖预警随访高微信模板 */
    const BLOOD_SUGAR_HIGH = 'blood_sugar_high';

    const INDICATORS_EXCEPTION_INFO = '今日%s位孕妇体重出现异常';

    const MEALS_RECORD_INCOMPLETE_PLUS = 'meals_record_incomplete_plus';

    //运动记录
    const WEIGHT_RECORD_TEMPLATE = 'weight_record';


    const VARIOUS_MONITOR_MSG_ARR = [
        'meals_record_plus'  => '你好，医生监测到你已经连续%s天没有记录膳食数据了，请配合进行健康管理，减少孕产期不良后果。',
        'motion_record'      => '你好，医生监测到你已经连续%s天没有记录运动数据了，请配合进行健康管理，减少孕产期不良后果。',
        'blood_sugar_record' => '你好，医生监测到你已经连续%s天没有记录血糖数据了，请配合进行健康管理，减少孕产期不良后果。',
        'weight_record'      => '你好，医生监测到你已经连续%s天没有记录体重数据了，请配合进行健康管理，减少孕产期不良后果。'
    ];

    /** 食物交换类别 */
    const FOOD_EXCHANGE_TYPE = [
        'bean_class',
        'fruit_class',
        'meat_eggs',
        'milk_class',
        'nuts_class',
        'oil_class',
        'valley_potato',
        'vegetables_class',
    ];

    const WEEK_ARRAY = [
        "星期日",
        "星期一",
        "星期二",
        "星期三",
        "星期四",
        "星期五",
        "星期六",
    ];

    const FOOD_EXCHANGE_TEMPLATE = 'food_exchange_template';

    /** 低危干预指导 */
    const CONSUMER_INTERVENTION_LOWER = 'report-lower?consumerId=%s&interventionId=%s&isSend=1&flag=1';

    /** 高危干预指导 */
    const CONSUMER_INTERVENTION_HIGH = 'report-hight?consumerId=%s&interventionId=%s&isSend=1&flag=1';

    /** 高危干预指导 */
    const CONSUMER_INTERVENTION_OTHER = 'report-other?consumerId=%s&interventionId=%s&isSend=1&flag=1';

    /** 围产在线营养管理工具医护端头像 */
    const DOCTOR_CHAT_HEAD_IMAGE = 'https://yly-resource.oss-cn-shenzhen.aliyuncs.com/weichan/img/a17990fd304b7aed11fae11827b1ddc0.png';

    const NO_MEALS_RECORD_IMAGE = 'https://yly-resource.oss-cn-shenzhen.aliyuncs.com/weichan/img/food_no_icon.png';

    /** 测评驳回原因 其他原因 */
    const REJECTED_OTHER_REASONS = 'other_reasons';

    /** 年龄限制题类 */
    const LIMIT_QUESTION = [
        1102 => 'age',
        1201 => 'age',
        1301 => 'age',
        1901 => 'age',
        1401 => 'age',
        1501 => 'age',
        1701 => 'age',
        1801 => 'age',
        5001 => 'age',
        2002 => 'age',
        2801 => 'big_weight',
        2901 => 'small_weight',
    ];

    /** 测评基础身高上限 */
    const BASE_HEIGHT_UPPER_LIMIT_VALUE = 270;

    /** 测评基础身高下限 */
    const BASE_HEIGHT_LOWER_LIMIT_VALUE = 0;

    /** 测评体重上限值 */
    const BASE_WEIGHT_UPPER_LIMIT_VALUE = 400;

    /** 测评体重下限值 */
    const BASE_WEIGHT_LOWER_LIMIT_VALUE = 0;

    /** 巨大儿测评孩童体重上限值 */
    const BIG_KIDS_WEIGHT_UPPER_LIMIT_VALUE = 18;

    /** 巨大儿测评孩童体重下限值 */
    const BIG_KIDS_WEIGHT_LOWER_LIMIT_VALUE = 4;

    /** 低体重儿测评孩童体重上限值 */
    const SMALL_KIDS_WEIGHT_UPPER_LIMIT_VALUE = 2.5;

    /** 低体重儿测评孩童体重下限值 */
    const SMALL_KIDS_WEIGHT_LOWER_LIMIT_VALUE = 0;

    /** 自动回复关键字 */
    const KEYWORD_REPLY = 'keyword_reply';

    /** 食物重量 */
    const FOOD_WEIGHT = [
        'valley_potato'   => 25,
        'milk_class'      => 160,
        'meat_egg_class'  => 50,
        'bean_class'      => 25,
        'vegetable_class' => 500,
        'fruit_class'     => 200,
        'oil_class'       => 10,
        'nuts_class'      => 15
    ];

    /** 食物类别 */
    const FOOD_CLASS = [
        'valley_potato'   => '谷薯类',
        'milk_class'      => '奶类',
        'meat_egg_class'  => '肉蛋类',
        'bean_class'      => '大豆类及制品',
        'vegetable_class' => '蔬菜类',
        'fruit_class'     => '水果类',
        'oil_class'       => '油脂类',
        'nuts_class'      => '坚果类',
    ];

    /** 微信图片media id */
    const REDIS_MEDIA_ID = 'media:%s';

    const BLOOD_SUGAR_END_DATE = 29;

    /** 红色文本 */
    const RED_TEXT = '<span style="color: red">%s</span>';

    /** 绿色文本 */
    const GREEN_TEXT = '<span style="color: green">%s</span>';

    /** 检查字典值能否唯一 */
    const CHECK_DICT_ONLY = 'check_dict_only';

    /** 默认图片 */
    const DEFAULT_IMAGE = 'https://yly-resource.oss-cn-shenzhen.aliyuncs.com/weichan/img/wholemeal-icon.png';

    /** 克 */
    const G = '克';

    /** 膳食 */
    const DIETARY = 'dietary';

    /** 干预 */
    const INTERVENTION = 'intervention';

    /** 血糖 */
    const BLOOD = 'blood';

    /** 高危 */
    const RISK = 'risk';

    /** 精准法 */
    const ACCURATE = 'accurate';

    /** 体重报告 */
    const WEIGHT = 'weight';

    /** 跳转营养测评报告链接 */
    const NUTRITION_URL = '/ffq-detail/%s';

    /** 运动活动达标 */
    const STANDARD_COMPLETE = '<strong>身体活动达标</strong>';

    /** 运动活动不达标 */
    const STANDARD_NOT_COMPLETE = '<strong>身体活动不达标</strong>';

    /** 转组文案 */
    const EXCHANGE_GROUP = '您被转入%s，具体原因请向医生咨询。';

    /** 摄入值为0时显示为N/A */
    const NA_VALUE_ACCURATE = ['vitD', 'b6', 'b12', 'vitK', 'folate', 'i', 'choline'];

    /** 摄入值为N/A时 去掉结果解读及建议中的文案 */
    const RESULT_NA_ADVICE = ['vitD', 'b6', 'b12', 'vitK', 'choline'];

    /** N/A */
    const NA = 'N/A';
    const NO_WEEK_WEIGHT = '当前孕周未记录';
    const NO_WEIGHT = '未记录';

    const TEMPLATE_MAPPER_TITLE = [
        'visit_template'                 => [
            'title'   => '随访通知',
            'content' => '亲爱的用户，您好，您已成功预约 %s 的随访，请携带就诊卡，挂号后准时前往就诊科室报到，按时就诊。',
            'isSend'  => 1,
        ],
        'cancel_visit_template'          => [
            'title'   => '取消随访通知',
            'content' => '亲爱的用户，你的预约已取消，如有就诊需求请再次发起。',
            'isSend'  => 1,
        ],
        'consumer_visit_template'        => [
            'title'   => '随访预约成功提醒',
            'content' => '亲爱的用户，您好，您已成功预约 %s 的随访，请携带就诊卡，挂号后准时前往就诊科室报到，按时就诊。',
            'isSend'  => 0,
        ],
        'weight_template'                => [
            'title'   => '体重记录提醒',
            'content' => '亲爱的孕妈妈，有一个体重记录任务在等您哟~请按时记录体重变化有助于更好的掌控自身孕期健康，请及时记录哟！可点击本条消息前往记录哦！',
            'isSend'  => 0,
        ],
        'health_template'                => [
            'title'   => '健康报告通知',
            'content' => '亲爱的用户，您好，您在围产营养在线管理工具的最新健康指导报告已生成，可点击本条消息前往查看哦！',
            'isSend'  => 1,
        ],
        'evaluation_template'            => [
            'title'   => '围产健康在线管理测评结果通知',
            'content' => '亲爱的用户，您好，您的测评问卷未通过医生审核。点击本条消息进行修改，请按照医生的备注，修改并重新提交您的测评问卷。',
            'isSend'  => 1,
        ],
        'pregnancy_evaluation_template'  => [
            'title'   => '围产健康在线管理孕前测评结果通知',
            'content' => '亲爱的用户，您好，您的孕前测评问卷未通过医生审核。点击本条消息进行修改，请按照医生的备注，修改并重新提交您的测评问卷。',
            'isSend'  => 1,
        ],
        'dietary_template'               => [
            'title'   => '健康报告通知',
            'content' => '亲爱的用户，您好，您在围产营养在线管理工具的最新孕期营养评估报告已生成，可点击本条消息前往查看哦！',
            'isSend'  => 1,
        ],
        'accurate_template'              => [
            'title'   => '健康报告通知',
            'content' => '亲爱的用户，您好，您在围产营养在线管理工具的最新孕期营养评估报告已生成，可点击本条消息前往查看哦！',
            'isSend'  => 1,
        ],
        'weight_report_template'         => [
            'title'   => '健康报告通知',
            'content' => '亲爱的用户，您好，您在围产营养在线管理工具的最新孕期体重增长干预报告已生成，可点击本条消息前往查看哦！',
            'isSend'  => 1,
        ],
        'detection_start_reminder'       => [
            'title'   => '口服葡萄糖耐量试验（OGTT）检测提醒',
            'content' => '亲爱的孕妈妈，您的宝宝已经24周了，如果您已经完成口服葡萄糖耐量试验（OGTT），点击本条消息快去填写检测结果吧，以便医生更清楚的了解您的情况哦！',
            'isSend'  => 0,
        ],
        'audit_template'                 => [
            'title'   => '围产营养筛查与评估审核结果通知',
            'content' => '亲爱孕妈妈，您好，您的测评问卷已经审核。%s',
            'isSend'  => 1,
        ],
        'ffq_reject_template'            => [
            'title'   => '围产营养筛查与评估报告测评结果通知',
            'content' => '亲爱的用户，您好，您的围产营养筛查与评估报告未通过医生审核:%s。请按照驳回原因，修改并重新提交您的测评问卷。点击本条消息进行修改。',
            'isSend'  => 1,
        ],
        'pregnancy_ffq_reject_template'  => [
            'title'   => '孕前围产营养筛查与评估报告测评结果通知',
            'content' => '亲爱的用户，您好，您的孕前围产营养筛查与评估报告未通过医生审核:%s。请按照驳回原因，修改并重新提交您的测评问卷。点击本条消息进行修改。',
            'isSend'  => 1,
        ],
        'auto_visit_template'            => [
            'title'   => '孕期体检消息提醒',
            'content' => '亲爱孕妈妈，您好，您有一条检测提醒。%s',
            'isSend'  => 1,
        ],
        'risk_screening'                 => [
            'title'   => '健康报告通知',
            'content' => '亲爱的用户，您好，您在围产营养在线管理工具的最新营养高危因素筛查报告已生成，可点击本条消息前往查看哦',
            'isSend'  => 1,
        ],
        'blood_sugar_low'                => [
            'title'   => '随访预约提醒',
            'content' => '亲爱的孕妈妈，由于您多次发生低血糖情况，为了您和胎儿的健康，请您尽快就诊，可在随访服务-随访预约中进行预约。',
            'isSend'  => 0,
        ],
        'blood_sugar_warning'            => [
            'title'   => '随访预约提醒',
            'content' => '亲爱的孕妈妈，由于您多次发生血糖偏低情况，为了您和胎儿的健康，请您尽快就诊，可在随访服务-随访预约中进行预约。',
            'isSend'  => 0,
        ],
        'blood_sugar_high'               => [
            'title'   => '随访预约提醒',
            'content' => '亲爱的孕妈妈，由于您多次出现高血糖，为了您和胎儿的健康，请您尽快就诊，可在随访服务-随访预约中进行预约。',
            'isSend'  => 0,
        ],
        'blood_report_template'          => [
            'title'   => '健康报告通知',
            'content' => '亲爱的用户，您好，您在围产营养在线管理工具的最新血糖指导报告已生成，可点击本条消息前往查看哦！',
            'isSend'  => 1,
        ],
        'blood_sugar_record'             => [
            'title'   => '血糖记录任务',
            'content' => '亲爱的孕妈妈，建议您按时记录血糖，以帮助您更好的管理自身及胎儿健康，请及时记录哟！',
            'isSend'  => 0,
        ],
        'motion_record'                  => [
            'title'   => '运动记录任务',
            'content' => '亲爱的孕妈妈，建议您按时记录运动，以帮助您更好的管理自身及胎儿健康，请及时记录哟！',
            'isSend'  => 0,
        ],
        'meals_record_plus'              => [
            'title'   => '膳食记录任务',
            'content' => '亲爱的孕妈妈，建议您按时记录膳食，以帮助您更好的管理自身及胎儿健康，请及时记录哟！',
            'isSend'  => 0,
        ],
        'blood_incomplete_recode'        => [
            'title'   => '膳食记录任务',
            'content' => '亲爱的孕妈妈，建议您按时记录近两天的膳食，以帮助您更好的管理自身及胎儿健康，请及时记录哟！',
            'isSend'  => 0,
        ],
        'consumer_register'              => [
            'title'   => '用户注册',
            'content' => '亲爱的孕妈妈，欢迎来到围产营养健康管理系统',
            'isSend'  => 1,
        ],
        'weight_record'                  => [
            'title'   => '体重记录',
            'content' => '亲爱的孕妈妈，您有一个体重记录任务哦～',
            'isSend'  => 1,
        ],
        'screening_report'               => [
            'title'   => '筛查报告',
            'content' => '亲爱的孕妈妈，你的在线评估已完成～',
            'isSend'  => 1,
        ],
        'pregnant_teach_schema_template' => [
            'title'   => '孕育科教',
            'content' => '亲爱的孕妈妈，建议您按时参加孕育科教课程，以帮助您更好的管理自身及胎儿健康！',
            'isSend'  => 1,
        ],
    ];

    const PREGNANCY_STATE = [
        // 孕前
        'progestation',

        // 孕期
        'pregnant',
    ];

    //用户工具
    const CONSUMER_TOOLS = [
        'progestation' => 'pregnancy_tools',                //孕前工具
        'pregnant'     => 'gestation_tools'                 //孕期工具
    ];

    const SIGH_LIST = [
        1 => 'pregnancyEvaluation',
        2 => 'pregnancyFfq',
        3 => 'risk',
        4 => 'gdm',
        5 => 'ffq',
        6 => 'accurate',
        7 => 'weight',
        8 => 'bloodReport',
    ];

    const INTERVENTION_TYPE = [
        'gdm',

        'risk'
    ];

    const REPORT_MAPPING = [
        Constant::PREGNANCY_STATE[0] => [
            'gdm' => '孕前高危营养因素筛查',
            'ffq' => '孕前营养评估',
        ],

        Constant::PREGNANCY_STATE[1] => [
            'gdm'  => 'GDM筛查',
            'ffq'  => '孕期营养及生活方式快速评估（FFQ等）',
            'risk' => '孕期高危因素筛查'
        ]
    ];

    /** 项目负责人 */
    const EXPORT_DATA_PERMISSION = [
        'principal',
        'director'
    ];

    const DATA_SHOW_MAPPING = [
        'hospitalId'                  => '医院ID',
        'recordDate'                  => '日期',
        'province'                    => '省份',
        'hospitalName'                => '医院名称',
        'hospitalType'                => '医院类型',
        'outpatientName'              => '科室',
        'verifyDoctorNum'             => '认证医生数',
        'regConsumerNum'              => '注册患者数',
        'increaseConsumerNum'         => '昨日新增注册患者数',
        'firstVerifyTime'             => '医生首次认证时间',
        'increaseVisitNum'            => '昨日预约随访人数',
        'visitNum'                    => '预约随访总数',
        'increaseReportNum'           => '昨日生成报告份数',
        'reportTotal'                 => '生成报告总份数',
        'ffqNumProgestation'          => '孕前FFQ报告生成总份数',
        'interventionNumProgestation' => '孕前高危筛查报告生成总份数',
        'ffqNumPregnant'              => '孕期FFQ报告生成总份数',
        'interventionNumPregnant'     => '孕期GDM报告生成总份数',
        'accurateNum'                 => '孕期24小时膳食报告生成总份数',
        'riskNum'                     => '孕期高危筛查报告生成总份数',
        'weightNum'                   => '孕期体重增长干预报告生成总份数',
        'hospitalOutpatientId'        => '门诊id',
    ];

    const ALL = 'all';

    const ILLNESS_GROUP = [
        'gdm'  => [
            Constant::ALL                 => ['name' => '全部组', 'illness' => []],
            Constant::LOW_RISK_GROUP      => ['name' => '低危组', 'illness' => []],
            Constant::HIGH_RISK_GROUP     => [
                'name'    => '高危组',
                'illness' => [
                    'fat'                       => '肥胖',
                    'polycystic_ovary_syndrome' => '多囊卵巢综合症',
                    'hyperuricemia'             => '高尿酸血症',
                    'hepatitis_b'               => '乙肝表面抗原阳性HBsAg(+)',
                    'over_hemoglobin'           => '血红蛋白大于130g/L',
                    'vvc'                       => '反复外阴阴道假丝酵母念菌病(VVC)(两次及以上)',
                    'history_gdm'               => '前次GDM史',
                    'multiplets'                => '多胎',
                    'advanced_age'              => '高龄',
                    'less_age'                  => '低龄',
                    'giant_birth_history'       => '巨大儿分娩史'
                ]
            ],
            Constant::DISEASE_GROUP       => [
                'name'    => '疾病组',
                'illness' => [
                    'diabetes'       => '糖尿病',
                    'ogtt_exception' => 'OGTT异常'
                ]
            ],
            Constant::OTHER_DISEASE_GROUP => [
                'name'    => '其他疾病组',
                'illness' => [
                    'high_blood_pressure' => '高血压',
                    'hyperlipidemia'      => '高脂血症',
                ]
            ],
        ],
        'risk' => [
            Constant::ALL             => ['name' => '全部组', 'illness' => []],
            Constant::LOW_RISK_GROUP  => ['name' => '低危组', 'illness' => []],
            Constant::HIGH_RISK_GROUP => [
                'name'    => '高危组',
                'illness' => [
                    'bmigt'                     => 'BMI：≥ 24',
                    'ltbmi'                     => 'BMI：< 18.5',
                    'advanced_age'              => '年龄：≥35岁',
                    'less_age'                  => '年龄：≤18岁',
                    'diabetes'                  => '孕妇既往史：糖尿病',
                    'high_blood_pressure'       => '孕妇既往史：高血压',
                    'hyperlipidemia'            => '孕妇既往史：高脂血症',
                    'anemia'                    => '孕妇既往史：贫血',
                    'hyperthyroidism'           => '孕妇既往史：甲亢',
                    'hypothyroidism'            => '孕妇既往史：甲减',
                    'polycystic_ovary_syndrome' => '孕妇既往史：多囊卵巢综合症',
                    'hyperuricemia'             => '孕妇既往史：高尿酸血症',
                    'hepatitis_b'               => '孕妇既往史：乙肝表面抗原阳性HBsAg(+)',
                    'over_hemoglobin'           => '孕妇既往史：血红蛋白大于130g/L',
                    'vvc'                       => '孕妇既往史：反复外阴阴道假丝酵母念菌病(VVC)(两次及以上)',
                    'familial_diabetes'         => '家族病史：父母或兄弟姐妹患有糖尿病',
                    'history_gdm'               => '既往妊娠并发症：GDM',
                    'premature_delivery'        => '既往妊娠并发症：早产',
                    'gestational_hypertension'  => '既往妊娠并发症：妊娠高血压',
                    'giant_birth_history'       => '既往分娩史：巨大儿分娩',
                    'low_weight_birth_history'  => '既往分娩史：低出生体重儿分娩',
                    'gemellary_pregnancy'       => '本次双胎妊娠',
                    'triplet_pregnancy'         => '本次三胎及以上妊娠',
                    'anemia_pregnancy'          => '本次妊娠贫血',
                    'ivf'                       => '本次妊娠IVF',
                    'early_over_weight'         => '本次妊娠孕早期体重＞2kg',
                ]
            ],
        ],
        'ffq'  => [

        ]

    ];

    const ACROSS = '-';

    const INSTRUCT_TYPE = [
        Constant::PREGNANCY_STATE[0] => [
            'gdm'    => '孕前膳食处方报告',
            'ffq'    => '孕前营养快速评估报告',
            'weight' => '孕前体重增长干预报告',
        ],

        Constant::PREGNANCY_STATE[1] => [
            'gdm'      => 'GDM/其他高危孕妇干预指导报告',
            'ffq'      => '孕期营养及生活方式评估报告',
            'risk'     => '孕期营养高危因素筛查报告',
            'weight'   => '孕期体重增长干预报告',
            'accurate' => '孕期营养快速评估报告'
        ]
    ];

    const GROUP_LIST = [
        Constant::LOW_RISK_GROUP      => 'GDM低危组',
        Constant::HIGH_RISK_GROUP     => 'GDM高危组',
        Constant::DISEASE_GROUP       => 'GDM疾病组',
        Constant::OTHER_DISEASE_GROUP => 'GDM其他疾病组'
    ];

    const BLOOD_MEAL_MAPPER = [
        // 1001 => [3005, 3006],
        // 1002 => [3005, 3006],
        1003 => [3001],
        1004 => [3001],
        1005 => [3001, 3002],
        1006 => [3002, 3003],
        1007 => [3002, 3003],
        1008 => [3003, 3004],
        1009 => [3004, 3005],
        1010 => [3004, 3005],
    ];

    const SPECIAL_BLOOD_MEAL_MAPPER = [
        1001 => [3005, 3006],
        1002 => [3005, 3006],
    ];

    const VARIOUS_MONITOR_LIST = [
        'blood_sugar_record' => 'blood_monitor',
        'meals_record_plus'  => 'dict_monitor',
        'motion_record'      => 'sport_monitor',
    ];

    //生化指标
    const BIOCHEMICAL_HEMOGLOBIN_CODE = 'blood_egg';
    const BIOCHEMICAL_ULTRASONIC_CODE = 'ultrasonic_test';

    //妈妈端随访欢迎语
    const VISIT_CONSUMER_DEFAULT_MESSAGE = '暂未收到医院随访通知，及时记录各项数据有助于医生了解你的健康状态，接收医生的健康随访信息';

    const CONSUMER_DEFAULT_AVATAR = 'https://d-appimg.doctopia.com.cn/ylyoss-dev-app/1/202207/head/ab63dfefef6709c5591b1ef928f09084.png';

    const CONSUMER_SPORTS_DEFAULT_ICON = 'https://appimg.doctopia.com.cn/ylyoss-app/1/202208/head/cccf085090082a2b09bba50a38d5e7f5.png';

    const MEDICAL_COMMUNITY_DEFAULT_CODE = 'medical_community';

    const CONSUMER_MP_CARD_MESSAGE_TITLE = '欢迎您来到围产营养管理中心，请先建立电子档案完成注册...';

    const MINI_PROGRAM_PREFIX_STR = 'pages/launch/index?inUrl=';
    const MINI_PROGRAM_MIDDLE_STR = '/pages/index/index?inUrl=';

    const SUBSCRIBE_TEMPLATE_MES_JUMP_URL = 'consumer:subscribe:template:msg:url:%s';

    const CONSUMER_MEDICINE_RECORD_ICON = 'https://yly-resource.oss-cn-shenzhen.aliyuncs.com/weichan/img/drugToolIcon.png';     //用户端用药记录ICON

    const HOSPITAL_STORE_WEIGHT_IMG = 'https://yly-resource.oss-cn-shenzhen.aliyuncs.com/weichan/img/366876A1-86E1-43D8-8328-487B3ABE1B2B.png';     //医院商城体重图片

    //分娩方式枚举
    const CONSUMER_DELIVERY_METHOD_ENUM = [
        '0' => '阴道分娩',
        '1' => '刨宫产',
    ];

    //分娩结局枚举
    const CONSUMER_DELIVERY_RESULT_ENUM = [
        '1' => '足月分娩（37周≤分娩孕周≤41+6周）',
        '2' => '早产（28周≤分娩孕周≤36+6周分娩）',
        '3' => '过期产（42周≤分娩孕周）',
        '4' => '异位妊娠（宫外孕）',
        '5' => '流产',
        '6' => '引产',
        '7' => '死胎',
    ];

    const CN_NUM = ['零', '一', '二', '三', '四', '五', '六', '七', '八', '九', '十'];

    //胎次记录Icon
    const CONSUMER_DELIVERY_RECORD_ICON = [
        'weight'        => 'https://yly-resource.oss-cn-shenzhen.aliyuncs.com/weichan/img/weightToolIcon.png',
        'kacl'          => 'https://yly-resource.oss-cn-shenzhen.aliyuncs.com/weichan/img/foodToolIcon.png',
        'sport'         => 'https://yly-resource.oss-cn-shenzhen.aliyuncs.com/weichan/img/sportToolIcon.png',
        'bloodSugar'    => 'https://yly-resource.oss-cn-shenzhen.aliyuncs.com/weichan/img/bloodToolIcon.png',
        'bloodPressure' => 'https://yly-resource.oss-cn-shenzhen.aliyuncs.com/weichan/img/pressureToolIcon.png',
    ];

    //驾驶舱报告icon
    const CAGE_REPORT_ICON = [
        'weight'                => 'https://101file.doctopia.com.cn/icon_weight2.png',
        'risk'                  => 'https://101file.doctopia.com.cn/icon_risk2.png',
        'pregnancyEvaluation'   => 'https://101file.doctopia.com.cn/icon_pregnancyEvaluation2.png',
        'gdm'                   => 'https://101file.doctopia.com.cn/icon_gdm2.png',
        'ffq'                   => 'https://101file.doctopia.com.cn/icon_ffq2.png',
        'pregnancyFfq'          => 'https://101file.doctopia.com.cn/icon_pregnancyFfq2.png',
        'blood'                 => 'https://101file.doctopia.com.cn/icon_blood2.png',
        'accurate'              => 'https://101file.doctopia.com.cn/item_accurate2.png',
        'gdmAccurate'           => 'https://101file.doctopia.com.cn/icon_gdmAccurate2.png',
        'dietaryGuidanceReport' => 'https://101file.doctopia.com.cn/icon_dietaryGuidanceReport2.png',
    ];

    const HOSPITAL_PAY_TAG_NAME = '付费医院';
    const HOSPITAL_PAY_TAG_KEY = 'hospital_pay';

    const HOSPITAL_UN_PAY_TAG_NAME = '非付费医院';
    const HOSPITAL_UN_PAY_TAG_KEY = 'hospital_un_pay';

    const CUSTOMER_SERVICE_KET = 'CUSTOMER_SERVICE';                //公众号菜单 联系客服 key
    const HOSPITAL_SERVICE_KET = 'HOSPITAL_SERVICE';                //公众号菜单 医院服务 key
    const HOSPITAL_SERVICE_TEXT = '本院暂未开通';

    const CONSUMER_BIRTHS_ENUM = ['', '单胎', '双胎', '三胎及以上'];

    const PREGNANT_TEACH_CATEGORY_HOSPITAL_MENU = 'pregnant:teach:category:hospital:menu:%s';
    const PREGNANT_TEACH_CATEGORY_HOSPITAL_CHILDREN = 'pregnant:teach:category:hospital:%s:children:%s';

    const PREGNANT_TEACH_SCHEMA_TEMPLATE = 'pregnant_teach_schema_template';

    //医院用户注册数
    const REDIS_HOSPITAL_REGISTER_CONSUMER_COUNT = 'hospital:register_user_count:%s';

    //血糖和运动医院用户数据统计 (记录表太大，查询太慢)
    const REDIS_HOSPITAL_CAGE_BLOOD_SUGAR_USER_COUNT = 'hospital:cage:blood_sugar:user:%s';
    const REDIS_HOSPITAL_CAGE_BLOOD_SUGAR_RECORD_COUNT = 'hospital:cage:blood_sugar:record:%s';
    const REDIS_HOSPITAL_CAGE_SPORT_USER_COUNT = 'hospital:cage:sport:user:%s';
    const REDIS_HOSPITAL_CAGE_SPORT_RECORD_COUNT = 'hospital:cage:sport:record:%s';

    const VISIT_GROUP_PARAMS = 'visit:group:%s:params';
    const VISIT_GROUP_BASE_CONSUMER = 'visit:group:base:%s:consumer';
    const VISIT_GROUP_BASE_OPENID = 'visit:group:base:%s:openid';
    const VISIT_GROUP_ADD_CONSUMER = 'visit:group:add:%s:consumer';
    const VISIT_GROUP_ADD_OPENID = 'visit:group:add:%s:openid';
    const VISIT_GROUP_SEND_OPENID = 'visit:group:send:%s:openid';
    const VISIT_GROUP_TEMPLATE = 'visit_group';
    const VISIT_GROUP_TEMPLATE_CONTENT = '您有一条新的随访提醒';
}