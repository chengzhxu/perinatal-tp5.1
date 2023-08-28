<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    ConsumerVisitController.php
 * @author      rule.huang <rule.huang@doctopia.com.cn>
 * @datetime    2019/7/29 16:48
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\doctor\controller\v1;

use app\common\model\Weixin;
use app\common\model\WxConsumerInfoModel;
use app\common\service\DoctorOperationService;
use app\common\service\EventService;
use app\common\service\MessageService;
use app\common\service\PermissionsService;
use app\common\service\VisitService;
use app\consumer\model\BloodSugarModel;
use app\doctor\model\ConsumerVisitModel;
use app\doctor\model\InterventionModel;
use app\doctor\model\VisitModel;
use app\doctor\model\VisitRecordModel;
use app\doctor\model\WxDoctorInfoModel;
use app\doctor\model\WxPushnoticebatchModel;
use app\doctor\validate\ConsumerVisitValidate;
use app\utils\BaseUtil;
use app\utils\CommonUtil;
use app\utils\Constant;
use app\utils\DateUtil;
use app\utils\RemarkUtil;
use app\utils\SendSmsUtil;
use think\Db;
use think\db\exception\DataNotFoundException;
use think\Request;
use think\response\Json;

/**
 * Class ConsumerVisitController
 *
 * @datetime    2019/7/29 16:49
 * @description : 随访记录
 * @package     app\doctor\controller\v1
 */
class VisitController extends UserInfoController
{

    /**
     * 方法描述 : 随访历史记录表
     *
     * @param Request $request : 请求参数
     * @return void
     * @throws DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     * @throws \think\Exception
     * @author   rule
     * @datetime 2019/7/30 17:49
     */
    public function getVisitCalendar(Request $request)
    {
        $consumerId = $request->param('consumerId');
        $month      = $request->param('month');
        if ( !isset($consumerId)) {

            self::returnMsg(999, [], "患者信息不存在");
        }

        $createBy = $this->userInfo['id'];

        $id = $request->param('id');
        if (isset($id)) {
            $check = ConsumerVisitModel::where('id', $id)->find();
            if ($check['is_delete'] == 1 || $check['op_status'] == 1) {

                self::returnMsg(111, [], '随访预约已删除');
            }

            $date = strtotime($check['appointment_date']);
        } else {
            if (isset($month)) {

                $date = strtotime($month);
            } else {
                $date = time();
            }
        }

        $date               = date('Y-m', $date);
        $consumerVisitModel = new ConsumerVisitModel();
        $result             = $consumerVisitModel->getVisitCalendar($createBy, $date, $this->userInfo['relOutpatientId']);

        $resMap = [];

        $resMap['consumerId'] = $consumerId;
        if ( !empty($check)) {
            $resMap['appointmentDate'] = $check['appointment_date'];
            $resMap['id']              = $check['id'];
            $resMap['remark']          = $check['remark'];
        }

        $resMap['calendar'] = $result;

        self::returnMsg(200, $resMap);
    }

    /**
     * 方法描述 : 随访历史记录
     *
     * @param Request $request
     * @return void
     * @throws DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     * @author   rule
     * @datetime 2019/7/30 13:34
     */
    public function getVisitHistory(Request $request)
    {
        $pages    = $request->param('page', 1);
        $pageSize = $request->param('pageSize', 10);

        $startTime = $request->param('startTime', '');
        $endTime   = $request->param('endTime', '');

        $consumerId = $request->param('consumerId');
        if ( !isset($consumerId)) {

            self::returnMsg(999, [], "患者信息不存在");
        }

        $map = [];
        if ($startTime != '') {
            $map[] = ['appointment_date', '>=', $startTime];
        }

        if ($endTime != '') {
            $map[] = ['appointment_date', '<=', $endTime];
        }

        $birthId = $request->param('deliveryId', '');
        if ( !is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);
        $map[] = ['delivery_id', '=', $birthId];

        $consumerVisitModel = new ConsumerVisitModel();
        $result             = $consumerVisitModel->getVisitHistory(
            $consumerId,
            2,
            $pageSize,
            $pages,
            "desc",
            $this->userInfo['relOutpatientId'],
            $map
        );

        self::returnMsg(200, $result);
    }

    /**
     * 方法描述 : 随访预约
     *
     * @param Request $request
     * @return void
     * @throws DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     * @author   rule
     * @datetime 2019/7/30 13:34
     */
    public function getVisitFuture(Request $request)
    {
        $pages    = $request->param('page', 1);
        $pageSize = $request->param('pageSize', 10);

        $consumerId = $request->param('consumerId');
        if ( !isset($consumerId)) {

            self::returnMsg(999, [], "患者信息不存在");
        }

        $birthId = $request->param('deliveryId', '');
        if ( !is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);
        $map = ['delivery_id' => $birthId];

        $consumerVisitModel = new ConsumerVisitModel();
        $result             = $consumerVisitModel->getVisitHistory(
            $consumerId,
            1,
            $pageSize,
            $pages,
            "asc",
            $this->userInfo['relOutpatientId'],
            $map
        );
        self::returnMsg(200, $result);
    }

