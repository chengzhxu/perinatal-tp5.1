<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2021/1/7 14:43
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\consumer\controller\v1;

use app\admin\model\HospitalModel;
use app\common\model\HospitalOutpatientModel;
use app\common\model\Weixin;
use app\common\service\MessageService;
use app\common\service\PermissionsService;
use app\common\service\VisitService;
use app\consumer\model\BloodSugarModel;
use app\consumer\model\ConsumerVisitModel;
use app\consumer\model\VisitModel;
use app\doctor\model\WxPushnoticebatchModel;
use app\doctor\validate\ConsumerVisitValidate;
use app\utils\BaseUtil;
use app\utils\Checkout;
use app\utils\CommonUtil;
use app\utils\Constant;
use app\utils\DateUtil;
use app\utils\RemarkUtil;
use app\utils\Send;
use think\Request;

class VisitController
{

    use Send;
    use Checkout;

    /**
     * 方法描述 患者添加随访记录
     *
     * @param Request $request
     * @author   zhd
     * @date 2021-01-07 15:01:30
     * @name time
     */
    public function addVisitByConsumer(Request $request)
    {

        $param    = $request->post();
        $userInfo = $request->userInfo;

        if (isset($param['month'])) {
            unset($param['month']);
        }

        $validate = new ConsumerVisitValidate();
        // 校验 不合法添加信息
        if ( !$validate->scene('addVisitByConsumer')->check($param)) {

            self::returnMsg(4400, [], $validate->getError());
        }

        $now             = time();
        $appointmentDate = strtotime($param['appointmentDate']);
        if ($appointmentDate - $now < 0) {
            self::returnMsg(999, [], '当前日期不能预约');
        }

        $param['visitType'] = 0;
        (new VisitService())->checkVisitLimit($param['createBy'], $param['appointmentDate'], $param['visitType']);

        $this->checkConsumerVisitIsExist($userInfo['id'], $param['appointmentDate'], $param['createBy'], $userInfo['birthId']);

        $param['is_sign'] = 0;

        $weiXin = new Weixin();
        if ( !empty($param['appointmentTime'])) {
            $appointmentTime = $param['appointmentTime'];
        } else {
            $appointmentTime = (new VisitService())->switchTime($param['visitType']);
        }
        $visitData = [
            'consumer_id'       => $userInfo['id'],
            'delivery_id'       => $userInfo['birthId'],
            'appointment_date'  => $param['appointmentDate'],
            'remark'            => $param['remark'],
            'is_sign'           => 0,
            'rel_outpatient_id' => $param['createBy'],
            'visit_type'        => $param['visitType'],
            'appointment_time'  => $appointmentTime,
        ];
        if ( !empty($param['hospitalId'])) $visitData['hospital_id'] = $param['hospitalId'];
        if ( !empty($param['outpatientId'])) $visitData['outpatient_id'] = $param['outpatientId'];
        $visitId = $weiXin->insertCommon('t_consumer_visit', $visitData);

        // $now = date('Y-m-d', time());
        //时间大小
        // $pushBatch = (new VisitService())->appointmentArray(DateUtil::strDateDiff($param['appointmentDate'], $now), $param['appointmentDate']);

        // 随访通知添加
        // (new VisitService())->addPushNoticeBatch($pushBatch, ['visitId' => $visitId, 'consumer_id' => $userInfo['id']]);

        // 检查该用户是否具有发送
        // TODO 发送预约成功消息 待定 因为推送消息模板没有医生信息

        $amOrPm = $param['visitType'] == 1 ? '上午' : '下午';
        // 检查该用户是否具有发送
        $permissions = (new PermissionsService())->getUserPermissions($userInfo['id']);
        if ($permissions['visit_remind'] == 1) {
//            $base = new BaseUtil();
//            $w = Constant::WEEK_ARRAY[date("w",strtotime($param['appointmentDate']))];
//            $appointment = $param['appointmentDate'] . ' ' . switchAmPm($param['visitType']) . ' ' . $w;
//            $base->pushVisitTemplate(
//                $userInfo['id'],
//                $userInfo['openid'],
//                '',
//                $appointment,
//                $userInfo['real_name'],
//                '',
//                Constant::CONSUMER_VISIT_TEMPLATE
//            );
            $hospitalName      = '预约医院';
            $outpatientName    = '预约门诊';
            $outpatientAddress = '';
            $field             = 'hospital.name hospitalName, outpatient.outpatient_name outpatientName, hospitalOutpatient.address';
            $outpatientId      = !empty($param['outpatientId']) ? $param['outpatientId'] : $param['createBy'];
            if ($outpatientId) {
                $outpatient = (new HospitalOutpatientModel())->findOutpatient($outpatientId, $field);
            } else {
                $outpatient = (new HospitalModel())->findConsumerHospitalIfo($userInfo['id'], $field);
            }
            if ( !empty($outpatient)) {
                $hospitalName      = $outpatient['hospitalName'];
                $outpatientName    = $outpatient['outpatientName'];
                $outpatientAddress = $outpatient['address'];
            }
            $array = [
                'first'    => "请准时前往医院复诊",
                'keyword1' => CommonUtil::hideFirstWord($userInfo['real_name']),
                'keyword2' => "以医院实体卡为准",
                'keyword3' => $hospitalName . $outpatientName . $outpatientAddress,
                'keyword4' => $outpatientName . '医生',
                'keyword5' => $param['appointmentDate'],
                'remark'   => '请携带就诊卡及相关资料，准时前往科室就诊。'
            ];
            BaseUtil::sendInterventionInfo($array, $userInfo['openid'], 1, Constant::CONSUMER_VISIT_TEMPLATE, $userInfo['id']);
        }

        self::returnMsg();
    }

