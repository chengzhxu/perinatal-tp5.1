<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2020/8/26 15:02
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\doctor\controller\v1;


use app\common\model\Weixin;
use app\common\service\QuestionnaireService;
use app\consumer\model\QuestionnaireModel;
use app\doctor\model\InterventionModel;
use app\utils\CalculatUtil;
use think\Request;

class QuestionnaireController extends UserInfoController
{

    /**
     * 方法描述 获取筛查报告列表
     *
     * @author   zhd
     * @date 2020-08-26 11:12:30
     * @param $request
     * @return array
     * @name time
     */
    public function getScreeningReportList(Request $request)
    {
        $consumerId = $request->get('consumerId', '');

        if ($consumerId == '') {
            self::returnMsg(4400);
        }
        $page = $request->get('page', 1);
        $pageSize = $request->get('pageSize', 15);

        $questionnaireModel = new QuestionnaireModel();
        $result = $questionnaireModel->getScreeningReport($consumerId, $page, $pageSize);

        self::returnMsg(200, $result);
    }

    /**
     * 方法描述 获取膳食筛查详情
     *
     * @author   zhd
     * @date 2020-08-26 11:27:30
     * @param $request
     * @name time
     */
    public function getScreeningRecordInfo(Request $request)
    {
        $operationToken = $request->get('operationToken', '');
        $consumerId = $request->get('consumerId', '');

        if ($operationToken == '' || $consumerId == '') {
            self::returnMsg(4400);
        }

        /** 查询妈妈相关信息 */
        $interventionModel = new InterventionModel();
        $consumerInfo = $interventionModel->selectConsumerInfo($consumerId);

        $result = [
            'userInfo' => [
                'realName' => $consumerInfo['realName'],
                'age'      => birthday($consumerInfo['birthDate']),
                'gestationalWeek' => gestationalWeek($consumerInfo['lastMenstrual']),
                'profession'      => $consumerInfo['profession'],
                'height'          => round($consumerInfo['height']),
                'pregnancyWeight' => round($consumerInfo['pregnancyWeight']),
                'bmi'             => round(CalculatUtil::bmi($consumerInfo['height'] / 100, $consumerInfo['pregnancyWeight']), 1)
            ],
            'record' => QuestionnaireService::getScreeningRecordInfo(1, $operationToken, $consumerId),
            'report' => QuestionnaireService::getScreeningRecordInfo(2, $operationToken, $consumerId),
        ];

        self::returnMsg(200, $result);
    }

    /**
     * 方法描述 保存医生医嘱 并 修改保存状态
     *
     * @author   zhd
     * @date 2020-08-26 15:17:30
     * @name time
     * @param Request $request
     */
    public function saveDoctorAdvice(Request $request)
    {

        $param = $request->put();

        if ($param['consumerId'] == null || $param['operationToken'] == null) {
            self::returnMsg(4400);
        }

        $weiXin = new Weixin();
        $weiXin->queryCommon('t_ffq_questionnaire_result',
            [
                'operation_token' => $param['operationToken'],
                'consumer_id' => $param['consumerId'],
                'is_delete' => 0,
            ], '');
    }
}