    public function getConsumerVisitList(Request $request)
    {
        $pages    = $request->param('page', 1);
        $pageSize = $request->param('pageSize', 10);

        $consumerId = $request->param('consumerId');
        if ( !isset($consumerId)) {

            self::returnMsg(999, [], "患者信息不存在");
        }

        $birthId = $request->param('deliveryId', '');
        if ( !is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);

        $map = ['delivery_id' => $birthId];

        $consumerVisitModel = new ConsumerVisitModel();
        $result             = $consumerVisitModel->getConsumerVisitList(
            $consumerId,
            $pageSize,
            $pages,
            "desc",
            $this->userInfo['relOutpatientId'],
            $map
        );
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
    public function queryUserHistoryVisitNum(Request $request)
    {

        $consumerId = $request->get("consumerId", '');
        $birthId    = $request->get('deliveryId', '');
        if ( !is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);

        if ($consumerId == '') {
            self::returnMsg(4400);
        }
        // 查询本用户就诊和预约数量
        $consumerVisitModel = new ConsumerVisitModel();
        $where              = [
            ['consumer_id', '=', $consumerId],
            ['delivery_id', '=', $birthId],
            ['rel_outpatient_id', '=', $this->userInfo['relOutpatientId']],
            ['is_delete', '=', 0],
            ['op_status', '=', 0],
        ];
        // 总数量
        $total = $consumerVisitModel->countHistoryTotal($where);

        $where1 = ['consumer_id'       => $consumerId, 'delivery_id' => $birthId,
                   'rel_outpatient_id' => $this->userInfo['relOutpatientId'], 'is_delete' => 0, 'op_status' => 0, 'is_sign' => 1
        ];
        // 就诊数量
        $bloodSugarModel = new BloodSugarModel();
        $seeNum          = $bloodSugarModel->selectCommon('t_consumer_visit', $where1, 'count(1) as countNum');

        self::returnMsg(200, ['total' => $total, 'seeNum' => $seeNum[0]['countNum']]);
    }

    public function queryUserAllVisitNum(Request $request)
    {

        $consumerId = $request->get("consumerId", '');
        $birthId    = $request->get('deliveryId', '');

        if ($consumerId == '') {
            self::returnMsg(4400);
        }
        if ( !is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);
        // 查询本用户就诊和预约数量
        $consumerVisitModel = new ConsumerVisitModel();
        $where              = [
            ['consumer_id', '=', $consumerId],
            ['delivery_id', '=', $birthId],
            ['rel_outpatient_id', '=', $this->userInfo['relOutpatientId']],
            ['is_delete', '=', 0],
            ['op_status', '=', 0],
        ];
        // 总数量
        $total = $consumerVisitModel->countAllVisitTotal($where);

        $where1 = ['consumer_id'       => $consumerId, 'delivery_id' => $birthId,
                   'rel_outpatient_id' => $this->userInfo['relOutpatientId'], 'is_delete' => 0, 'op_status' => 0, 'is_sign' => 1
        ];
        // 就诊数量
        $bloodSugarModel = new BloodSugarModel();
        $seeNum          = $bloodSugarModel->selectCommon('t_consumer_visit', $where1, 'count(1) as countNum');

        self::returnMsg(200, ['total' => $total, 'seeNum' => $seeNum[0]['countNum']]);
    }

    /**
     * 方法描述 : 医生添加随访记录
     * 1. 预约前7天推送通知；（以预约时间倒推）
     * 2. 预约前3天推送通知；
     * 3. 预约前1天推送通知
     *
     * @param Request $request : 请求参数
     * @return Json
     * @throws \think\Exception
     * @author   rule
     * @datetime 2019/7/30 13:35
     *
     */
    public function addVisit(Request $request)
    {
        if ($request->contentType() !== 'application/json') {
            self::returnMsg(406, [], ' The Content-Type is not app/json');
        }
        $input = json_decode($request->getContent(), TRUE);

        $input['createBy'] = $this->userInfo['id'];

        //        $input['createBy'] = 1;
        if (isset($input['month'])) {
            unset($input['month']);
        }

        $validate = new ConsumerVisitValidate();
        // 校验 不合法添加信息
        if ( !$validate->scene('addVisit')->check($input)) {

            self::returnMsg(4400, [], $validate->getError());
        } else {
            $now             = time();
            $appointmentDate = strtotime($input['appointmentDate']);
            if ($appointmentDate - $now < 0) {
                self::returnMsg(999, [], '当前日期不能预约');
                //                $strTime = date('Y-m-d', time());
                //                if($strTime == $input['appointmentDate']) {
                //
                //                    self::returnMsg(999, [], '当前日期不能预约');
                //                } else {
                //
                //                    self::returnMsg(999, [], '预约时间选择错误');
                //                }
            }

            $input['visitType'] = 0;
            (new VisitService())->checkVisitLimit($this->userInfo['relOutpatientId'], $input['appointmentDate'], $input['visitType']);

            //驼峰转下划线
            $param                   = CommonUtil::camelCaseToLine($input);
            $birthId                 = (isset($param['deliveryId']) && is_numeric($param['deliveryId']))
                ? $param['deliveryId'] : findConsumerLastDeliveryId($param['consumer_id']);
            $param['operate_remark'] = '添加随访记录';
            // 门诊
            $param['rel_outpatient_id'] = $this->userInfo['relOutpatientId'];
            $param['outpatient_id']     = $this->userInfo['relOutpatientId'];
            $param['delivery_id']       = $birthId;

            $intervention = new InterventionModel();
            $consumerInfo = $intervention->selectConsumerInfo($param['consumer_id']);
            if (empty($consumerInfo) || $consumerInfo == NULL) {
                self::returnMsg(5601);
            }
            $consumerVisitModel = new ConsumerVisitModel();
            self::checkConsumerVisitIsExist(
                $param['consumer_id'],
                $input['createBy'],
                $param['appointment_date'],
                $param['rel_outpatient_id'],
                $birthId
            );
            $param['is_sign'] = 0;

            if ( !empty($input['appointmentTime'])) {
                $param['appointment_time'] = $input['appointmentTime'];
            } else {
                $param['appointment_time'] = (new VisitService())->switchTime($input['visitType']);
            }
            $result = $consumerVisitModel->insertGetId($param);

            // 插入医生操作记录
            DoctorOperationService::doctorOperation($consumerInfo, $this->userInfo['id'], 'visit', $input['remark'], $this->userInfo['relOutpatientId'], 2, $result);

            //妈妈端-随访推送 添加随访记录
            //$now = date('Y-m-d', time());
            //时间大小
            //$timeNum = DateUtil::strDateDiff($input['appointmentDate'], $now);

            //$pushNoticeBatchModelArray = (new VisitService())->appointmentArray($timeNum, $input['appointmentDate']);

            //$param['id']      = $result;
            //$param['visitId'] = $result;
            //$openid, $content, $userType = 0
            //            self::sendVisitContent(
            //                $input['createBy'],
            //                $input['consumerId'],
            //                $input['appointmentDate'],
            //                $this->userInfo['real_name']
            //            );
            // 随访通知添加
            //(new VisitService())->addPushNoticeBatch($pushNoticeBatchModelArray, $param);

            // 检查该用户是否具有发送
            $permissions = (new PermissionsService())->getUserPermissions($param['consumer_id']);
            if ($permissions['visit_remind'] == 1) {
                $base       = new BaseUtil();
                $wxUserInfo = self::getCustomerInfo($input['consumerId']);
                if ( !empty($wxUserInfo)) {
//                    $w = Constant::WEEK_ARRAY[date("w",strtotime($input['appointmentDate']))];
//                    $appointment = $input['appointmentDate'] . ' ' . switchAmPm($input['visitType']) . ' ' . $w;
//                    $base->pushVisitTemplate(
//                        $input['consumerId'],
//                        $wxUserInfo['openid'],
//                        $this->userInfo['real_name'],
//                        $appointment,
//                        $wxUserInfo['real_name'],
//                        $input['remark']
//                    );

                    if ( !empty($this->userInfo['relOutpatientAddress'])) {
                        $address = $this->userInfo['relOutpatientAddress'];
                    } else {
                        $hoWhere     = [
                            'id'        => $this->userInfo['relOutpatientId'],
                            'is_delete' => 0,
                            'op_status' => 0
                        ];
                        $hospitalOut = (new Weixin())->queryCommon('t_hospital_outpatient', $hoWhere, 'address');
                        $address     = !empty($hospitalOut) ? $hospitalOut['address'] : '';
                    }
                    $array = [
                        'first'    => "请准时前往医院复诊",
                        'keyword1' => CommonUtil::hideFirstWord($wxUserInfo['real_name']),
                        'keyword2' => "以医院实体卡为准",
                        'keyword3' => $this->userInfo['hospitalName'] . $this->userInfo['outpatientName'] . $address,
                        'keyword4' => $this->userInfo['outpatientName'] . '医生',
                        'keyword5' => $input['appointmentDate'],
                        'remark'   => $input['remark'] ? $input['remark'] : '请携带就诊卡及相关资料，准时前往科室就诊。'
                    ];
                    BaseUtil::sendInterventionInfo($array, $wxUserInfo['openid'], 1, Constant::CONSUMER_VISIT_TEMPLATE, $input['consumerId']);

                }
            }

            if ($result >= 1) {

                self::returnMsg(200, [], '添加随访记录成功');
            } else {

                self::returnMsg(111, [], $validate->getError());
            }
        }
    }

    /**
     * 方法描述 : 医生编辑随访记录
     * 1. 预约前7天推送通知；（以预约时间倒推）
     * 2. 预约前3天推送通知；
     * 3. 预约前1天推送通知
     *
     * @param Request $request : 请求参数
     * @return Json
     * @throws \think\Exception
     * @author   rule
     * @datetime 2019/7/30 13:35
     *
     */
    public function editVisit(Request $request)
    {
        if ($request->contentType() !== 'application/json') {
            self::returnMsg(406, [], ' The Content-Type is not app/json');
        }
        $input = json_decode($request->getContent(), TRUE);

        $input['createBy'] = $this->userInfo['id'];

        if (isset($input['month'])) {
            unset($input['month']);
        }

        if (isset($input['visitId'])) {
            $input['id'] = $input['visitId'];
            unset($input['visitId']);
        }

        $weiXin      = new Weixin();
        $checkResult = $weiXin->queryCommon('t_consumer_visit', ['id' => $input['id']], '*');
        if ($checkResult['create_by'] != $input['createBy']) {
            self::returnMsg(999, [], '该医生没有编辑权限！');
        }

        $birthId = (isset($input['deliveryId']) && is_numeric($input['deliveryId']))
            ? $input['deliveryId'] : findConsumerLastDeliveryId($input['consumerId']);

        $validate = new ConsumerVisitValidate();
        // 校验 不合法添加信息
        if ( !$validate->scene('editVisit')->check($input)) {

            self::returnMsg(4400, [], $validate->getError());
        } else {
            $now             = time();
            $appointmentDate = strtotime($input['appointmentDate']);
            if ($appointmentDate - $now < 0) {

                self::returnMsg(999, [], '当前日期不能预约');
            }

            if ($checkResult['op_status'] == 1 || $checkResult['is_delete'] == 1) {

                self::returnMsg(4400, [], '随访记录已删除!');
            }

            $intervention = new InterventionModel();
            $consumerInfo = $intervention->selectConsumerInfo($checkResult['consumer_id']);
            if (empty($consumerInfo) || $consumerInfo == NULL) {
                self::returnMsg(5601);
            }

            if (strtotime($checkResult['appointment_date']) != $appointmentDate) {

                self::checkConsumerVisitIsExist(
                    $input['consumerId'],
                    $input['createBy'],
                    $input['appointmentDate'],
                    $this->userInfo['relOutpatientId'],
                    $birthId
                );
            }

            $input['visitType'] = 0;
            (new VisitService())->checkVisitLimit($this->userInfo['relOutpatientId'], $input['appointmentDate'], $input['visitType']);

            //驼峰转下划线
            $param                      = CommonUtil::camelCaseToLine($input);
            $param['operate_remark']    = '修改随访记录';
            $param['rel_outpatient_id'] = $this->userInfo['relOutpatientId'];
            $param['outpatient_id']     = $this->userInfo['relOutpatientId'];

            if ( !empty($input['appointmentTime'])) {
                $param['appointment_time'] = $input['appointmentTime'];
            } else {
                $param['appointment_time'] = (new VisitService())->switchTime($input['visitType']);
            }

            // 更新
            $consumerVisitModel = new ConsumerVisitModel();
            $result             = $consumerVisitModel->save($param, ['id' => $param['id']]);

            DoctorOperationService::deleteDoctorOperation($checkResult['consumer_id'], $param['id'], 'visit');
            // 插入医生操作记录
            DoctorOperationService::doctorOperation($consumerInfo, $this->userInfo['id'], 'visit', $input['remark'], $this->userInfo['relOutpatientId'], 2, $param['id']);

            // 标识之前记录为业务删除状态
            $wxPushnoticebatchModel = new WxPushnoticebatchModel();
            $wxPushnoticebatchModel->update(
                [
                    'op_status'      => 1,
                    'op_update_time' => date('Y-m-d H:i:s', time()),
                ],
                [
                    'visit_id' => $param['id'],
                ]
            );

            //妈妈端-随访推送 添加随访记录
            //$now = date('Y-m-d', time());
            //时间大小
            //$timeNum                   = DateUtil::strDateDiff($input['appointmentDate'], $now);
            //$pushnoticebatchModelArray = (new VisitService())->appointmentArray($timeNum, $input['appointmentDate']);

            //$param['visitId'] = $param['id'];
            //(new VisitService())->addPushNoticeBatch($pushnoticebatchModelArray, $param);

            $base       = new BaseUtil();
            $wxUserInfo = self::getCustomerInfo($input['consumerId']);
            if ( !empty($wxUserInfo)) {
//                    $w = Constant::WEEK_ARRAY[date("w",strtotime($input['appointmentDate']))];
//                    $appointment = $input['appointmentDate'] . ' ' . switchAmPm($input['visitType']) . ' ' . $w;
//                    $base->pushVisitTemplate(
//                        $input['consumerId'],
//                        $wxUserInfo['openid'],
//                        $this->userInfo['real_name'],
//                        $appointment,
//                        $wxUserInfo['real_name'],
//                        $input['remark']
//                    );

                if ( !empty($this->userInfo['relOutpatientAddress'])) {
                    $address = $this->userInfo['relOutpatientAddress'];
                } else {
                    $hoWhere     = [
                        'id'        => $this->userInfo['relOutpatientId'],
                        'is_delete' => 0,
                        'op_status' => 0
                    ];
                    $hospitalOut = (new Weixin())->queryCommon('t_hospital_outpatient', $hoWhere, 'address');
                    $address     = !empty($hospitalOut) ? $hospitalOut['address'] : '';
                }
                $array = [
                    'first'    => "你的复诊预约信息已更改",
                    'keyword1' => CommonUtil::hideFirstWord($wxUserInfo['real_name']),
                    'keyword2' => "以医院实体卡为准",
                    'keyword3' => $this->userInfo['hospitalName'] . $this->userInfo['outpatientName'] . $address,
                    'keyword4' => $this->userInfo['outpatientName'] . '医生',
                    'keyword5' => $input['appointmentDate'],
                    'remark'   => $input['remark'] ? $input['remark'] : '请携带就诊卡及相关资料，准时前往科室就诊。'
                ];
                BaseUtil::sendInterventionInfo($array, $wxUserInfo['openid'], 1, Constant::CONSUMER_VISIT_TEMPLATE, $input['consumerId']);
            }

            if ($result >= 1) {

                self::returnMsg(200, [], '修改随访记录成功');
            } else {

                self::returnMsg(111, [], $validate->getError());
            }
        }
    }

    /**
     * 获取指定日期的用户随访
     */
    public function getVisitsByDate(Request $request)
    {
        $consumerId = $request->get("consumerId", '');
        $birthId    = $request->get('deliveryId', '');
        $date       = $request->get('date', date('Y-m-d'));

        if ($consumerId == '') self::returnMsg(4400);
        if ( !is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);

        $where = [
            'consumer_id'       => $consumerId,
            'delivery_id'       => $birthId,
            'appointment_date'  => $date,
            'rel_outpatient_id' => $this->userInfo['relOutpatientId'],
            'is_delete'         => 0,
            'op_status'         => 0,
        ];
        $field = 'id, visit_type visitType, appointment_time appointmentTime';
        $list  = (new Weixin())->queryCommonsOrder('t_consumer_visit', $where, $field, 'visit_type, appointment_time');

        self::returnMsg(200, ['visitList' => $list]);
    }

    /**
     * 方法描述 : 删除随访
     *
     * @param $id : 请求参数 id
     * @return Json
     * @throws DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     * @throws \think\Exception
     * @author   rule
     * @datetime 2019/7/30 15:10
     */
    public function delete($id)
    {
        if (empty($id)) {

            self::returnMsg(4400);
        }

        $checkResult = db('t_consumer_visit')->where('id', $id)->find();
        if ($checkResult['create_by'] != NULL && $checkResult['create_by'] != $this->userInfo['id']) {
            self::returnMsg(999, [], '该医生没有删除权限！');
        }

        if ($checkResult['op_status'] == 1 || $checkResult['is_delete'] == 1) {
            self::returnMsg(4400, [], '随访记录已删除!');
        }

        $result = db('t_consumer_visit')->where('id', $id)->update(
            ['op_status' => 1, 'op_update_time' => date('Y-m-d H:i:s', time())]
        );

        $wxPushnoticebatchModel = new WxPushnoticebatchModel();
        $wxPushnoticebatchModel->update(
            [
                'op_status'      => 1,
                'op_update_time' => date('Y-m-d H:i:s', time()),
            ],
            [
                'visit_id' => $id,
            ]
        );
        DoctorOperationService::deleteDoctorOperation($checkResult['consumer_id'], $id, 'visit');
        if ($result == 1) {
            $wxUserInfo = self::getCustomerInfo($checkResult['consumer_id']);
            $array      = [
                'first'    => "预约已成功取消",
                'keyword1' => CommonUtil::hideFirstWord($wxUserInfo['real_name']),
                'keyword2' => CommonUtil::hideMobile($wxUserInfo['mobile']),
                'keyword3' => $this->userInfo['hospitalName'],
                'keyword4' => $checkResult['appointment_date'],
                'keyword5' => date('Y-m-d H:i'),
                'remark'   => '你的预约已取消，如有就诊需求请再次发起。'
            ];
            BaseUtil::sendInterventionInfo($array, $wxUserInfo['openid'], 1, Constant::CANCEL_VISIT_TEMPLATE, $checkResult['consumer_id']);

            self::returnMsg();
        } else {

            self::returnMsg(111);
        }
    }

    /**
     * 方法描述 : 发送通知
     *
     * @param $id : 医生id
     * @param $consumerId : 妈妈id
     * @throws DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     * @throws \think\Exception
     * @author   rule
     * @datetime 2019/8/15 18:31
     */
    private function sendVisitContent($id, $consumerId, $appointmentDate, $realName)
    {

        $doctorInfo = WxDoctorInfoModel::where(["id" => $id])->find();

        $wxConsumerInfoModel = new WxConsumerInfoModel();
        $consumerInfo        = $wxConsumerInfoModel->getOpenId($consumerId);

        if ( !empty($doctorInfo)) {

            subSendCustomMsg(
                $consumerInfo['openId'],
                sprintf("医生：%s,在：%s预约您随访，请抽空参加！", $realName, $appointmentDate),
                1
            );
        }
    }

    private function checkConsumerVisitIsExist($conusmerId, $docId, $appointmentDate, $outpatientId, $birthId = '')
    {

        if ( !is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($conusmerId);
        $result = ConsumerVisitModel::where(
            [
                "appointment_date"  => $appointmentDate,
                "consumer_id"       => $conusmerId,
                "delivery_id"       => $birthId,
                "create_by"         => $docId,
                "is_delete"         => 0,
                "op_status"         => 0,
                "rel_outpatient_id" => $outpatientId,
            ]
        )->find();

        if ( !empty($result)) {

            self::returnMsg(999, [], '不能重复预约！');
        }
    }

    /**
     * 方法描述 : 消费者信息
     *
     * @param $id
     * @return array|\PDOStatement|string|\think\Model|null
     * @throws DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     * @author   rule
     * @datetime 2019/8/29 19:55
     *
     */
    private function getCustomerInfo($id)
    {
        $res = Db::name("t_wx_user_info")
            ->alias("t")
            ->field("t.openid, t.unionid, t.nickname, t1.real_name, t1.mobile")
            ->join("t_wx_consumer_info t1", "t.id = t1.user_id", "inner")
            ->where("t.is_delete = 0 and t1.is_delete = 0")
            ->where(
                [
                    't1.id' => $id,
                ]
            )->find();

        return $res;
    }

    /**
     * 方法描述 : 随访管理 按天统计信息
     *
     * @param Request $request
     * @throws DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     * @author   rule
     * @datetime 2019/10/20 11:55
     */
    public function calendarByOutpatientId(Request $request)
    {
        $data = $request->get();

        $outpatientId = $this->userInfo['relOutpatientId'];
//        $outpatientId = 28;
        if ( !isset($data['dateTime'])) {
            $data['dateTime'] = date('Y-m');
        }

        $result = (new ConsumerVisitModel())->getVisitCalendarByOutpatientId($outpatientId, $data['dateTime']);

        self::returnMsg(200, $result);
    }

    /**
     * 方法描述 : 随访管理 按天查询随访信息
     *
     * @param Request $request
     * @throws \think\exception\DbException
     * @author   rule
     * @datetime 2019/10/20 13:55
     *
     */
    public function getConsumerVisitByDate(Request $request)
    {
        $data     = $request->get();
        $page     = $request->param('page', 1);
        $pageSize = $request->param('pageSize', 10);

        $startTime = $request->param('startTime', '');
        $endTime   = $request->param('endTime', '');
        $type      = $request->param('type', '');

        $search = $request->param('search', '');

        $outpatientId = $this->userInfo['relOutpatientId'];

//        $outpatientId = 28;
        if ( !isset($data['dateTime'])) {
            $data['dateTime'] = date('Y-m-d');
        }

        $where = '';
        if ($search != '') {
            $where = 'wxConsumer.real_name like "%' . $data['search'] . '%" or wxConsumer.registration_number like "%' . $data['search'] . '%"';
        }

        if ($where == '') {
            $where = ' 1 = 1 ';
        }

        if ($type != '') {
            $map = [];
            if ($startTime != '') {
                $map[] = ['t.appointment_date', '>=', $startTime];
            }

            if ($endTime != '') {
                $map[] = ['t.appointment_date', '<=', $endTime];
            }

            $result =
                (new ConsumerVisitModel())->getConsumerVisitByDateInterval(
                    $outpatientId,
                    $map,
                    $where,
                    $page,
                    $pageSize
                );
        } else {
            $result =
                (new ConsumerVisitModel())->getConsumerVisitByDate(
                    $outpatientId,
                    $data['dateTime'],
                    $where,
                    $page,
                    $pageSize
                );
        }
        if ( !empty($result)) {
            $array = $result->toArray();
            foreach ($array['data'] as $item => $value) {
                $array['data'][$item]['gestationalWeek'] = gestationalWeek($value['gestationalWeek']);
                $array['data'][$item]['age']             = birthday($value['birthDate']);
            }
            $array['page'] = [
                'page'      => isset($array['current_page']) ? $array['current_page'] : NULL,
                'pageSize'  => isset($array['per_page']) ? (int)$array['per_page'] : NULL,
                'total'     => isset($array['total']) ? $array['total'] : NULL,
                'totalPage' => isset($array['last_page']) ? $array['last_page'] : NULL,
            ];
            $result        = ['data' => $array['data'], 'page' => $array['page']];
        }

        self::returnMsg(200, $result);
    }

    /**
     * 方法描述 : 按月查询门诊总数信息
     *
     * @param Request $request
     * @throws \think\Exception
     * @author   rule
     * @datetime 2019/10/20 16:26
     *
     */
    public function countByMonth(Request $request)
    {
        $data         = $request->get();
        $outpatientId = $this->userInfo['relOutpatientId'];
//        $outpatientId = 28;
        if ( !isset($data['dateTime'])) {
            $data['dateTime'] = date('Y-m-d');
        }

        if ( !isset($data['type']) || $data['type'] == NULL) {
            self::returnMsg(4400);
        }

        $visitModel = new VisitModel();
        if ($data['type'] == 'month') {
            // 计算本月预约量
            $result['monthTotal'] = $visitModel->countNum($outpatientId, date("Y-m", strtotime($data['dateTime'])), '%Y-%m', []);
            // 计算本月就诊量
            $result['monthSignNum'] = $visitModel->countNum($outpatientId, date("Y-m", strtotime($data['dateTime'])), '%Y-%m', ['is_sign' => 1]);

            self::returnMsg(200, $result);
        }

        // 计算本月预约量
        $result['monthTotal'] = $visitModel->countNum($outpatientId, date("Y-m", strtotime($data['dateTime'])), '%Y-%m', []);
        // 计算本月就诊量
        $result['monthSignNum'] = $visitModel->countNum($outpatientId, date("Y-m", strtotime($data['dateTime'])), '%Y-%m', ['is_sign' => 1]);

        // 计算今日预约量
        $result['dayTotal'] = $visitModel->countNum($outpatientId, $data['dateTime'], '%Y-%m-%d', []);
        // 计算今日就诊量
        $result['daySignNum'] = $visitModel->countNum($outpatientId, $data['dateTime'], '%Y-%m-%d', ['is_sign' => 1]);

        $visitRecordModel          = new VisitRecordModel();
        $result['dayVisitNum']     = $visitRecordModel->countVisitNum($outpatientId, $data['dateTime']);    //今日复诊量
        $result['daySignVisitNum'] = $visitRecordModel->countUnVisitNum($outpatientId, $data['dateTime']);//今日预约到诊量

        self::returnMsg(200, $result);
    }

    /**
     * 方法描述 保存随访人数限制
     *
     * @param Request $request
     * @author   zhd
     * @date 2020-01-07 14:00:00
     * @name time
     */
    public function saveVisitListInfo(Request $request)
    {
        $param        = $request->post();
        $outpatientId = $this->userInfo['relOutpatientId'];

        if (empty($param['limitDay'])) {
            self::returnMsg(4400);
        }
        $data = ['num' => $param['num'],
            'limit_day' => $param['limitDay'],
            'remark_tip' => $param['remarkTip'],
            'hospital_outpatient_id' => $outpatientId];

        $weiXin = new Weixin();
        $count  = $weiXin->countCommon('t_visit_limit', ['hospital_outpatient_id' => $outpatientId, 'is_delete' => 0]);
        if ($count == 0) {
            $weiXin->insertCommon('t_visit_limit', $data);
        } else {
            $weiXin->updateCommon('t_visit_limit',
                ['hospital_outpatient_id' => $outpatientId, 'is_delete' => 0], $data);
        }

        self::returnMsg();
    }

    /**
     * 方法描述 开启/关闭随访人数限制
     *
     * @param Request $request
     * @author   zhd
     * @date 2021-01-13 14:28:30
     * @name time
     */
    public function openVisitLimit(Request $request)
    {
        $open = $request->post('isOpen', '');
        if ($open === '') {
            self::returnMsg(4400);
        }

        $weiXin = new Weixin();
        $data   = $weiXin->queryCommon('t_visit_limit', ['hospital_outpatient_id' => $this->userInfo['relOutpatientId'], 'is_delete' => 0], 'id');
        if (empty($data)) {
            $weiXin->insertCommon('t_visit_limit', ['hospital_outpatient_id' => $this->userInfo['relOutpatientId'], 'is_open' => $open]);
        } else {
            $weiXin->updateCommon('t_visit_limit', ['hospital_outpatient_id' => $this->userInfo['relOutpatientId']], ['is_open' => $open]);
        }

        self::returnMsg();
    }

    /**
     * 方法描述 获取随访限制信息
     *
     * @param $request
     * @name time
     * @author   zhd
     * @date 2021-01-15 15:15:30
     */
    public function getVisitLimitInfo(Request $request)
    {
        $weiXin = new Weixin();
        $result = $weiXin->queryCommon('t_visit_limit', ['hospital_outpatient_id' => $this->userInfo['relOutpatientId'], 'is_delete' => 0], 'is_open isOpen, num, limit_day limitDay, remark_tip remarkTip');

        self::returnMsg(200, $result);
    }

    /**
     * 获取打开的随访限制信息
     */
    public function getOpenVisitLimitInfo(Request $request)
    {
        $weiXin = new Weixin();
        $result = $weiXin->queryCommon('t_visit_limit', ['hospital_outpatient_id' => $this->userInfo['relOutpatientId'], 'is_delete' => 0, 'is_open' => 0], 'is_open isOpen, num, limit_day limitDay, remark_tip remarkTip');

        self::returnMsg(200, $result);
    }

    /**
     * 方法描述 查询某天预约的人数
     *
     * @param
     * @name time
     * @author   zhd
     * @date 2021-01-13 13:46:30
     */
    public function getVisitNumByDoctor(Request $request)
    {
        $date = $request->get('appointmentDate', date('Y-m-d', time()));

        $result = (new VisitService())->getVisitNum($this->userInfo['relOutpatientId'], $date);

        self::returnMsg(200, $result);
    }

    /**
     * 随访群发筛选项
     */
    public function fetchGroupOption(Request $request)
    {
        self::returnMsg(200, ['illnessGroup' => Constant::ILLNESS_GROUP]);
    }

    /**
     * 清空筛选项
     */
    public function clearGroupOption(Request $request)
    {
        $type = $request->param('type', 0);

        (new VisitService())->clearGroupOption($this->userInfo['id'], $type);

        self::returnMsg(200);
    }

    /**
     * 随访群发记录
     */
    public function fetchGroupList(Request $request)
    {
        $params               = $request->get();
        $params['hospitalId'] = $this->userInfo['hospitalId'];
        $params['doctorId']   = $this->userInfo['id'];

        $res = (new VisitService())->getGroupList($params);

        self::returnMsg(200, $res);
    }

    /**
     * 随访群发筛选
     */
    public function fetchGroupConsumer(Request $request)
    {
        $params = $request->post();

        $userCount = (new VisitService())->fetchGroupConsumer($params, $this->userInfo['hospitalId'], $this->userInfo['id']);

        self::returnMsg(200, ['userCount' => $userCount]);
    }

    /**
     * 追加随访群发用户
     */
    public function addGroupConsumer(Request $request)
    {
        $params = $request->post();

        $userCount = (new VisitService())->addGroupConsumer($params, $this->userInfo['id']);

        self::returnMsg(200, ['userCount' => $userCount]);
    }

    /**
     * 随访群发
     */
    public function sendGroup(Request $request)
    {
        $params = $request->post();

        $hospitalId   = $this->userInfo['hospitalId'];
        $hospitalName = $this->userInfo['hospitalName'];
        $outpatientName = $this->userInfo['outpatientName'];
        $doctorId     = $this->userInfo['id'];

        $result = (new VisitService())->sendVisitGroup($params, $hospitalId, $doctorId, $hospitalName, $outpatientName);

        self::returnMsg($result['code'], [], $result['msg']);
    }

    /**
     * 随访群发 - 再来一次
     */
    public function sendAgain(Request $request)
    {
        $id         = $request->param('id', 0);
        $hospitalId = $this->userInfo['hospitalId'];
        $doctorId   = $this->userInfo['id'];

        $result = (new VisitService())->sendAgain($id, $hospitalId, $doctorId);
        $data   = !empty($result['data']) ? $result['data'] : [];

        self::returnMsg($result['code'], $data, $result['msg']);
    }

}