    /**
     * 方法描述 编辑随访记录
     *
     * @param Request $request
     * @author   zhd
     * @date 2021-01-07 15:01:30
     * @name time
     */
    public function editVisitByConsumer(Request $request)
    {

        $param    = $request->put();
        $userInfo = $request->userInfo;

        if (isset($param['month'])) {
            unset($param['month']);
        }

        $weiXin      = new Weixin();
        $checkResult = $weiXin->queryCommon('t_consumer_visit', ['id' => $param['visitId']], '*');
        // 不等于空表示该随访为患者自己发起的
        if ( !empty($checkResult) && $checkResult['create_by'] != '') {
            self::returnMsg(999, [], '您不可编辑医生发起的随访信息');
        }

        $validate = new ConsumerVisitValidate();
        // 校验 不合法添加信息
        if ( !$validate->scene('editVisitByConsumer')->check($param)) {

            self::returnMsg(4400, [], $validate->getError());
        }

        $now             = time();
        $appointmentDate = strtotime($param['appointmentDate']);
        if ($appointmentDate - $now < 0) {
            self::returnMsg(999, [], '当前日期不能预约');
        }

        if ($checkResult['op_status'] == 1 || $checkResult['is_delete'] == 1) {
            self::returnMsg(4400, [], '随访记录已删除!');
        }

        if (strtotime($checkResult['appointment_date']) != $appointmentDate) {

            self::checkConsumerVisitIsExist(
                $userInfo['id'],
                $param['appointmentDate'],
                $checkResult['rel_outpatient_id'],
                $userInfo['birthId']
            );
        }

        $param['visitType'] = 0;
        (new VisitService())->checkVisitLimit($checkResult['rel_outpatient_id'], $param['appointmentDate'], $param['visitType']);

        if ( !empty($param['appointmentTime'])) {
            $appointmentTime = $param['appointmentTime'];
        } else {
            $appointmentTime = (new VisitService())->switchTime($param['visitType']);
        }

        $weiXin->updateCommon('t_consumer_visit', ['id' => $param['visitId']],
            [
                'appointment_date' => $param['appointmentDate'],
                'remark'           => $param['remark'],
                'appointment_time' => $appointmentTime,
                'visit_type'       => $param['visitType'],
            ]
        );

        // 标识之前记录为业务删除状态
        $wxPushnoticebatchModel = new WxPushnoticebatchModel();
        $wxPushnoticebatchModel->update(['op_status' => 1, 'op_update_time' => date('Y-m-d H:i:s', time()),], ['visit_id' => $param['visitId']]);

        //妈妈端-随访推送 添加随访记录
        // $now = date('Y-m-d', time());
        //时间大小
        // $timeNum = DateUtil::strDateDiff($param['appointmentDate'], $now);
        // $pushnoticebatchModelArray = (new VisitService())->appointmentArray($timeNum, $param['appointmentDate']);

        // (new VisitService())->addPushNoticeBatch($pushnoticebatchModelArray, $param);
        // 检查该用户是否具有发送
        $permissions = (new PermissionsService())->getUserPermissions($userInfo['id']);
        if ($permissions['visit_remind'] == 1) {
//                $base = new BaseUtil();
//                $w = Constant::WEEK_ARRAY[date("w",strtotime($param['appointmentDate']))];
//                $appointment = $param['appointmentDate'] . ' ' . switchAmPm($param['visitType']) . ' ' . $w;
//                $base->pushVisitTemplate(
//                    $userInfo['id'],
//                    $userInfo['openid'],
//                    '',
//                    $appointment,
//                    $userInfo['real_name'],
//                    '',
//                    Constant::CONSUMER_VISIT_TEMPLATE
//                );

            $hospitalName      = '预约医院';
            $outpatientName    = '预约门诊';
            $outpatientAddress = '';
            $outpatientId      = !empty($checkResult['outpatient_id']) ? $checkResult['outpatient_id'] : $checkResult['rel_outpatient_id'];
            $field             = 'hospital.name hospitalName, outpatient.outpatient_name outpatientName, hospitalOutpatient.address';
            if ( !empty($outpatientId)) {
                $outpatient = (new HospitalOutpatientModel())->findOutpatient($outpatientId, $field);
            } else {
                $outpatient = (new HospitalModel())->findConsumerHospitalIfo($userInfo['id'], $field);
            }
            if ( !empty($outpatient)) {
                $hospitalName      = $outpatient['hospitalName'];
                $outpatientName    = $outpatient['outpatientName'];
                $outpatientAddress = $outpatient['address'];
            }
            $array = [
                'first'    => "你的复诊预约信息已更改",
                'keyword1' => CommonUtil::hideFirstWord($userInfo['real_name']),
                'keyword2' => "以医院实体卡为准",
                'keyword3' => $hospitalName . $outpatientName . $outpatientAddress,
                'keyword4' => $outpatientName . '医生',
                'keyword5' => $param['appointmentDate'],
                'remark'   => '请携带就诊卡及相关资料，准时前往科室就诊。'
            ];
            BaseUtil::sendInterventionInfo($array, $userInfo['openid'], 1, Constant::CONSUMER_VISIT_TEMPLATE, $userInfo['id']);
        }

        self::returnMsg();
    }

