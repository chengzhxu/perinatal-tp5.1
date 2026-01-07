<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2019/8/15 14:35
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\utils;

/**
 * Class RemarkUtil
 *
 * @package app\utils
 */
class RemarkUtil
{
    /**
     * 方法描述 获取remark值
     *
     * @param    * @param $key
     * @param $key
     * @return mixed
     * @author   zhd
     * @date     2019-08-15 14:54:30
     */
    public static function remark($key)
    {

        $array = [
            'getDoctorUserInfo'             => '医生个人中心',
            'updatePassword'                => '医生修改密码',
            'register'                      => '医生注册',
            'queryInterventionInfo'         => '查询干预指导页信息',
            'insertInterventionInfo'        => '生成干预指导报告',
            'selectFoodExchange'            => '查询食物交换表',
            'selectHospital'                => '查询医院列表',
            'selectDictItem'                => '查询字典',
            'jsSdk'                         => '获取微信JsSdk',
            'motherList'                    => '查询工作室用户列表',
            'motherListAdmin'               => '查询工作室用户列表pc',
            'countGroupNum'                 => '查询工作室筛选条件',
            'selectConsumerInfo'            => '医生查询用户病例',
            'confirmDiagnosis'              => '医生确认就诊',
            'approve'                       => '医生认证',
            'updateGroupLabel'              => '医生转组',
            'insertFoodExchange'            => '记录食物交换log',
            'selectHotCardTemplate'         => '查询相应热卡模板',
            'selectDepartment'              => '查询医院科室列表',
            'selectInterventionList'        => '查询健康报告列表',
            'selectBothManagement'          => '查询初诊管理列表',
            'selectGroupManagement'         => '查询分组管理列表',
            'queryRecodeInfoForDoctor'      => '医生端-查询用户记录信息',
            'queryBloodSugarTableForDoctor' => '医生端-查询用户记录表格数据',
            'queryBloodSugarCurveForDoctor' => '医生端-查询用户记录曲线数据',
            'queryRecodeInfo'               => '孕妇端-查询用户记录信息',
            'queryBloodSugarTable'          => '孕妇端-查询用户记录表格数据',
            'queryBloodSugarCurve'          => '孕妇端-查询用户记录曲线数据',
            'operationBloodSugarInfo'       => '孕妇端-添加或修改记录',
            'deleteRecord'                  => '孕妇端-删除记录',
            'selectExportList'              => '医生pc-查询数据导出类型列表',
            'export'                        => '医生pc-数据导出',
            'weightWarningConfirm'          => '医生端-体重预警处理',
            'confirmSign'                   => '医护端-确认就诊',
            'rejectedEvaluation'            => '医护端-驳回问卷',
            'getUserEatInfo'                => '医护端-获得用户饮食信息',
            'getLegalDate'                  => '医护端-获取查询其他营养素是否时合法日期数据',
            'getOtherNutrientsInfo'         => '医护端-获取其他营养素更多信息',
            'getMonthStatus'                => '医护端-查询月每天热量摄入状态',
            'getUserRecodeKcalCurve'        => '医护端-获取用户热量趋势图数据',
            'getUserOverviewData'           => '医护端-获取用户总览信息',
            'queryFoodRecordForDoctor'      => '医护端-查询食物记录信息',
            'getScreeningReportListDoctor'  => '医护端-获取筛查报告列表',
            'getScreeningRecordInfoDoctor'  => '医护端-获取膳食筛查详情',
            'saveQuestionnaireInfo'         => '医护端-操作膳食筛查报告',
            'getNutritionalScreeningList'   => '医护端-获取营养筛查列表',
            'getWeightList'                 => '医生端-获取体重管理列表',
            'weightInfo'                    => '医生端-体重报告信息',
            'saveWeightReport'              => '医护端-保存体重报告',
            'getWeightReportListByDoctor'   => '医护端-获取用户体重报告列表',

            'doctor-evaluation-index-get'         => '医生端-查看孕妇问卷',
            'doctor-evaluation-form-post'         => '医生端-修改孕妇问卷',
            'doctor-evaluation-weightCurve-get'   => '医生端-查看孕妇曲线',
            'getDoctorPermissionsList'            => '医生端-医生权限',
            'getAccurateReportListForDoctor'      => '医护端-查询精准报告列表',
            'getAccurateReportInfo'               => '医护端-获取已生成报告信息',
            'saveAccurateReport'                  => '医护端-生成精准报告',
            'queryAccurateReportInfo'             => '医护端-获取精准法报告信息',
            'accurateCalendarDoctor'              => '医护端-精准日历',
            'getAccurateList'                     => '医护端-查询精准法报告的用户列表',
            'getWeightReportInfoByDoctor'         => '医护端-查询体重报告详情',
            'weightCalendar'                      => '医护端-体重日历',
            'audit'                               => '医护端-审核问卷',
            'getPushTemplate'                     => '医护端-获取推送模板列表',
            'operationPushTemplate'               => '医护端-操作推送模板',
            'savePushTemplate'                    => '医护端-获取推送模板列表',
            'saveVisitListInfo'                   => '医护端-保存随访人数限制',
            'openVisitLimit'                      => '医护端-开启/关闭随访人数限制',
            'getVisitLimitInfo'                   => '医护端-获取随访限制信息',
            'operationAutoPushRole'               => '医护端-保存/修改自动退送信息',
            'getAutoPushList'                     => '医护端-获取孕周自动推送配置列表',
            'openAutoPush'                        => '医护端-开启/关闭自动推送',
            'getAutoOpenStatus'                   => '医护端-查询自动推送开启状态',
            'delAutoPush'                         => '医护端-删除自动推送配置',
            'getVisitNumByDoctor'                 => '医护端-查询某天预约的人数',
            'saveCustomMessage'                   => '医护端-保存自定义事件消息推送',
            'delCustomMessage'                    => '医护端-删除自定义事件消息',
            'customMessageList'                   => '医护端-获取自定义事件消息列表',
            'saveRecipeTemplate'                  => '医护端-保存医院自定义食谱',
            'setDefaultTemplate'                  => '医护端-设置默认食谱模板',
            'delRecipeTemplate'                   => '医护端-删除自定义食谱模板',
            'recipeList'                          => '医护端-自定义食谱列表',
            'customRecipeTemplate'                => '医护端-获取自定义食谱信息',
            'recipeInfo'                          => '医护端-获取自定义食谱详情',
            'getFoodExchange'                     => '医护端-获取食物交换表记录',
            'getMessageLog'                       => '医护端-审核消息',
            'getCategoryItem'                     => '医护端-获取食谱分类内容',
            'updateFfqRecode'                     => '医护端-修改ffq记录信息',
            'ffqRejected'                         => '医护端-ffq驳回',
            'riskScreeningList'                   => '医护端-高危因素筛查列表',
            'getRiskScreeningInfoByDoctor'        => '医护端-查询高危因素筛查信息',
            'sendRiskScreening'                   => '医护端-发送高危筛查报告',
            'pregnancyList'                       => '医护端-孕前孕妇列表',
            'savePregnancyScreeningByDoctor'      => '医护端-保存孕前测评信息',
            'rejectedPregnancy'                   => '医护端-驳回孕前筛查',
            'getPregnancyScreeningInfoByDoctor'   => '医护端-获取孕前筛查信息',
            'cancelRejectEvaluation'              => '医护端-取消驳回问卷',
            'onOffReport'                         => '医护端-报告权限设置开关',
            'saveReportSetting'                   => '医护端-保存报告权限设置',
            'redSignBoth'                         => '医护端-初诊红点标记',
            'getReportSetting'                    => '医护端-查询报告权限设置',
            'getReportPermissionStatus'           => '医护端-获取报告权限开关状态',
            'forgetPassword'                        => '医护端-忘记修改密码',
            'sendLogSms'                            => '医护端-发送未登陆状态短信验证码',
            'operationDeliveryByDoctor'           => '医护端-保存/修改分娩结局信息',
            'deliveryListByDoctor'                   => '医护端-分娩结局信息列表',
            'attendingGroupList'                    => '医护端-获取患者就诊组列表',
            'doctorList'                                => '医护端-获取门诊医生列表',
            'deleteDeliverByDoctor'                  => '医护端-删除分娩结局',
            'addClinical'                               => '医护端-添加临床信息',
            'removeClinical'                           => '医护端-删除临床信息',
            'disposeBloodMark'                       => '医护端-清除血糖标记',
            'bloodReportListByDoctor'              => '医护端-血糖报告列表',
            'bloodReportDetailByDoctor'           => '医护端-血糖报告详情',
            'operationReport'                        => '医护端-保存或发送血糖报告',


            // 孕妇端
            'consumer-auth-status-post'           => '孕妇端-获取用户状态',
            'consumer-auth-sendsms-post'          => '孕妇端-发送短信',
            'consumer-auth-register-get'          => '孕妇端-注册-医院数据',
            'consumer-auth-register-post'         => '孕妇端-注册-提交',
            'consumer-evaluation-index-post'      => '孕妇端-测评',
            'consumer-evaluation-indexResult-get' => '孕妇端-测评结果',
            'consumer-health-index-get'           => '孕妇端-健康中心首页',
            'consumer-weight-index-get'           => '孕妇端-体重',
            'consumer-weight-day-post'            => '孕妇端-体重修改',
            'consumer-weight-curve-get'           => '孕妇端-体重曲线',
            'consumer-my-info-get'                => '孕妇端-个人资料-显示',
            'consumer-my-info-post'               => '孕妇端-个人资料-修改',
            'getVisitCalendar'                    => '医生端-随访日历',
            'getVisitHistory'                     => '医生端-随访历史记录',
            'getVisitFuture'                      => '医生端-随访预约',
            'addVisit'                            => '医生端-医生添加随访记录',
            'editVisit'                           => '医生端-医生编辑随访记录',
            'delete'                              => '医生端-删除随访',
            'appointmentArray'                    => '医生端-随访预约日期',
            'queryConsumerInterventionInfo'       => '孕妇端-查询干预指导页信息',
            'selectBiochemicalList'               => '查询生化指标列表',
            'selectBiochemicalIndicatorInfo'      => '查询生化指标信息',
            'updateBiochemicalIndicatorInfo'      => '修改用户的生化指标',
            'insertBiochemicalIndicatorInfo'      => '新增用户生化指标报告',
            'selectReportList'                    => '查询报告类型列表',
            'queryRejectedReason'                 => '孕妇端-查询测评拒绝缘由',
            'countByMonth'                        => '孕妇端-按月查询门诊总数信息',
            'queryFoodRecord'                     => '孕妇端-查询食物记录信息',
            'getMonthStatusConsumer'              => '孕妇端-查询月每天热量摄入状态',
            'getFoodList'                         => '孕妇端-查询食物列表',
            'insertCustomNutrition'               => '孕妇端-添加自定义营养元素表',
            'getUserKcalSummary'                  => '孕妇端-获得用户热卡记录值',
            'getRecordFoodInfo'                   => '孕妇端-查询记录食物详情',
            'getFoodInfo'                         => '孕妇端-获取饮食记录详情',
            'getUserPermissionsList'              => '孕妇端-用户权限',
            'perfect'                             => '孕妇端-完善信息',
            'getMedicineRecord'                   => '孕妇端-查询用药记录',
            'getMedicineList'                     => '孕妇端-查询药品列表',
            'insertCustomMedicine'                => '孕妇端-添加自定义药品',
            'operationCustomMedicine'             => '孕妇端-操作自定义药品',
            'ffqQuestionnaire'                    => '孕妇端-营养膳食问卷',
            'getScreeningReportList'              => '孕妇端-获取筛查报告列表',
            'getScreeningRecordList'              => '孕妇端-获取筛查记录列表',
            'getScreeningRecordInfo'              => '孕妇端-获取膳食筛查详情',
            'getEstimateWeight'                   => '孕妇端-获取估算重量图片',
            'getAccurateReportList'               => '医护端-查询精准报告列表',
            'getWeightReportList'                 => '孕妇端-获取用户体重报告列表',
            'getWeightReportInfo'                 => '孕妇端-查询体重报告详情',
            'addVisitByConsumer'                  => '孕妇端-添加随访预约',
            'delVisit'                            => '孕妇端-删除随访预约',
            'getScanHospitalList'                 => '孕妇端-获取扫码的医院列表',
            'getHealthCenterStatus'               => '孕妇端-获取健康中心状态',
            'getHolidayList'                      => '孕妇端-查询节假日列表',
            'saveRiskScreening'                   => '孕妇端-保存/修改高危因素筛查信息',
            'getRiskScreeningInfo'                => '孕妇端-查询高危因素筛查信息',
            'getRiskScreeningResult'              => '孕妇端-获取高危因素筛查结果',
            'messageList'                         => '孕妇端-获取消息中心列表',
            'messageReview'                       => '孕妇端-未读消息审阅',
            'getPregnancyChooseList'              => '孕妇端-获取孕期选择',
            'savePregnancyScreening'              => '孕妇端-保存孕前测评信息',
            'updatePregnancy'                     => '孕妇端-更新孕期',
            'getPregnancyScreeningInfo'           => '孕妇端-查询高危因素筛查信息',
            'mySignStatus'                        => '孕妇端-我的标记状态',
            'operationDelivery'                    => '孕妇端-保存/修改分娩结局信息',
            'deliveryList'                    => '孕妇端-分娩结局信息列表',
            'deleteDeliver'                  => '孕妇端-删除分娩结局',
            'noMealsRecord'               => '孕妇端-未食用记录'
        ];


        return isset($array[$key]) ? $array[$key] : '';
    }

}