    /**
     * 方法描述 : 随访预约列表未来
     *
     * @param Request $request
     * @return void
     * @throws DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     * @author   zhd
     * @datetime 2021-01-07 17:33:30
     */
    public function getVisitFuture(Request $request)
    {

        $pages    = $request->param('page', 1);
        $pageSize = $request->param('pageSize', 10);

        $userInfo = $request->userInfo;

        $consumerVisitModel = new ConsumerVisitModel();
        $result             = $consumerVisitModel->getVisitList(
            $userInfo['id'],
            1,
            $pageSize,
            $pages,
            'asc',
            $userInfo['birthId']
        );

        self::returnMsg(200, $result);
    }

    /**
     * 方法描述 : 随访预约列表历史
     *
     * @param Request $request
     * @return void
     * @throws DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     * @author   zhd
     * @datetime 2021-01-07 17:33:30
     */
    public function getVisitHistory(Request $request)
    {

        $pages    = $request->param('page', 1);
        $pageSize = $request->param('pageSize', 10);

        $userInfo = $request->userInfo;

        $consumerVisitModel = new ConsumerVisitModel();
        $result             = $consumerVisitModel->getVisitList(
            $userInfo['id'],
            2,
            $pageSize,
            $pages,
            'desc',
            $userInfo['birthId']
        );

        self::returnMsg(200, $result);
    }

    /**
     * 方法描述 删除随访
     *
     * @param $request
     * @name time
     * @author   zhd
     * @date 2021-01-12 13:44:30
     */
    public function delVisit(Request $request)
    {

        $visitId = $request->put("visitId", '');

        $userInfo = $request->userInfo;

        if ($visitId == '') {
            self::returnMsg(4400);
        }

        $weiXin    = new Weixin();
        $visitInfo = $weiXin->queryCommon('t_consumer_visit', ['id' => $visitId], '*');
        if (empty($visitInfo)) {
            self::returnMsg(4400, [], '随访信息不存在');
        }

        if ($visitInfo['is_delete'] == 1) {
            self::returnMsg(4400, [], '随访记录已删除!');
        }

        if ($visitInfo['create_by'] != NULL) {
            self::returnMsg(5010);
        }

        $weiXin->updateCommon('t_consumer_visit', ['id' => $visitId], ['op_status' => 1, 'op_update_time' => date('Y-m-d H:i:s', time())]);

        $hospitalName = '预约医院为准';
        $outpatientId = !empty($visitInfo['outpatient_id']) ? $visitInfo['outpatient_id'] : $visitInfo['rel_outpatient_id'];
        $field        = 'hospital.name hospitalName';
        if ( !empty($outpatientId)) {
            $outpatient = (new HospitalOutpatientModel())->findOutpatient($outpatientId, $field);
        } else {
            $outpatient = (new HospitalModel())->findConsumerHospitalIfo($userInfo['id'], $field);
        }
        if ( !empty($outpatient)) $hospitalName = $outpatient['hospitalName'];
        $array = [
            'first'    => "预约已成功取消",
            'keyword1' => CommonUtil::hideFirstWord($userInfo['real_name']),
            'keyword2' => CommonUtil::hideMobile($userInfo['mobile']),
            'keyword3' => $hospitalName,
            'keyword4' => $visitInfo['appointment_date'],
            'keyword5' => date('Y-m-d H:i'),
            'remark'   => '你的预约已取消，如有就诊需求请再次发起。'
        ];
        BaseUtil::sendInterventionInfo($array, $userInfo['openid'], 1, Constant::CANCEL_VISIT_TEMPLATE, $visitInfo['consumer_id']);

        $pushModel = new WxPushnoticebatchModel();
        $pushModel->update(['op_status' => 1, 'op_update_time' => date('Y-m-d H:i:s', time()),], ['visit_id' => $visitId]);

        self::returnMsg();
    }

    /**
     * 方法描述 获取扫码的医院列表
     *
     * @param Request
     * @name time
     * @author   zhd
     * @date 2021-01-12 14:30:30
     */
    public function getScanHospitalList(Request $request)
    {

        $userInfo = $request->userInfo;

        $visitModel   = new VisitModel();
        $hospitalList = $visitModel->getScanHospitalList($userInfo['id']);

        if ( !empty($hospitalList)) {
            $temp = [];
            foreach ($hospitalList as $item => $value) {
                if ( !isset($temp[$value['hospitalName']])) {
                    $temp[$value['hospitalName']] = [
                        'hospitalId'     => $value['hospitalId'],
                        'hospitalName'   => $value['hospitalName'],
                        'outpatientList' => []
                    ];
                }

                array_push($temp[$value['hospitalName']]['outpatientList'], ['createBy' => $value['createBy'], 'outpatientName' => $value['outpatientName']]);
            }

            self::returnMsg(200, restore_array($temp));
        }

        self::returnMsg(200, $hospitalList);
    }

    /**
     * 方法描述 查询某天预约的人数
     *
     * @param
     * @name time
     * @author   zhd
     * @date 2021-01-13 13:46:30
     */
    public function getVisitNum(Request $request)
    {

        $relOutpatient = $request->get('createBy', '');
        $date          = $request->get('appointmentDate', date('Y-m-d', time()));

        if ($relOutpatient == '') {
            self::returnMsg(4400);
        }
        $userInfo = $request->userInfo;

        // 查询随访预约信息
        $result = (new VisitService())->getVisitNum($relOutpatient, $date);

        self::returnMsg(200, $result);
    }

    public function getVisitLimitInfo(Request $request)
    {
        $outpatientId = $request->param('createBy', 0);
        if (empty($outpatientId)) {
            $userInfo = $request->userInfo;
            $outpatientId = (new HospitalModel())->findConsumerHospitalIfo($userInfo['id'], 'hospitalOutpatient.id');
        }

        $weiXin = new Weixin();
        $result = $weiXin->queryCommon('t_visit_limit', ['hospital_outpatient_id' => $outpatientId, 'is_delete' => 0, 'is_open' => 0], 'is_open isOpen, num, limit_day limitDay, remark_tip remarkTip');

        self::returnMsg(200, $result);
    }

    /**
     * 方法描述 查询用户历史随访数量
     *
     * @param Request $request
     * @author   zhd
     * @date     2020-06-16 20:52:30
     * @name          time
     */
    public function queryHistoryVisitNum(Request $request)
    {

        $userInfo = $request->userInfo;

        // 查询本用户就诊和预约数量
        $consumerVisitModel = new \app\doctor\model\ConsumerVisitModel();
        $where              = [
            ['consumer_id', '=', $userInfo['id']],
            ['delivery_id', '=', $userInfo['birthId']],
            ['is_delete', '=', 0],
            ['op_status', '=', 0],
        ];
        // 总数量
        $total = $consumerVisitModel->countHistoryTotal($where);

        $where1 = ['consumer_id' => $userInfo['id'], 'delivery_id' => $userInfo['birthId'],
                   'is_delete'   => 0, 'op_status' => 0, 'is_sign' => 1
        ];
        // 就诊数量
        $bloodSugarModel = new BloodSugarModel();
        $seeNum          = $bloodSugarModel->selectCommon('t_consumer_visit', $where1, 'count(1) as countNum');

        self::returnMsg(200, ['total' => $total, 'seeNum' => $seeNum[0]['countNum']]);
    }

    private function checkConsumerVisitIsExist($consumerId, $appointmentDate, $outpatientId, $birthId = '')
    {
        $weiXin = new Weixin();
        if ( !is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);
        $count = $weiXin->countCommon('t_consumer_visit',
            [
                "appointment_date"  => $appointmentDate,
                "consumer_id"       => $consumerId,
                "delivery_id"       => $birthId,
                "is_delete"         => 0,
                "op_status"         => 0,
                "rel_outpatient_id" => $outpatientId,
            ]
        );

        if ($count == 1) {

            self::returnMsg(999, [], '不能重复预约！');
        }
    }

    /**
     * 方法描述 查询节假日列表
     *
     * @param
     * @name time
     * @author   zhd
     * @date 2021-02-02
     */
    public function getHolidayList(Request $request)
    {

        $userInfo = $request->userInfo;

        $bloodSugarModel = new BloodSugarModel();
        $where           = [
            ['date', '>=', date('Y') . '-01-01'],
            ['date', '<=', date('Y') . '-12-31'],
            ['is_delete', '=', 0]
        ];
        $result          = $bloodSugarModel->selectCommon('t_holiday_list', $where, 'date, holiday_name holidayName, type');

        self::returnMsg(200, $result);
    }
}