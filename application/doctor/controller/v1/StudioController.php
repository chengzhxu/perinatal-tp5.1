<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * 工作室相关
 *
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2019/7/22 20:36
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\doctor\controller\v1;

use app\admin\model\DocInfoModel;
use app\admin\model\HospitalModel;
use app\common\model\LogGroupModel;
use app\common\model\LogHandleModel;
use app\common\model\Weixin;
use app\common\model\WxConsumerInfoModel;
use app\common\repo\LogGroupRepo;
use app\common\service\DeliveryService;
use app\common\service\EvaluationService;
use app\common\service\EventService;
use app\common\service\PermissionsService;
use app\common\service\ReportAnalyzeService;
use app\common\service\RiskScreeningService;
use app\common\service\StudioService;
use app\common\service\WeightService;
use app\consumer\model\BloodSugarModel;
use app\consumer\model\ConsumerPayLogModel;
use app\consumer\service\BirthService;
use app\consumer\service\ReportCollectService;
use app\doctor\model\BiochemicalModel;
use app\doctor\model\ClinicalModel;
use app\doctor\model\dict\HospitalControlDictItemModel;
use app\doctor\model\InterventionModel;
use app\doctor\model\StudioModel;
use app\doctor\model\VisitModel;
use app\doctor\model\WeightModel;
use app\doctor\repo\WxConsumerInfoRepo;
use app\doctor\service\HospitalControlDictItemService;
use app\test\model\TestModel;
use app\utils\BaseUtil;
use app\utils\CalculatUtil;
use app\utils\Constant;
use app\utils\RemarkUtil;
use think\Db;
use function Sodium\increment;
use think\Request;
use think\Validate;

class StudioController extends UserInfoController
{
    /**
     * 方法描述 => 查询工作室妈妈列表
     *
     * @param
     * @author   zhd
     * @date     2019-07-22 20:48:30
     */
    public function motherList()
    {

        if ($this->userInfo['verify_status'] != DocInfoModel::DOCTOR_STATUS_SUC) {
            self::returnMsg(4409);
        }
        $data = [
            'page' => input('page'),
            'pageSize' => input('pageSize'),
            'search' => input('search'),
            'type' => input('type'),
            'illness' => input('itemKey') == 'all' ? '' : input('illness'),
            'group' => input('dictKey') == 'all' ? '' : input('group'),
        ];

        $data['page'] = $data['page'] == NULL ? 1 : $data['page'];
        $data['pageSize'] = $data['pageSize'] == NULL ? 15 : $data['pageSize'];
        $data['type'] = $data['type'] == NULL ? 'myConsumer' : $data['type'];
        /** 默认attention_source 为医生id */

        $base = [];
        /** 组标签 */
        if ($data['group'] != NULL) {
            $base['consumerInfo.group_label'] = $data['group'];
            //$copy .= " and consumerInfo.group_label = '" . $data['group']."'";
        }
        /** 疾病标签 */
        if ($data['illness'] != NULL) {
            $base['illness.illness_label'] = $data['illness'];
            //$copy .= " and illness.illness_label = '" . $data['illness']."'";
        }
        /** 是否搜索框搜索 */
        $where = '';
        if ($data['search'] != NULL) {

            $where = 'consumerInfo.real_name like "%' . $data['search'] . '%" or consumerInfo.mobile like "%'
                . $data['search'] . '%" or consumerInfo.registration_number like "%' . $data['search'] . '%"';
        }

        $data['hospitalId'] = $this->userInfo['hospital_id'];
        $data['departmentId'] = $this->userInfo['department_id'];

        $studioModel = new StudioModel();
        $result = $studioModel->selectMotherList($data, $where, $base);
        //$page = $studioModel->countMotherList($data, $where, $base);

        $resArray = $result->toArray();
        $data = $resArray['data'];
        $page = [];
        if (!empty($data)) {
            foreach ($data as $item => $value) {
                if ($value['illnessLabel'] != NULL) {
                    $data[$item]['illnessLabelArray'] = explode(',', $value['illnessLabel']);
                } else {
                    $data[$item]['illnessLabelArray'] = [];
                }
                if ($value['birthDate'] != NULL) {
                    $data[$item]['age'] = birthday($value['birthDate'], '-');
                } else {
                    $data[$item]['age'] = NULL;
                }

                $data[$item]['regTime'] = date('Y-m-d', strtotime($value['regTime']));
                // 根据末次生理期算出孕周，预产期
                $gestationalWeek = gestationalWeek($value['lastMenstrual']);
                $data[$item]['gestationalWeek'] = $gestationalWeek;
            }
            $page = getPage($resArray['current_page'], $resArray['per_page'], $resArray['total']);
        }

        // 返回结果
        self::returnMsg(200, ['page' => $page, 'data' => $data]);
    }

    /**
     * 方法描述 => 查询工作室妈妈列表 pc
     *
     * @param
     * @author   zhd
     * @date     2020-09-14 20:48:30
     */
    public function motherListAdmin(Request $request)
    {
        if ($this->userInfo['verify_status'] != DocInfoModel::DOCTOR_STATUS_SUC) {
            self::returnMsg(4409);
        }
        $data = [
            'page' => input('page'),
            'pageSize' => input('pageSize'),
            'search' => input('search'),
            'type' => input('type'),
            'illness' => input('itemKey') == 'all' ? '' : input('illness'),
            'group' => input('dictKey') == 'all' ? '' : input('group'),
        ];

        $data['page'] = $data['page'] == NULL ? 1 : $data['page'];
        $data['pageSize'] = $data['pageSize'] == NULL ? 15 : $data['pageSize'];
        $data['type'] = $data['type'] == NULL ? 'myConsumer' : $data['type'];
        $isMobile = input('isMobile', 0);
        /** 默认attention_source 为医生id */

        $regTimeStart = $request->get("regTimeStart", '');
        $regTimeEnd = $request->get("regTimeEnd", '');
        $screeningType = $request->get("screeningType", '');
        $weightStatus = $request->get("weightStatus", '');
        $pregnancyState = $request->get("pregnancyState", '');
        $auditStatus = $request->get("auditStatus", '');
        $pregnancyPhase = $request->get("pregnancyPhase", '');

        $tagIds = $request->get("tagIds", '');
        $isVip = $request->get("isVip", '');

        $base = [];

        /** 疾病标签 */
        if ($data['illness'] != NULL) {
            $base[] = ['illness.illness_label', '=', $data['illness']];
            //$copy .= " and illness.illness_label = '" . $data['illness']."'";
        }

        if ($regTimeStart != '') {
            $base[] = ['consumerInfo.reg_time', '>=', $regTimeStart];
        }

        if ($regTimeEnd != '') {
            $base[] = ['consumerInfo.reg_time', '<=', $regTimeEnd];
        }

        if ($pregnancyState != '') {
            $base[] = ['consumerInfo.pregnancy_state', '=', $pregnancyState];
        }
        if ($auditStatus !== '') {
            $base[] = ['consumerInfo.is_audit', '=', $auditStatus];
        }

        $raw = '1 = 1 ';
        if ($screeningType != '') {
            switch ($screeningType) {
                case 1 :
                    $raw .= ' and res.id is not null ';
                    break;
                case 2 :
                    // $base[] = ['consumerInfo.is_evaluation', '=', 1];
                    $raw .= ' and ((consumerInfo.is_evaluation = 1) or (consumerInfo.is_evaluation = 0 and reject.id is not null))';
                    /** 组标签 */
                    if ($data['group'] != NULL) $base[] = ['consumerInfo.group_label', '=', $data['group']];
                    break;
                case 3 :
                    $raw .= ' and riskScreening.id is not null';
                    if ($data['group'] != NULL) $base[] = ['riskScreening.group_label', '=', $data['group']];
                    break;
            }
        }

        if ($weightStatus != '') {
            switch ($weightStatus) {
                case 1 :
                    $base[] = ['warning.weight_warning', '=', 1];
                    $raw .= ' and (warningPush.is_push = 0 or warningPush.is_push IS NULL)';
                    break;

                case 2 :
                    //$base[] = ['warning.weight_warning', '=', 1];
                    $raw .= ' and (warningPush.is_push = 1 or warningPush.is_push IS NOT NULL)';
                    break;

                case 3 :
                    $raw .= ' and (warningPush.is_push = 0 or warningPush.is_push IS NULL) and (warning.weight_warning = 0 or warning.weight_warning is null)';
                    break;
            }
        }

        //标签
        if ($tagIds) {
            $tagIdArr = explode(',', $tagIds);
            sort($tagIdArr);
            $tagIds = implode(',', $tagIdArr);
            $likeArr = [];
            foreach ($tagIdArr as $tagId) {
                $likeArr[] = '%' . $tagId;
            }
            $likeStr = implode(',', $likeArr);

            $sql = "SELECT consumer_id FROM (
                    SELECT consumer_id, GROUP_CONCAT(tag_id ORDER BY tag_id) tag_ids
                    FROM t_consumer_tags
                    WHERE tag_id in ({$tagIds})
                    GROUP BY consumer_id
                    ) t WHERE tag_ids LIKE '{$likeStr}'";

            $raw .= ' and consumerInfo.id in ( ' . $sql . ' ) ';

            $base[] = ['tags.is_effective', '=', 1];
        }
        //VIP
        $vipRes = (new ConsumerPayLogModel())->fetchHospitalVip($this->userInfo['hospital_id']);
        //是否付费用户
        if (is_numeric($isVip)) {
            if ($isVip == 1) {
                if (!$vipRes) {
                    $base[] = ['consumerInfo.id', '=', 0];
                } else {
                    $base[] = ['consumerInfo.id', 'in', $vipRes];
                }
            } else if ($isVip === 0 && $vipRes) {
                $base[] = ['consumerInfo.id', 'not in', $vipRes];
            }
        }

        if ($pregnancyPhase != '') {
            list($s, $e) = pregnancyPhase($pregnancyPhase);
            $base[] = ['consumerInfo.last_menstrual', '>', $s];
            $base[] = ['consumerInfo.last_menstrual', '<=', $e];
        }

        /** 是否搜索框搜索 */
        $where = '';
        if ($data['search'] != NULL) {

            $where = 'consumerInfo.real_name like "%' . $data['search'] . '%" or consumerInfo.registration_number like "%' . $data['search'] . '%"';
        }

        $data['hospitalId'] = $this->userInfo['hospital_id'];
        $data['departmentId'] = $this->userInfo['department_id'];
        $data['relOutpatientId'] = $this->userInfo['relOutpatientId'];

        $studioModel = new StudioModel();
        $result = $studioModel->selectMotherListAdmin($data, $where, $base, $raw, $isMobile);

        $total = $studioModel->countMotherListAdmin($data, $where, $base, $raw);
        $page = getPage($data['page'], $data['pageSize'], $total[0]['total']);

        $resArray = $result->toArray();
        $data = $resArray['data'];

        $model = new Weixin();
        if (!empty($data)) {
            $idList = [];
            $pregnantIdList = [];
            $birthService = new BirthService();
            foreach ($data as &$row) {
                if ($row['pregnancyState'] == Constant::PREGNANCY_STATE[1]) $pregnantIdList[] = $row['consumerId'];
                $weight = !empty($row['pregnancyWeight']) ? $row['pregnancyWeight'] : $row['nowWeight'];
                $bmi = '';
                if ($weight && floatval($row['height']) > 0) $bmi = CalculatUtil::bmi($row['height'], $weight);
                $row['bmi'] = $bmi;
                // 根据末次生理期算出孕周，预产期
                list($weeks, $days) = gestationalWeek($row['lastMenstrual'], '', FALSE);
                $row['gestationalWeek'] = $weeks . Constant::WEEK_DAY . $days . Constant::DAY;
                if ($row['pregnancyState'] == Constant::PREGNANCY_STATE[0]) {
                    $pregnancyStateStr = '非孕期';
                } else {
                    $pregnancyStateStr = pregnancyPhaseStr($weeks);
                }
                $row['pregnancyStateStr'] = $pregnancyStateStr;

                if ($row['groupLabel'] != '') {
                    $row['groupLabelString'] = Constant::GROUP_LIST[$row['groupLabel']];
                } else {
                    $row['groupLabelString'] = '';
                }
                $row['isScreening'] = $row['ffqId'] ? 1 : 0;

                array_push($idList, $row['consumerId']);
            }
            if (!$isMobile) {
                $visitNumRes = $studioModel->getVisitNumByConsumers($idList);
                $visitSignNumRes = $studioModel->getVisitSignNumByConsumers($idList);
                $screeningNumRes = $studioModel->getScreeningNumByConsumers($pregnantIdList);

                $deliveryRes = [];
                foreach ($idList as $cid) {
                    $deliveryRes[$cid] = findConsumerLastDeliveryId($cid);
                }

                $weightModel = new WeightModel();
                $pregnancyWeight = $weightModel->getPregnancyWeight($idList);
                $consumerWeight = $weightModel->getConsumerWeight($idList);
                $pregnancy = [];
                $weightArr = [];
                foreach ($pregnancyWeight as $item => $value) {
                    if ($value['deliveryId'] != $deliveryRes[$value['consumerId']]) continue;

                    $pregnancy[$value['consumerId']] = $value;
                }
                foreach ($consumerWeight as $item => $value) {
                    if ($value['deliveryId'] != $deliveryRes[$value['consumerId']]) continue;

                    $weightArr[$value['consumerId']] = $value;
                }

                $clinicalModel = new ClinicalModel();
                $clinicalList = $clinicalModel->selectClinical($idList);
                $clinical = [];
                foreach ($clinicalList as $item => $value) {
                    if ($value['deliveryId'] != $deliveryRes[$value['consumerId']]) continue;

                    if (isset($clinical[$value['consumerId']])) {
                        array_push($clinical[$value['consumerId']], $value['clinicalTag']);
                    } else {
                        $clinical[$value['consumerId']] = [];
                        array_push($clinical[$value['consumerId']], $value['clinicalTag']);
                    }
                }

                foreach ($data as $item => $value) {
                    $data[$item]['clinicalList'] = [];
                    /*if ($value['illnessLabel'] != null) {
                        $data[$item]['illnessLabelArray'] = explode(',', $value['illnessLabel']);
                    } else {
                        $data[$item]['illnessLabelArray'] = [];
                    }*/
                    if ($value['birthDate'] != NULL) {
                        $data[$item]['age'] = birthday($value['birthDate'], '-');
                    } else {
                        $data[$item]['age'] = NULL;
                    }

                    $data[$item]['regTime'] = date('Y-m-d', strtotime($value['regTime']));

                    if (isset($weightArr[$value['consumerId']])) {
                        if ($value['pregnancyState'] == Constant::PREGNANCY_STATE[0]) {
                            $data[$item]['weightWarningString'] = "";
                        } else if (empty($pregnancy[$value['consumerId']]['weightChange'])) {
                            $data[$item]['weightWarningString'] = Constant::NO_WEEK_WEIGHT;
                        }
                    } else {
                        $data[$item]['weightWarningString'] = Constant::NO_WEIGHT;
                    }

                    if (isset($clinical[$value['consumerId']])) {
                        $data[$item]['clinicalList'] = $clinical[$value['consumerId']];
                    }

                    $data[$item]['isVip'] = in_array($value['consumerId'], $vipRes) ? 1 : 0;

                    $data[$item]['visitNum'] = isset($visitNumRes[$value['consumerId']]) ? $visitNumRes[$value['consumerId']] : 0;
                    $data[$item]['visitSignNum'] = isset($visitSignNumRes[$value['consumerId']]) ? $visitSignNumRes[$value['consumerId']] : 0;
                    $data[$item]['screeningNum'] = isset($screeningNumRes[$value['consumerId']]) ? $screeningNumRes[$value['consumerId']] : 0;

                    $birthService->initConsumerBirth($value['consumerId'], $value['pregnancyState'], $value['lastMenstrual'], $model);
                }
            }
        }

        //医院付费患者版
        $ttzCount = config('app.hospital_consumer_combo_min_ttz');      //下限阈值
        if (!$ttzCount) $ttzCount = 30;
        $comboWhere = ['hospital_id' => $this->userInfo['hospital_id'], 'is_enable' => 1];
        $combo = $model->queryCommon('t_pay_hospital_consumer_combo',
            $comboWhere,
            'total_count, use_count');

        $isConsumerComboTtz = 0;            //是否达到阈值
        $consumerComboTtzCount = 0;            //剩余有效数量
        if ($combo) {
            $ttzNum = intval($combo['total_count']) - intval($combo['use_count']);
            if ($ttzNum <= $ttzCount) {
                $isConsumerComboTtz = 1;
                $consumerComboTtzCount = $ttzNum >= 0 ? $ttzNum : 0;
            }
        }

        $hospitalConsumerComboRes = [
            'isConsumerComboTtz' => $isConsumerComboTtz,
            'consumerComboTtzCount' => $consumerComboTtzCount
        ];

        //（筛查/工具）模块权限控制
        $isDictControl = 0;
        if ((new HospitalControlDictItemModel())->fetchRow(['hospital_id' => $this->userInfo['hospital_id']])) {
            $isDictControl = 1;
        }

        // 返回结果
        $result = [
            'page' => $page,
            'data' => $data,
            'hospitalConsumerComboRes' => $hospitalConsumerComboRes,
            'isDictControl' => $isDictControl
        ];

        self::returnMsg(200, $result);
    }

    public function patientListAdmin(Request $request)
    {
        if ($this->userInfo['verify_status'] != DocInfoModel::DOCTOR_STATUS_SUC) {
            self::returnMsg(4409);
        }
        $data = [
            'page' => input('page', 1),
            'pageSize' => input('pageSize', 15),
            'search' => input('search'),
            'group' => input('dictKey') == 'all' ? '' : input('group'),
            'bloodSugarStatus' => input('bloodSugarState', ''),
            'screeningType' => input('screeningType', ''),
            'isVip' => input('isVip', ''),
            'weightStatus' => input('weightState', ''),
        ];
        $regTimeStart = $request->get("regTimeStart", '');
        $regTimeEnd = $request->get("regTimeEnd", '');
        $pregnancyState = $request->get("pregnancyState", '');
        $pregnancyPhase = $request->get("pregnancyPhase", '');

        $tagIds = $request->get("tagIds", '');

        $base = [];

        if ($regTimeStart != '') {
            $base[] = ['consumerInfo.reg_time', '>=', $regTimeStart];
        }
        if ($regTimeEnd != '') {
            $base[] = ['consumerInfo.reg_time', '<=', $regTimeEnd];
        }
        if ($pregnancyState != '') {
            $base[] = ['consumerInfo.pregnancy_state', '=', $pregnancyState];
        }

        $raw = '1 = 1 ';
        if ($data['screeningType'] != '') {
            switch ($data['screeningType']) {
                case 1 :
                    $raw .= ' and res.id is not null ';
                    break;
                case 2 :
                    // $base[] = ['consumerInfo.is_evaluation', '=', 1];
                    $raw .= ' and ((consumerInfo.is_evaluation = 1) or (consumerInfo.is_evaluation = 0 and reject.id is not null))';
                    /** 组标签 */
                    if ($data['group'] != NULL) $base[] = ['consumerInfo.group_label', '=', $data['group']];
                    break;
                case 3 :
                    $raw .= ' and riskScreening.id is not null';
                    if ($data['group'] != NULL) $base[] = ['riskScreening.group_label', '=', $data['group']];
                    break;
            }
        }

        if ($data['weightStatus'] != '') {
            if ($data['weightStatus'] == 1) {
                //从未记录
                $raw .= ' and weight.id is null ';
            } else if ($data['weightStatus'] == 2) {
                //本周未记录
                $raw .= ' and weight.id is not null and pweight.id is null AND delivery.is_born = 0 ';
            }
        }
        if ($data['bloodSugarStatus'] != '') {
            if ($data['bloodSugarStatus'] == 1) {
                $raw .= ' AND bloodRes.id is NULL AND gbind.record_time is NULL AND fingertip.id is NULL ';
            } else if ($data['bloodSugarStatus'] == 2) {
                // 有记录
                $raw .= ' AND (bloodRes.id is NOT NULL OR gbind.record_time is NOT NULL OR fingertip.id is NOT NULL) ';
            }
        }

        //标签
        if ($tagIds) {
            $tagIdArr = explode(',', $tagIds);
            sort($tagIdArr);
            $tagIds = implode(',', $tagIdArr);
            $likeArr = [];
            foreach ($tagIdArr as $tagId) {
                $likeArr[] = '%' . $tagId;
            }
            $likeStr = implode(',', $likeArr);

            $sql = "SELECT consumer_id FROM (
                    SELECT consumer_id, GROUP_CONCAT(tag_id ORDER BY tag_id) tag_ids
                    FROM t_consumer_tags
                    WHERE tag_id in ({$tagIds})
                    GROUP BY consumer_id
                    ) t WHERE tag_ids LIKE '{$likeStr}'";

            $raw .= ' and consumerInfo.id in ( ' . $sql . ' ) ';

            $base[] = ['tags.is_effective', '=', 1];
        }
        //VIP
        if ($data['isVip'] != '') {
            // 简单点 有定时任务15分钟刷新下状态，所以直接取用户表里的字段isVip
            if ($data['isVip'] == 1) {
//                $raw .= ' and pays.consumer_id is not null ';
                $base[] = ['consumerInfo.is_vip', '=', 1];
            } else if ($data['isVip'] == 0) {
//                $raw .= ' and pays.consumer_id is null ';
                $base[] = ['consumerInfo.is_vip', '=', 0];
            }
        }

        if ($pregnancyPhase != '') {
            list($s, $e) = pregnancyPhase($pregnancyPhase);
            $base[] = ['consumerInfo.last_menstrual', '>', $s];
            $base[] = ['consumerInfo.last_menstrual', '<=', $e];
        }

        /** 是否搜索框搜索 */
        $where = '';
        if ($data['search'] != NULL) {
            $where = 'consumerInfo.real_name like "%' . $data['search'] . '%" or consumerInfo.registration_number like "%' . $data['search'] . '%"';
        }

        $data['hospitalId'] = $this->userInfo['hospital_id'];
        $data['departmentId'] = $this->userInfo['department_id'];
        $data['relOutpatientId'] = $this->userInfo['relOutpatientId'];

        $studioModel = new StudioModel();
        $result = $studioModel->selectPatientListAdmin($data, $where, $base, $raw, $this->userInfo['hospital_id']);
        $page = getPage($data['page'], $data['pageSize'], $result->total());

        $data1 = $result->items();
        $model = new Weixin();
        if (!empty($data1)) {
            $birthService = new BirthService();
            $idList = [];
            $pregnantIdList = [];
            foreach ($data1 as &$row) {
                $weight = !empty($row['pregnancyWeight']) ? $row['pregnancyWeight'] : $row['nowWeight'];
                $bmi = '';
                if ($weight && floatval($row['height']) > 0) $bmi = CalculatUtil::bmi($row['height'], $weight);
                $row['bmi'] = $bmi;
                // 根据末次生理期算出孕周，预产期
                list($weeks, $days) = gestationalWeek($row['lastMenstrual'], '', FALSE);
                $row['gestationalWeek'] = $weeks . Constant::WEEK_DAY . $days . Constant::DAY;
                if ($row['pregnancyState'] == Constant::PREGNANCY_STATE[0]) {
                    $pregnancyStateStr = '非孕期';
                } else {
                    $pregnancyStateStr = pregnancyPhaseStr($weeks);
                }
                $row['pregnancyStateStr'] = $pregnancyStateStr;

                if ($row['groupLabel'] != '') {
                    $row['groupLabelString'] = Constant::GROUP_LIST[$row['groupLabel']];
                } else {
                    $row['groupLabelString'] = '';
                }

                if ($row['birthDate'] != NULL) {
                    $row['age'] = birthday($row['birthDate'], '-');
                } else {
                    $row['age'] = NULL;
                }
                $row['regTime'] = date('Y-m-d', strtotime($row['regTime']));

                $birthService->initConsumerBirth($row['consumerId'], $row['pregnancyState'], $row['lastMenstrual'], $model);
                if (!empty($row['clinicalList'])) {
                    $row['clinicalList'] = explode(',', $row['clinicalList']);
                }

                if ($row['pregnancyState'] == Constant::PREGNANCY_STATE[1]) $pregnantIdList[] = $row['consumerId'];
                array_push($idList, $row['consumerId']);
            }

            $visitNumRes = $studioModel->getVisitNumByConsumers($idList);
            $visitSignNumRes = $studioModel->getVisitSignNumByConsumers($idList);
            $screeningNumRes = $studioModel->getScreeningNumByConsumers($pregnantIdList);
            $weightStatusStr = (new WeightModel())->getWeightStateStr($idList);

            foreach ($data1 as $item => $value) {
                if (!empty($weightStatusStr[$value['consumerId']])) $data1[$item]['weightWarningString'] = $weightStatusStr[$value['consumerId']];
                $data1[$item]['visitNum'] = isset($visitNumRes[$value['consumerId']]) ? $visitNumRes[$value['consumerId']] : 0;
                $data1[$item]['visitSignNum'] = isset($visitSignNumRes[$value['consumerId']]) ? $visitSignNumRes[$value['consumerId']] : 0;
                $data1[$item]['screeningNum'] = isset($screeningNumRes[$value['consumerId']]) ? $screeningNumRes[$value['consumerId']] : 0;
            }
        }

        //医院付费患者版
        $ttzCount = config('app.hospital_consumer_combo_min_ttz');      //下限阈值
        if (!$ttzCount) $ttzCount = 30;
        $comboWhere = ['hospital_id' => $this->userInfo['hospital_id'], 'is_enable' => 1];
        $combo = $model->queryCommon('t_pay_hospital_consumer_combo',
            $comboWhere,
            'total_count, use_count');

        $isConsumerComboTtz = 0;            //是否达到阈值
        $consumerComboTtzCount = 0;            //剩余有效数量
        if ($combo) {
            $ttzNum = intval($combo['total_count']) - intval($combo['use_count']);
            if ($ttzNum <= $ttzCount) {
                $isConsumerComboTtz = 1;
                $consumerComboTtzCount = $ttzNum >= 0 ? $ttzNum : 0;
            }
        }

        $hospitalConsumerComboRes = [
            'isConsumerComboTtz' => $isConsumerComboTtz,
            'consumerComboTtzCount' => $consumerComboTtzCount
        ];

        //（筛查/工具）模块权限控制
        $isDictControl = 0;
        if ((new HospitalControlDictItemModel())->fetchRow(['hospital_id' => $this->userInfo['hospital_id']])) {
            $isDictControl = 1;
        }

        // 返回结果
        $result = [
            'page' => $page,
            'data' => $data1,
            'hospitalConsumerComboRes' => $hospitalConsumerComboRes,
            'isDictControl' => $isDictControl
        ];

        self::returnMsg(200, $result);
    }

    /**
     * 获取医院用户（筛查/工具）模块权限控制项
     */
    public function getConsumerDictControl()
    {
        $consumerId = input("consumerId");

        $result = (new HospitalControlDictItemService())->getHospitalConsumerDictControl($this->userInfo['hospital_id'], $consumerId);

        self::returnMsg(200, $result);
    }

    /**
     * 更新医院用户（筛查/工具）模块权限控制项
     */
    public function makeConsumerDictControl()
    {
        $data = [
            'consumerId' => input('consumerId'),
            'itemValueArr' => input('itemValueArr')
        ];
        $data['hospitalId'] = $this->userInfo['hospital_id'];

        $result = (new HospitalControlDictItemService())->makeHospitalConsumerDictControl($data);

        self::returnMsg($result['code'], [], $result['msg']);
    }

    /**
     * 方法描述 count组人数
     *
     * @param
     * @name time
     * @author   zhd
     * @date     2019-07-23 20:19:30
     */
    public function countGroupNum()
    {
        if ($this->userInfo['verify_status'] != DocInfoModel::DOCTOR_STATUS_SUC) {
            self::returnMsg(4409);
        }

        /** 查询所有群类型 */
        $group = model('Weixin')->queryDataDict(Constant::USER_GROUP);
        $array = $group->toArray();
        $arrayGroup = $array['data'];

        $studioModel = new StudioModel();
        $numArray = $studioModel->countMotherList($this->userInfo['relOutpatientId']);
        /** 处理医生的数量 */
        $doctorGroupNum = $this->foreachArray($numArray, $arrayGroup);
        /** 处理医院的数量 */
        //$hospitalGroupNum = $this->foreachArray([], $arrayGroup);

        /** count 医生组的全部人数 */
        $doctorNum = $this->countNum($doctorGroupNum);
        /** count 医院的全部人数 */
        //$hospitalNum = $this->countNum($hospitalGroupNum);

        $doctorGroupNumPlusOne = arrayPlusOne($doctorGroupNum);
        $doctorGroupNumPlusOne[0] = [
            'itemId' => -1,
            'dictId' => -1,
            'item_key' => '',
            "item_value" => "全部组",
            "num" => $doctorNum,
            'sort' => 0,
        ];

        //$hospitalNumPlusOne = arrayPlusOne($hospitalGroupNum);
        /*$hospitalNumPlusOne[0] = [
            'itemId'     => -1,
            'dictId'     => -1,
            'item_key'   => '',
            "item_value" => "全部组",
            "num"        => $hospitalNum,
            'sort'       => 0,
        ];*/
        $i = 7;
        foreach ($doctorGroupNumPlusOne as $item => $value) {
            $doctorGroupNumPlusOne[$item]['flag'] = $i;
            $i--;
        }
        //$i = 7;
        /*foreach ($hospitalNumPlusOne as $item => $value) {
            $hospitalNumPlusOne[$item]['flag'] = $i;
            $i--;
        }*/
        self::returnMsg(200, ['doctor' => $doctorGroupNumPlusOne]);
    }

    /**
     * 方法描述 循环数组
     *
     * @param $numArray      目标数组
     * @param $arrayGroupHos 模板数组
     * @return mixed
     * @author   zhd
     * @date     2019-08-06 11:10:30
     */
    private function foreachArray($numArray, $arrayGroupHos)
    {
        if (!empty($numArray)) {
            foreach ($arrayGroupHos as $i => $v) {
                foreach ($numArray as $item => $value) {
                    if ($v['item_key'] == $value['item_key']) {
                        $arrayGroupHos[$i]['num'] = $value['num'];
                    }
                }
            }
        } else {
            foreach ($arrayGroupHos as $item => &$value) {
                $value['num'] = 0;
            }
        }

        return $arrayGroupHos;
    }

    /**
     * 方法描述 计算总人数
     *
     * @param    $array
     * @name     time
     * @return int
     * @author   zhd
     * @date     2019-08-06 11:10:30
     */
    private function countNum($array)
    {
        //trace($array);
        $count = 0;
        foreach ($array as $item => $value) {
            if (!isset($value['num'])) {
                $value['num'] = 0;
            }
            $count += $value['num'];
        }

        return $count;
    }

    /**
     * 方法描述
     *
     * @param    * @param $consumerId
     * @name  time
     * @param $consumerId 消费者id
     * @return \think\response\Json
     * @author   zhd
     * @date     2019-07-27 15:45:30
     */
    public function selectConsumerInfo(Request $request)
    {
        $consumerId = $request->param('consumerId', '');
        if (!$consumerId) self::returnMsg(4400);

        $birthId = $request->param('deliveryId', '');
        if (!is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);

        if ($this->userInfo['verify_status'] != DocInfoModel::DOCTOR_STATUS_SUC) {
            self::returnMsg(4409);
        }

        $res = (new StudioModel)->selectConsumerInfo($consumerId, $birthId);

        if (empty($res)) {
            self::returnMsg(4411);
        } else {

            // 查询改权限
            /*$permissions = model('Weixin')->queryCommon(
                't_position_permissions',
                ['position_id' => $this->userInfo['positional_id'], 'is_delete' => 0, 'type' => 1],
                'permissions_value'
            );*/
            /** 0 = 只显示 测评问卷 和 体重曲线  update 2019/09/26 门诊逻辑修改*/
            $flag = 1;
            /** 0 = 确认就诊不显示 */
            $value = 0;

            /*switch ($permissions['permissions_value']) {
                case 1:
                    $num = model('StudioModel')->countConsumerScan($this->userInfo['hospital_id'], $consumerId);
                    $countCon = model('Weixin')->selectInfoById(
                        't_attention',
                        [
                            'source_type'      => 2,
                            'attention_source' => $this->userInfo['id'],
                            'user_type'        => 2,
                            'attention_user'   => $consumerId,
                            'is_delete'        => 0,
                        ],
                        'count'
                    );

                    if ($num == 0) {
                        $count = model('Weixin')->selectInfoById(
                            't_attention',
                            [
                                'source_type'      => 1,
                                'attention_source' => $this->userInfo['hospital_id'],
                                'user_type'        => 2,
                                'attention_user'   => $consumerId,
                                'is_delete'        => 0,
                            ],
                            'count'
                        );
                        if ($count != 0) {
                            $value = 1;
                        }

                    } else {
                        if ($countCon == 0) {
                            $value = 1;
                        } else {
                            $flag = 1;
                        }
                    }
                    break;
                case 2:
                    $count = model('Weixin')->selectInfoById(
                        't_attention',
                        [
                            'source_type'      => 2,
                            'attention_source' => $this->userInfo['id'],
                            'user_type'        => 2,
                            'attention_user'   => $consumerId,
                            'is_delete'        => 0,
                        ],
                        'count'
                    );
                    if ($count != 0) {
                        $flag = 1;
                    } else {
                        $countNum = model('Weixin')->selectInfoById(
                            't_attention',
                            [
                                'source_type'      => 1,
                                'attention_source' => $this->userInfo['hospital_id'],
                                'user_type'        => 2,
                                'attention_user'   => $consumerId,
                                'is_delete'        => 0,
                            ],
                            'count'
                        );
                        if ($countNum != 0) {
                            $value = 1;
                        }
                    }
            }*/

            $userInfo = $res[0];
            // 根据出生日期算出年龄
            $age = birthday($userInfo['birthDate'], '-');
            $userInfo['age'] = $age;
            // 根据末次生理期算出孕周，预产期
            $gestationalWeek = gestationalWeek($userInfo['lastMenstrual']);
            $userInfo['gestationalWeek'] = $gestationalWeek;
            // 取医生的医院信息，科室信息返回数据
            $hospitalName = model('Weixin')->queryCommon(
                't_hospital',
                ['id' => $this->userInfo['hospital_id'], 'is_delete' => 0],
                'name hospitalName'
            );
            $userInfo['hospitalName'] = $hospitalName['hospitalName'];
            $userInfo['department'] = $this->userInfo['outpatientName'];
            $userInfo['flag'] = $flag;
            $userInfo['value'] = $value;

            /** 干预指导是否可点 0：不可点击 */
            $intervention = 0;
            if ($userInfo['groupLabel'] != '其他疾病组') {
                $intervention = 1;
            }
            $userInfo['intervention'] = $intervention;

            $illnessArray = explode(',', $userInfo['illnessLabel']);
            $illnessArray = array_unique($illnessArray);
            $illnessRes = [];
            foreach ($illnessArray as $item => $value) {
                if ($value) $illnessRes[$item] = $value;
            }
            $userInfo['illnessArray'] = $illnessRes ?? NULL;

            $model = new Weixin();
            $medicalHistoryLabel = NULL;
//            $illnessWhere        = [
//                'consumer_id' => $consumerId,
//                'delivery_id' => $birthId,
//                'is_delete'   => 0
//            ];
//            $illnessList         = $model->queryCommonOrder('t_risk_screening_result', $illnessWhere, 'illness_list', 'create_time desc');
//            if ( !empty($illnessList['illness_list'])) {
//                $illnessRes = json_decode($illnessList['illness_list'], TRUE);
//                if ( !empty($illnessRes['medical_history'])) $medicalHistoryLabel = $illnessRes['medical_history'];
//            }
            $userInfo['medicalHistoryLabel'] = $medicalHistoryLabel;

            //Questions
            $questionWhere = ['consumer_id' => $consumerId, 'is_delete' => 0];
            $questionField = 'update_time, delivery_id';
            $questionOrder = 'update_time desc';
            $riskFlag = $model->queryCommonOrder('t_risk_screening_answer', $questionWhere, $questionField, $questionOrder);
            $riskTimes = $riskFlag ? strtotime($riskFlag['update_time']) : 0;
            $gdmFlag = $model->queryCommonOrder('t_answer', $questionWhere, $questionField, $questionOrder);
            $gdmTimes = $gdmFlag ? strtotime($gdmFlag['update_time']) : 0;
            $questionBirthId = $birthId;
            if ($riskTimes > $gdmTimes) {
                $questionFlag = 1;
                $questionBirthId = $riskFlag['delivery_id'];
            } else {
                $questionFlag = 0;
                if ($gdmFlag) $questionBirthId = $gdmFlag['delivery_id'];
            }
            $questionAnswers = (new RiskScreeningService())->getAnswerList($consumerId, $questionFlag, $questionBirthId);
            $userInfo['questionList'] = $questionAnswers ? $questionAnswers : NULL;

            // 查询该用户在该医生门诊下今日是否有随访预约
            $visitModel = new VisitModel();
            $weiXin = new Weixin();
            $num = $visitModel->queryNum($this->userInfo['relOutpatientId'], date('Y-m-d', time()), "%Y-%m-%d", ['consumer_id' => $consumerId]);

            $userInfo['signButton'] = !empty($num['is_sign']) ? 1 : 0;
            $userInfo['isSign'] = !empty($num['is_sign']) ? 1 : 0;

            // 加入目前体重
            $interventionModel = new InterventionModel();
            $lastWeight = $interventionModel->queryConsumerLastWeight($consumerId, $birthId);
            $userInfo['nowWeight'] = $lastWeight ? str_replace(Constant::REPLACE_NUMBER, '', $lastWeight['weight']) : '';

            $userInfo['pregnancyWeight'] = str_replace(Constant::REPLACE_NUMBER, '', $userInfo['pregnancyWeight']);

            $bmi = '';
            // 计算bmi
            if ($userInfo['pregnancyState'] == Constant::PREGNANCY_STATE[0]) {
                $weight = $weiXin->queryCommonOrder('t_consumer_weight',
                    ['consumer_id' => $consumerId, 'delivery_id' => $birthId, 'is_delete' => 0],
                    'weight', 'record_date desc');
                if ($weight) $bmi = round(CalculatUtil::bmi($userInfo['height'] / 100, $weight['weight']), 2);
            }
            if ($userInfo['pregnancyState'] == Constant::PREGNANCY_STATE[1]) {
                $bmi = round(CalculatUtil::bmi($userInfo['height'] / 100, $userInfo['pregnancyWeight']), 2);
            }
            $userInfo['bmi'] = $bmi;
            $bmiRange = getBmiRangeValue($bmi);
            $userInfo['bmiRange'] = $bmiRange;
            // 加入是否参与过膳食筛查的记录

            $count = $weiXin->queryCommon('t_ffq_questionnaire_result',
                ['consumer_id' => $consumerId, 'delivery_id' => $birthId, 'is_delete' => 0], 'id');
            if (!empty($count) && $count['id'] != NULL) {
                $userInfo['isScreening'] = 1;
            } else {
                $userInfo['isScreening'] = 0;
            }

            /* @var LogGroupModel $logGroup */
            $logGroup = LogGroupRepo::getLogGroup($consumerId);

            $isGroupChange = empty($logGroup) ? 0 : ($logGroup->is_group_change ? 1 : 0);
            $userInfo['isGroupChange'] = $isGroupChange;

            $interventionNum = model('StudioModel')->countInterventionNum($consumerId, $this->userInfo['hospital_id'], $this->userInfo['department_id'], Constant::PREGNANCY_STATE[1], $birthId);
            $userInfo['interventionNum'] = $interventionNum;

            $pregnantNum = model('StudioModel')->countInterventionNum($consumerId, $this->userInfo['hospital_id'], $this->userInfo['department_id'], Constant::PREGNANCY_STATE[0], $birthId);
            $userInfo['pregnantNum'] = $pregnantNum;
            if ($userInfo['pregnancyState'] == Constant::PREGNANCY_STATE[0]) {
                $userInfo['groupLabelString'] = Constant::HIGH_RISK_GROUP;
            }

            $userInfo['lastGroupLabel'] = $userInfo['groupLabelString'];
            if ($userInfo['pregnancyState'] == Constant::PREGNANCY_STATE[1]) {
                $risk = $weiXin->countCommon('t_risk_screening_result',
                    ['consumer_id' => $consumerId, 'delivery_id' => $birthId, 'is_delete' => 0]);
                if ($userInfo['isEvaluation'] == 0 && $risk != 0) {
                    $userInfo['lastGroupLabel'] = Constant::HIGH_RISK_GROUP;
                }
            }

            $permissions = (new PermissionsService())->getUserPermissions($consumerId);
            if ($permissions['blood_suger_warning'] == 1) {
                $logBlood = $weiXin->countCommon('t_log_blood_sugar',
                    ['consumer_id' => $consumerId, 'delivery_id' => $birthId, 'is_sign' => 1, 'is_delete' => 0, 'record_date' => date('Y-m-d', time())]);
                $userInfo['bloodSign'] = $logBlood == 0 ? 0 : 1;
            } else {
                $userInfo['bloodSign'] = 0;
            }

            $clinicalModel = new ClinicalModel();
            $clinicalList = $clinicalModel->selectClinicalByDelivery($consumerId, $birthId);
            $userInfo['clinicalList'] = $clinicalList;

            //未处理报告数
            $userInfo['untreatedReportCount'] = (new ReportCollectService())->fetchUnReportCount($consumerId, $birthId);

            //当前状态
            list($haveDelivery, $stage, $deliveryDate) = (new DeliveryService())->fetchConsumerDeliveryStatus($consumerId);
            $userInfo['haveDelivery'] = $haveDelivery;
            $userInfo['currentStage'] = $stage;
            $userInfo['deliveryDate'] = $deliveryDate;

            self::returnMsg(200, $userInfo);
        }
    }

    /**
     * 方法描述 确认就诊
     *
     * @param    * @param $consumerId
     * @param $doctorId
     * @name  time
     * @param $consumerId 消费者id
     * @param $doctorId   医生id
     * @return \think\response\Json
     * @author   zhd
     * @date     2019:07:29 15:54:30
     */
    public function confirmDiagnosis()
    {

        $data = [
            'consumerId' => input('consumerId'),
        ];
        $validate = new Validate(
            [
                'consumerId' => 'require',
            ]
        );
        if (!$validate->check($data)) {
            self::returnMsg(4400);
        }
        if ($this->userInfo['verify_status'] != DocInfoModel::DOCTOR_STATUS_SUC) {
            self::returnMsg(4409);
        }
        $consumerInfo = model('Weixin')->queryCommon(
            't_wx_consumer_info',
            ['id' => $data['consumerId'], 'is_delete' => 0],
            'is_evaluation,register_status'
        );
        if (empty($consumerInfo)) {
            self::returnMsg(4411);
        }
        if ($consumerInfo['register_status'] == 0) {
            self::returnMsg(5001);
        }
        if ($consumerInfo['is_evaluation'] == 0) {
            self::returnMsg(6004);
        }

        $res = model('Weixin')->queryCommon(
            't_attention',
            [
                'attention_user' => $data['consumerId'],
                'user_type' => 2,
                'attention_source' => $this->userInfo['id'],
                'source_type' => 2,
                'is_delete' => 0,
            ],
            'id'
        );
        if (empty($res) && $res['id'] == NULL) {
            model('Weixin')->insertCommon(
                't_attention',
                [
                    'attention_user' => $data['consumerId'],
                    'user_type' => 2,
                    'attention_source' => $this->userInfo['id'],
                    'source_type' => 2,
                ]
            );
            model('Weixin')->updateCommon(
                't_wx_consumer_info',
                ['id' => $data['consumerId'], 'is_delete' => 0],
                ['rel_doctor_id' => $this->userInfo['id']]
            );
        }

        self::returnMsg();
    }

    /**
     * 方法描述  转组
     *
     * @param EvaluationService $evaluationService
     * @return void
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     * @author   zhd
     * @date     2019-07-27 16:06:30
     */
    public function updateGroupLabel(EvaluationService $evaluationService)
    {
        $data = [
            'consumerId' => input('consumerId'),
            'itemKey' => input('itemKey'),
            'birthId' => input('deliveryId'),
        ];
        $validate = new Validate(
            [
                'consumerId' => 'require',
                'itemKey' => 'require',
            ]
        );
        if (!$validate->check($data)) {
            self::returnMsg(4400);
        }

        if ($this->userInfo['verify_status'] != DocInfoModel::DOCTOR_STATUS_SUC) {
            self::returnMsg(4409);
        }
        $birthId = (isset($data['deliveryId']) && is_numeric($data['deliveryId']))
            ? $data['deliveryId'] : findConsumerLastDeliveryId($data['consumerId']);

        /** 查询该组是否存在 */
        $itemValue =
            model('Weixin')->queryCommon(
                't_sys_dict_item',
                ['item_key' => $data['itemKey'], 'is_delete' => 0],
                'item_value'
            );
        if (!empty($itemValue) && $itemValue['item_value'] != NULL) {

            /** 查询目标用户当前的组类型 */
            $groupLabel = model('Weixin')->queryCommon(
                't_wx_consumer_info',
                ['id' => $data['consumerId'], 'is_delete' => 0],
                'group_label,is_evaluation,register_status'
            );
            if ($groupLabel['register_status'] == 0) {
                self::returnMsg(5001);
            }
            if ($groupLabel['is_evaluation'] == 0) {
                self::returnMsg(6004);
            }
            if (empty($groupLabel) || $groupLabel['group_label'] == NULL
                || $groupLabel['group_label'] != $data['itemKey']
            ) {
                $this->changeGroupUtil($data['consumerId'], $data['itemKey'], $groupLabel['group_label'], $birthId);
            }

            self::returnMsg(200, ['groupLabel' => $itemValue['item_value']]);
        } else {
            self::returnMsg(4400);
        }
    }

    /**
     * 方法描述  初诊管理
     *
     * @param
     * @name time
     * @author   zhd
     * @date     2019-10-19 15:03:30
     */
    public function selectBothManagement(Request $request)
    {

        $page = $request->get('page', 1);
        $pageSize = $request->get('pageSize', 10);
        $search = $request->get('search', '');
        $auditStatus = $request->get('auditStatus');
        $startTime = $request->get('startTime', '');
        $endTime = $request->get('endTime', '');

        /** 是否搜索框搜索 */
        $where = '';
        if ($search != '') {

            $where = 'consumerInfo.real_name like "%' . $search . '%" or consumerInfo.registration_number like "%' . $search . '%"';
        }

        $row = [];
        $row[] = ['attention.attention_source', '=', $this->userInfo['relOutpatientId']];
        if ($auditStatus !== NULL) {
            $row[] = ['consumerInfo.is_audit', '=', $auditStatus];
        }

        if ($startTime != '') {
            $row[] = ['consumerInfo.reg_time', '>=', $startTime];
        }
        if ($endTime != '') {
            $row[] = ['consumerInfo.reg_time', '<=', $endTime];
        }

        $studioModel = new StudioModel();
        $bothManagementList = $studioModel->selectBothManagement(
            $row,
            $where,
            $page,
            $pageSize
        );
        $array = $bothManagementList->toArray();
        foreach ($array['data'] as $item => $value) {
            // 根据出生日期算出年龄
            $age = birthday($value['birthDate'], '-');
            $array['data'][$item]['age'] = $age;
            // 根据末次生理期算出孕周，预产期
            $gestationalWeek = gestationalWeek($value['lastMenstrual']);
            $array['data'][$item]['gestationalWeek'] = $gestationalWeek;
            if ($value['reportNameConcat'] != '') {

                $array['data'][$item]['reportTypeConcat'] = explode(',', $value['reportNameConcat']);
            }
        }

        // $countBothManagement = $studioModel->countBothManagement($this->userInfo['hospital_id'], $this->userInfo['department_id'], $where, $row);
        self::returnMsg(
            200,
            ['page' => getPage($array['current_page'], $array['per_page'], $array['total']), 'data' => $array['data']]
        );
    }

    /**
     * 方法描述  分组管理列表
     *
     * @param
     * @name time
     * @author   zhd
     * @date     2019-10-21 13:53:30
     */
    public function selectGroupManagement()
    {
        $studioModel = new StudioModel();

        /** 查询用户分组信息 */
        $groupManagement =
            $studioModel->selectGroupManagement($this->userInfo['hospital_id'], $this->userInfo['department_id']);

        $groupArray = [];
        foreach ($groupManagement as $item => $value) {
            $groupArray[$value['groupLabel']] = $value;
        }

        // TODO 删除正在管理人数 和 历史管理人数
        /** 正在管理人数 */
        /*$biochemicalModel = new BiochemicalModel();
        $treatmentIngNum = $biochemicalModel->countTreatmentIngNum(
            $this->userInfo['hospital_id'],
            $this->userInfo['department_id'],
            '<='
        );*/

        /** 历史管理人数 */
        /*$haveTreatmentNum = $biochemicalModel->countTreatmentIngNum(
            $this->userInfo['hospital_id'],
            $this->userInfo['department_id'],
            '>'
        );*/

        self::returnMsg(
            200,
            [
                'groupManagement' => $groupArray,
                //'treatmentIngNum'  => $treatmentIngNum['countNum'],
                //'haveTreatmentNum' => $haveTreatmentNum['countNum'],
            ]
        );
    }

    /**
     * 方法描述 驳回初诊管理的测评问卷
     *
     * @param
     * @name time
     * @author   zhd
     * @date     2020-1-13 16:15:30
     */
    public function rejectedEvaluation(Request $request)
    {

        $consumerId = $request->put("consumerId");
        $reasonType = $request->put("reasonType");
        $reason = $request->put("reason", '');

        if ($reasonType == NULL || $consumerId == NULL) {
            self::returnMsg(4400);
        }

        if ($reasonType == Constant::REJECTED_OTHER_REASONS && $reason == NULL) {
            self::returnMsg(4400, [], '测评驳回原因必填');
        }

        $weiXin = new Weixin();

        $interventionModel = new InterventionModel();
        $consumerInfo = $interventionModel->selectConsumerInfo($consumerId);
        $birthId = $request->put('deliveryId', '');
        if (!is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);

        if (empty($consumerInfo)) {
            self::returnMsg(5601);
        }

        if ($consumerInfo['registerStatus'] == 0) {
            self::returnMsg(5001);
        }

        if ($consumerInfo['isEvaluation'] == 0) {
            self::returnMsg(6132);
        }

        /*$studioModel = new StudioModel();
        // 查询该用户是否为该医院门诊的初诊管理
        $countNum = $studioModel->countIsBothManagement($this->userInfo['hospital_id'], $this->userInfo['department_id'], $consumerId);
        if ($countNum != 0) {
            self::returnMsg(6133);
        }*/

        // 修改用户表是否测评字段为未测评
        $weiXin->updateCommon('t_wx_consumer_info', ['id' => $consumerId, 'is_delete' => 0], ['is_evaluation' => 0, 'is_audit' => 2, 'audit_time' => date('Y-m-d H:i:s', time())]);

        // 推送驳回模板消息到用户端
        $array = [
            'keyword2' => date('Y-m-d H:i:s', time()),
        ];
        BaseUtil::sendInterventionInfo($array, $consumerInfo['openid'], 1, Constant::EVALUATION_TEMPLATE, $consumerId);

        $weiXin->insertCommon('t_log_message',
            [
                'doctor_id' => $this->userInfo['id'],
                'consumer_id' => $consumerId,
                'type' => 1,
                'message_type' => 2,
                'reason_type' => $reasonType,
                'reason' => $reason,
            ]);

        // 将驳回结果插入到 测评驳回表中
        $reject = [
            'consumer_id' => $consumerId,
            'delivery_id' => $birthId,
            'reason_type' => $reasonType,
            'reason' => $reason,
            'doctor_id' => $this->userInfo['id'],
        ];

        if ($reject['reason'] == '') {
            unset($reject['reason']);
        }
        $weiXin->insertCommon('t_log_evaluation_reject', $reject);

        (new ReportAnalyzeService())->cancel($consumerId, $consumerInfo['pregnancyState'], 'gdm');

        self::returnMsg();
    }

    /**
     * 方法描述 取消驳回
     *
     * @param Request $request
     * @author   zhd
     * @date 2021-05-25 13:56:30
     * @name time
     */
    public function cancelRejectEvaluation(Request $request)
    {

        $consumerId = $request->put("consumerId", "");
        if ($consumerId == '') {
            self::returnMsg(4400);
        }

        $interventionModel = new InterventionModel();
        $consumerInfo = $interventionModel->selectConsumerInfo($consumerId);
        if ($consumerInfo['isEvaluation'] == 1) {
            self::returnMsg();
        }

        /*$studioModel = new StudioModel();
        // 查询该用户是否为该医院门诊的初诊管理
        $countNum = $studioModel->countIsBothManagement($this->userInfo['hospital_id'], $this->userInfo['department_id'], $consumerId);
        if ($countNum != 0) {
            self::returnMsg(6133);
        }*/

        $weiXin = new Weixin();
        // 修改用户表是否测评字段为未测评
        $weiXin->updateCommon('t_wx_consumer_info', ['id' => $consumerId, 'is_delete' => 0], ['is_evaluation' => 1, 'is_audit' => 0, 'audit_time' => NULL]);

        (new ReportAnalyzeService())->handle($consumerId, $consumerInfo['pregnancyState'], 'gdm');

        self::returnMsg();
    }

    /**
     * 方法描述 获取消息记录
     *
     * @param Request $request
     * @author   zhd
     * @date 2021-03-16 10:41:30
     * @name time
     */
    public function getMessageLog(Request $request)
    {

        $consumerId = $request->get('consumerId', '');

        if ($consumerId == '') {
            self::returnMsg(4400);
        }

        $bloodSugarModel = new BloodSugarModel();
        $result = $bloodSugarModel->selectCommon('t_log_message', ['consumer_id' => $consumerId, 'is_delete' => 0, 'type' => 1], 'message_type messageType, reason_type reasonType, reason, create_time createTime');

        if (!empty($result)) {
            $hospitalModel = new HospitalModel();
            $rejectedReason = $hospitalModel->queryDataDict('rejected_reason', []);
            $mapper = [];
            if (!empty($rejectedReason)) {
                foreach ($rejectedReason as $item => $value) {
                    $mapper[$value['item_key']] = $value['item_value'];
                }
            }

            foreach ($result as $item => $value) {
                if ($value['reasonType'] != '' && isset($mapper[$value['reasonType']])) {
                    $result[$item]['reasonType'] = $mapper[$value['reasonType']];
                }
            }
        }

        self::returnMsg(200, $result);
    }


    /**
     * 方法描述 确认就诊
     *
     * @param Request $request
     * @name          time
     * @param Request $request
     * @author   zhd
     * @date     2020-06-16 17:06:30
     */
    public function confirmSign(Request $request)
    {

        $param = $request->put();
        if (empty($param) || $param['consumerId'] == NULL || $param['type'] == NULL) {
            self::returnMsg(4400);
        }

        $visitModel = new VisitModel();
        $num = $visitModel->queryNum($this->userInfo['relOutpatientId'], date('Y-m-d', time()), "%Y-%m-%d", ['consumer_id' => $param['consumerId']]);

        if (empty($num)) {
            self::returnMsg(4400, [], '该用户今日没有随访预约');
        }
        $birthId = (isset($param['deliveryId']) && is_numeric($param['deliveryId']))
            ? $param['deliveryId'] : findConsumerLastDeliveryId($param['consumerId']);

        $weiXin = new Weixin();
        // 1 未就诊 -> 已就诊
        if ($param['type'] == 1) {

            if ($num['is_sign'] == 0 || $num['is_sign'] == NULL) {
                $where = [
                    'is_delete' => 0,
                    'op_status' => 0,
                    'consumer_id' => $param['consumerId'],
                    'delivery_id' => $birthId,
                    'rel_outpatient_id' => $this->userInfo['relOutpatientId'],
                    'appointment_date' => date('Y-m-d', time())
                ];
                $weiXin->updateCommon('t_consumer_visit', $where, ['is_sign' => 1]);
            }
        } else {
            if ($num['is_sign'] == 1) {
                $where = [
                    'is_delete' => 0,
                    'op_status' => 0,
                    'consumer_id' => $param['consumerId'],
                    'delivery_id' => $birthId,
                    'rel_outpatient_id' => $this->userInfo['relOutpatientId'],
                    'appointment_date' => date('Y-m-d', time())
                ];
                $weiXin->updateCommon('t_consumer_visit', $where, ['is_sign' => 0]);
            }
        }

        self::returnMsg();
    }

    /**
     * 方法描述 修改用户基本信息
     *
     * @param * @param Request $request
     * @name time
     * @param Request $request
     * @author   zhd
     * @date 2020-09-11 14:32:30
     */
    public function updateConsumerBaseInfo(Request $request, EvaluationService $evaluationService, RiskScreeningService $riskScreeningService, WeightService $weightService)
    {

        $param = $request->put();
        $consumerId = $param['consumerInfoId'];
        $birthId = (isset($param['deliveryId']) && is_numeric($param['deliveryId']))
            ? $param['deliveryId'] : findConsumerLastDeliveryId($consumerId);

        $consumer = WxConsumerInfoRepo::getConsumerBy($consumerId);
        // 保存用户基本信息
        $weiXin = new Weixin();
        $data = [
            'real_name' => $param['realName'],
            'registration_number' => $param['registrationNumber'],
            'birth_date' => $param['birthDate'],
            'educational_level' => $param['educationalLevel'],
            'profession' => $param['profession'],
            'height' => $param['height'],
            'pregnancy_state' => $param['pregnancyState'],
        ];

        $pregnancyState = $param['pregnancyState'];
        if ($pregnancyState == Constant::PREGNANCY_STATE[1]) {
            $data['pregnancy_weight'] = $param['pregnancyWeight'];
            $data['born_weight'] = $param['bornWeight'];
            $data['last_menstrual'] = $param['lastMenstrual'];
            $data['births'] = $param['births'];
            $data['due_date'] = dueDate($param['lastMenstrual']);
        }

        if ($pregnancyState == Constant::PREGNANCY_STATE[0]) {
            $data['pregnancy_weight'] = NULL;
            $data['born_weight'] = NULL;
            $data['last_menstrual'] = NULL;
            $data['due_date'] = NULL;
        }
        $weiXin->updateCommon('t_wx_consumer_info', ['id' => $consumerId], $data);
        LogHandleModel::consumerUpdate($consumerId, __METHOD__, $birthId, $consumer, $data, $this->userInfo['id']);

        $deliverySet = [];

        // 计算年龄
        $age = birthday($param['birthDate']);
        if ($pregnancyState == Constant::PREGNANCY_STATE[1]) {
            // 如果完成GDM测评 则进行GDM数据厝里
            if ($consumer['is_evaluation'] == 1) {

                $weiXin = new Weixin();
                $flag = 0;
                $ff = 0;
                // 判断年龄 - 高龄
                $advanced = $weiXin->queryCommon('t_consumer_illness',
                    [
                        'consumer_id' => $param['consumerInfoId'],
                        'delivery_id' => $birthId,
                        'illness_label' => 'advanced_age',
                        'is_delete' => 0,
                        'op_status' => 0,
                    ], 'id');
                if ($age > 45) {
                    $flag = 1;
                    if (empty($advanced)) {
                        $weiXin->insertCommon('t_consumer_illness',
                            ['consumer_id' => $param['consumerInfoId'], 'delivery_id' => $birthId, 'illness_label' => 'advanced_age']);
                        $ff = 1;
                    }
                } else {
                    if (!empty($advanced)) {
                        $weiXin->updateCommon('t_consumer_illness',
                            ['consumer_id' => $param['consumerInfoId'], 'delivery_id' => $birthId, 'illness_label' => 'advanced_age'], ['op_status' => 1]);
                        $ff = 1;
                    }
                }
                //判断年龄 - 低龄
                $less = $weiXin->queryCommon('t_consumer_illness',
                    [
                        'consumer_id' => $param['consumerInfoId'],
                        'delivery_id' => $birthId,
                        'illness_label' => 'less_age',
                        'is_delete' => 0,
                        'op_status' => 0,
                    ], 'id');
                if ($age <= 18) {
                    $flag = 1;
                    if (empty($less)) {
                        $weiXin->insertCommon('t_consumer_illness',
                            ['consumer_id' => $param['consumerInfoId'], 'delivery_id' => $birthId, 'illness_label' => 'less_age']);
                        $ff = 1;
                    }
                } else {
                    if (!empty($less)) {
                        $weiXin->updateCommon('t_consumer_illness',
                            ['consumer_id' => $param['consumerInfoId'], 'delivery_id' => $birthId, 'illness_label' => 'less_age'], ['op_status' => 1]);
                        $ff = 1;
                    }
                }

                // 计算BMI
                $bmi = round(CalculatUtil::bmi($param['height'] / 100, $param['pregnancyWeight']), 2);
                $bmiResult = $weiXin->queryCommon('t_consumer_illness',
                    [
                        'consumer_id' => $param['consumerInfoId'],
                        'delivery_id' => $birthId,
                        'illness_label' => 'fat',
                        'is_delete' => 0,
                        'op_status' => 0,
                    ], 'id');
                if ($bmi >= 28) {
                    $flag = 1;
                    if (empty($bmiResult)) {
                        $weiXin->insertCommon('t_consumer_illness',
                            ['consumer_id' => $param['consumerInfoId'], 'delivery_id' => $birthId, 'illness_label' => 'fat']);
                        $ff = 1;
                    }
                } else {
                    if (!empty($bmiResult)) {
                        $weiXin->updateCommon('t_consumer_illness',
                            ['consumer_id' => $param['consumerInfoId'], 'delivery_id' => $birthId, 'illness_label' => 'fat'], ['op_status' => 1]);
                        $ff = 1;
                    }
                }

                if ($flag == 1 && ($consumer['group_label'] == Constant::LOW_RISK_GROUP || $consumer['group_label'] == Constant::OTHER_DISEASE_GROUP)) {
                    // 转组为高危组
                    $weiXin->updateCommon(
                        't_wx_consumer_info',
                        ['id' => $param['consumerInfoId'], 'is_delete' => 0],
                        ['group_label' => Constant::HIGH_RISK_GROUP]
                    );
                    $consumer->group_label = Constant::HIGH_RISK_GROUP;

                    $this->changeGroupUtil($param['consumerInfoId'], Constant::HIGH_RISK_GROUP, $consumer['group_label'], $birthId);
                }

                // 如果ff == 1 更新测评结果结论
                if ($ff == 1) {
                    $answers = $riskScreeningService->getAnswerList($param['consumerInfoId'], $birthId);
                    list($groupItem, $illnesses, $feature, $births) = $evaluationService->getGroupLabel($consumer, $answers, $bmi, $age);
                    $consumerSet = ['group_label' => $groupItem];
                    $deliverySet['group_label'] = $groupItem;
                    if ($births) {
                        $deliverySet['births'] = $births;
                        if (empty($param['births'])) $consumerSet['births'] = $births;
                    }
                    $weiXin->updateCommon(
                        't_wx_consumer_info',
                        ['id' => $param['consumerInfoId'], 'is_delete' => 0],
                        $consumerSet
                    );
                    $evaluationService->doIllness($consumer, $illnesses, $birthId);
                    list($txt, $keyword) = $evaluationService->getSuggestion($consumer, FALSE);
                    $evaluationService->addResult($consumer, $txt, $keyword);
                }

                $localPregnancyWeight = $consumer->pregnancy_weight;
                $localHeight = $consumer->height;
                $localLastMenstrual = $consumer->last_menstrual;
                // 重置孕妇体重数据
                if ($localPregnancyWeight != $param['pregnancyWeight'] || intval($localHeight * 100) !== intval($param['height'] * 100)) {

                    $consumer->pregnancy_weight = $param['pregnancyWeight'];
                    $consumer->height = $param['height'];
                    $weightService->resetCurve($consumerId, $bmi, TRUE, $birthId);
                }

                // 生理周期导致孕周变化
                if ($localLastMenstrual !== $param['lastMenstrual'] || intval($param['pregnancyWeight'] * 100) !== intval($localPregnancyWeight * 100)) {
                    $consumer->last_menstrual = $param['lastMenstrual'];
                    $consumer->pregnancy_weight = $param['pregnancyWeight'];
                    $weightService->resetWeight($consumer, $birthId);

                    // 判断是否发生ogtt模板消息
                    (new EventService())->sendEvent('check_ogtt',
                        ['consumerId' => $param['consumerInfoId'], 'isSendOgtt' => $consumer['is_send_ogtt'], 'lastMenstrual' => $consumer->last_menstrual], $birthId);
                }

                $weiXin->updateCommon('t_answer',
                    ['consumer_id' => $param['consumerInfoId'], 'delivery_id' => $birthId, 'is_delete' => 0, 'question_code' => 41],
                    ['answer' => $param['births']]);
            } else {
                $count = $weiXin->countCommon('t_consumer_pregnancy_weight',
                    ['consumer_id' => $param['consumerInfoId'], 'delivery_id' => $birthId, 'is_delete' => 0, 'op_status' => 0]);

                $bmi = CalculatUtil::bmi($param['height'] / 100, $param['pregnancyWeight']);
                if ($count == 0) {
                    $weightService->resetCurve($consumerId, $bmi, FALSE, $birthId);
                } else {
                    $weightService->resetCurve($consumerId, $bmi, TRUE, $birthId);
                }

                // 重置每周体重
                $consumer->last_menstrual = $param['lastMenstrual'];
                $consumer->pregnancy_weight = $param['pregnancyWeight'];

                $weightService->resetWeight($consumer, $birthId);
            }
        }

        if ($deliverySet) $weiXin->updateCommon('t_delivery_result', ['id' => $birthId], $deliverySet);

        $this->riskIllnessAge($age, $param['consumerInfoId'], $birthId);
        // 进行当日体重处理
        $weightService->day($consumer, date('Y-m-d'), $param['nowWeight'], '', $birthId);

        self::returnMsg();
    }

    /** 方法描述 修改孕妇的末次生理期
     *
     * @param $request
     * @name time
     * @return array
     * @author   zhd
     * @date 2020-08-28 14:41:30
     */
    public function updateConsumerMenstrual(Request $request)
    {

        $param = $request->put();
        if ($param['consumerId'] == NULL || $param['lastMenstrual'] == NULL) {
            self::returnMsg(4400);
        }

        $interventionModel = new InterventionModel();
        $res = $interventionModel->selectConsumerInfo($param['consumerId']);
        if (empty($res)) {
            self::returnMsg(6601);
        }

        $birthId = !empty($param['deliveryId']) ? $param['deliveryId'] : '';
        if (!is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($param['consumerId']);

        if ($res['lastMenstrual'] !== $param['lastMenstrual']) {
            // 若已完成GDM测评 则需要重置孕周体重记录信息
            if ($res['isEvaluation'] == 1) {
                $consumer = new WxConsumerInfoModel();
                $consumer->id = $param['consumerId'];
                $consumer->last_menstrual = $param['lastMenstrual'];
                $consumer->pregnancy_weight = $res['pregnancyWeight'];
                (new WeightService)->resetWeight($consumer, $birthId);
            }

            (new Weixin())->updateCommon('t_wx_consumer_info', ['id' => $param['consumerId']], ['last_menstrual' => $param['lastMenstrual']]);
        }

        self::returnMsg();
    }

    public function changeGroupUtil($consumerId, $group, $originalGroup, $birthId = '')
    {
        if ($group != $originalGroup) {
            $weiXin = new Weixin();
            $weiXin->updateCommon(
                't_wx_consumer_info',
                ['id' => $consumerId, 'is_delete' => 0],
                ['group_label' => $group]
            );
            if (!is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);
            $weiXin->updateCommon('t_delivery_result', ['id' => $birthId], ['group_label' => $group]);

            // 查询用户热卡记录表
            $userKcalSummary = $weiXin->queryCommon('t_user_kcal_summary',
                [
                    'consumer_id' => $consumerId,
                    'delivery_id' => $birthId,
                    'record_date' => date('Y-m-d', time()),
                    'is_delete' => 0,
                ],
                '*'
            );

            if (!empty($userKcalSummary)) {
                $currentDate = date('Y-m-d', time());
                $weiXin->updateCommon('t_user_kcal_summary',
                    [
                        'consumer_id' => $consumerId,
                        'delivery_id' => $birthId,
                        'record_date' => $currentDate
                    ], ['current_group' => $group]);

                // 从新计算推荐热卡
                $res = $weiXin->queryCommonOrder('t_log_intervention',
                    [
                        'consumer_id' => $consumerId,
                        'delivery_id' => $birthId,
                        'is_delete' => 0, 'op_status' => 0
                    ],
                    'id, total_heat totalHeat, physical_activity_level physicalActivityLevel',
                    'id desc'
                );

                if (!empty($res)) {
                    $userInfo = $weiXin->queryCommon('t_wx_consumer_info', ['id' => $consumerId, 'is_delete' => 0], 'height, pregnancy_weight, last_menstrual');
                    $target = (new StudioService())->calculateKcal($userInfo['height'], $userInfo['pregnancy_weight'], $userInfo['last_menstrual'], $res['physicalActivityLevel'], $currentDate);

                    $weiXin->updateCommon('t_user_kcal_summary',
                        ['consumer_id' => $consumerId, 'delivery_id' => $birthId, 'record_date' => $currentDate], ['target_kcal' => $target, 'current_group' => $group]);
                }
            }

            $consumer = WxConsumerInfoRepo::getConsumerBy($consumerId);

            $groupLabelKeys = array_keys(WxConsumerInfoModel::GROUP_LABELS);
            $key = array_search($group, $groupLabelKeys);
            $keyOld = array_search($originalGroup, $groupLabelKeys);

            // 更新文案
            $evaluationService = new EvaluationService();
            if ($key > $keyOld) {
                list($txt, $keyword) = $evaluationService->getSuggestion(
                    $consumer,
                    FALSE,
                    ($key > $keyOld) ? $originalGroup : FALSE
                );
            } else {
                $txt = sprintf(Constant::EXCHANGE_GROUP, WxConsumerInfoModel::GROUP_LABELS[$group]);
                $keyword = [''];
            }

            $evaluationService->addResult($consumer, $txt, $keyword);

            /** 记录转组 */
            $weiXin->insertCommon(
                't_log_group',
                [
                    'group_label' => $group,
                    'original_group_label' => $originalGroup,
                    'consumer_id' => $consumerId,
                    'delivery_id' => $birthId,
                    'create_by' => $this->userInfo['id'],
                    'is_group_change' => $key > $keyOld ? 1 : 0,
                ]
            );
        }
    }

    /**
     * 方法描述 加载健康中心功能列表
     *
     * @param
     * @name time
     * @return
     * @author   zhd
     * @date 2020-12-02 14:30:30
     */
    public function getCenterList(Request $request)
    {

        $consumerId = $request->get("consumerId", '');

        if ($consumerId == '') {
            self::returnMsg(4400);
        }

        $studioService = new StudioService();
        $data = $studioService->getCenterList($consumerId, []);

        self::returnMsg(200, $data);
    }

    /**
     * 方法描述 保存健康中心权限
     *
     * @param $request
     * @name time
     * @author   zhd
     * @date 2020-12-02 17:07:30
     */
    public function saveCenterPermission(Request $request)
    {

        $param = $request->post();

        $consumerId = $param['consumerId'];

        $interventionModel = new InterventionModel();
        $consumerInfo = $interventionModel->selectConsumerInfo($consumerId);
        if (empty($consumerInfo)) {
            self::returnMsg(4411);
        }

        // 删除现有的权限
        $weiXin = new Weixin();
        $weiXin->updateCommon('t_log_center_permission', ['consumer_id' => $consumerId, 'is_delete' => 0], ['is_delete' => 1]);

        // 如果权限数组不为空 则进行批量插入
        if (!empty($param['centerList'])) {
            $uuid = str_replace('-', '', uuid());

            // 查询健康中心权限信息
            $res = $weiXin->queryDataDict('consumer_health_center', 1, 99);
            $resArray = $res->toArray();
            $data = $resArray['data'];

            $center = [];

            if (!empty($data)) {
                foreach ($data as $item => $value) {
                    $center[$value['item_value']] = $value;
                }
            }

            // 查询医院显示权限功能
            $bloodSugarModel = new BloodSugarModel();
            $centerPermission = $bloodSugarModel->selectCommon('t_center_permission_limit', ['hospital_id' => $this->userInfo['hospital_id'], 'is_delete' => 0], 'center_value centerValue, time_limit timeLimit');
            $hospital = [];
            if (!empty($centerPermission)) {
                foreach ($centerPermission as $item => $value) {
                    $hospital[$value['centerValue']] = $value['timeLimit'];
                }
            } else {
                self::returnMsg(4400, [], '医院限时配置未开启，如需开启请联系管理员');
            }

            $insertAll = [];
            $insertString = [];
            foreach ($param['centerList'] as $item => $value) {
                $local = [
                    'operation_token' => $uuid,
                    'consumer_id' => $consumerId,
                    'center_value' => $value,
                    'start_date' => NULL,
                    'end_date' => NULL,
                    'doctor_id' => $this->userInfo['id'],
                    'hospital_id' => $this->userInfo['hospital_id']
                ];
                if ($center[$value]['item_value2'] == 1) {
                    $local['start_date'] = date('Y-m-d', time());
                    $local['end_date'] = date('Y-m-d H:i:s', strtotime("+" . $hospital[$value] . " day"));
                }

                $insertAll[] = $local;
                array_push($insertString, "·" . $center[$value]['item_key']);
            }

            $weiXin->insertAllCommon('t_log_center_permission', $insertAll);

            // 发送用户消息
            $string = '医生已为您开通了以下服务，请点击下方“健康中心”进入，并及时完成相应评估及记录。
            
%s';
            subSendCustomMsg($consumerInfo['openid'], sprintf($string, join("\r\n", $insertString)), 1);
        }

        self::returnMsg();
    }

    public function saveReportSetting(Request $request)
    {

        $param = $request->post();

        $weiXin = new Weixin();

        $weiXin->updateCommon('t_report_permission',
            [
                'rel_outpatient_id' => $this->userInfo['relOutpatientId'],
                'is_delete' => 0,
                'pregnancy_state' => $param['pregnancyState']
            ], ['is_delete' => 1]);

        // 如果权限数组不为空 则进行批量插入
        if (!empty($param['centerList'])) {
            $insertAll = [];
            foreach ($param['centerList'] as $item => $value) {
                $local = [
                    'center_value' => $value,
                    'doctor_id' => $this->userInfo['id'],
                    'rel_outpatient_id' => $this->userInfo['relOutpatientId'],
                    'pregnancy_state' => $param['pregnancyState'],
                ];

                $insertAll[] = $local;
            }

            $weiXin->insertAllCommon('t_report_permission', $insertAll);
        }

        self::returnMsg();
    }

    public function getReportSetting(Request $request)
    {
        $interventionModel = new InterventionModel();
        $pregnant = $interventionModel->queryDataDict('consumer_health_center');
        $progestation = $interventionModel->queryDataDict('consumer_progestation_report');

        $bloodSugarModel = new BloodSugarModel();
        $res = $bloodSugarModel->selectCommon('t_report_permission', ['rel_outpatient_id' => $this->userInfo['relOutpatientId'], 'is_delete' => 0], 'id, center_value centerValue, pregnancy_state pregnancyState');

        $target = [];
        foreach ($res as $item => $value) {
            $target[$value['centerValue']] = $value;
        }

        foreach ($pregnant as $i1 => $v1) {
            if (isset($target[$v1['item_value']])) {
                $pregnant[$i1]['flag'] = 1;
            } else {
                $pregnant[$i1]['flag'] = 0;
            }
        }

        foreach ($progestation as $i1 => $v1) {
            if (isset($target[$v1['item_value']])) {
                $progestation[$i1]['flag'] = 1;
            } else {
                $progestation[$i1]['flag'] = 0;
            }
        }

        $result = [
            Constant::PREGNANCY_STATE[0] => $progestation,
            Constant::PREGNANCY_STATE[1] => $pregnant,
        ];

        self::returnMsg(200, $result);
    }

    public function onOffReport(Request $request)
    {

        $open = $request->post('isOpen', '');
        if ($open === '') {
            self::returnMsg(4400);
        }

        $weiXin = new Weixin();
        $weiXin->updateCommon('t_hospital', ['id' => $this->userInfo['hospital_id']], ['is_use_center' => $open]);

        self::returnMsg();
    }

    public function getReportPermissionStatus(Request $request)
    {

        $weiXin = new Weixin();
        $result = $weiXin->queryCommon('t_hospital', ['id' => $this->userInfo['hospital_id']], 'is_use_center isOpen');

        self::returnMsg(200, $result);
    }

    public function redSignBoth(Request $request)
    {

        $consumerId = $request->get("consumerId", '');
        if ($consumerId == '') {
            self::returnMsg(4400);
        }

        $birthId = $request->get('deliveryId', '');
        if (!is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);
        $now = date('Y-m-d', time());

        $bloodSugarModel = new BloodSugarModel();
        $result = $bloodSugarModel->selectCommon('t_consumer_report_analyze',
            [
                'consumer_id' => $consumerId,
                'delivery_id' => $birthId,
                'report_date' => $now,
                'is_delete' => 0,
                'is_have' => 0,
            ], 'pregnancy_state pregnancyState, consumer_id consumerId, report_type reportType');

        self::returnMsg(200, $result);
    }

    private function riskIllnessAge($age, $consumerId, $birthId = '')
    {
        $weiXin = new Weixin();
        if (!is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);
        // 进行高危疾病标签中 删除 高龄标签
        $riskIllnessId = $weiXin->queryCommon('t_risk_screening_result',
            [
                'consumer_id' => $consumerId,
                'delivery_id' => $birthId,
                'is_delete' => 0
            ], 'id, illness_list, group_label');
        $advancedAge = FALSE;
        $lessAge = FALSE;
        $isRisk = !empty($riskIllnessId) && $riskIllnessId['id'] != NULL ? TRUE : FALSE;
        if (!is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);
        if (!$isRisk) {
            return;
        } else {
            $cc = $weiXin->countCommon('t_risk_screening_illness',
                [
                    'consumer_id' => $consumerId,
                    'delivery_id' => $birthId,
                    'is_delete' => 0,
                    'illness' => 'advanced_age'
                ]);
            if ($cc > 0) $advancedAge = TRUE;

            $la = $weiXin->countCommon('t_risk_screening_illness',
                [
                    'consumer_id' => $consumerId,
                    'delivery_id' => $birthId,
                    'is_delete' => 0,
                    'illness' => 'less_age'
                ]);
            if ($la > 0) $lessAge = TRUE;
        }

        if ($age > 45 && $isRisk && !$advancedAge) {
            $weiXin->insertCommon('t_risk_screening_illness',
                ['consumer_id' => $consumerId, 'delivery_id' => $birthId, 'illness' => 'advanced_age']);
            $illnessList = json_decode($riskIllnessId['illness_list'], TRUE);
            $illnessList['age'] = ['> 45'];

            $weiXin->updateCommon('t_risk_screening_result',
                ['consumer_id' => $consumerId, 'delivery_id' => $birthId, 'is_delete' => 0], [
                    'group_label' => Constant::HIGH_RISK_GROUP,
                    'illness_list' => json_encode($illnessList)
                ]);
        }
        if ($age <= 18 && $isRisk && !$lessAge) {
            $weiXin->insertCommon('t_risk_screening_illness',
                ['consumer_id' => $consumerId, 'delivery_id' => $birthId, 'illness' => 'less_age']);
            $illnessList = json_decode($riskIllnessId['illness_list'], TRUE);
            $illnessList['age'] = ['≤ 18'];

            $weiXin->updateCommon('t_risk_screening_result',
                ['consumer_id' => $consumerId, 'delivery_id' => $birthId, 'is_delete' => 0], [
                    'group_label' => Constant::HIGH_RISK_GROUP,
                    'illness_list' => json_encode($illnessList)
                ]);
        }

        if ($age <= 45 && $isRisk && $advancedAge) {
            $weiXin->updateCommon('t_risk_screening_illness',
                ['consumer_id' => $consumerId, 'delivery_id' => $birthId, 'is_delete' => 0, 'illness' => 'advanced_age'],
                ['is_delete' => 1]);
            $illnessList = json_decode($riskIllnessId['illness_list'], TRUE);
            unset($illnessList['age']);
            $weiXin->updateCommon('t_risk_screening_result',
                ['consumer_id' => $consumerId, 'delivery_id' => $birthId, 'is_delete' => 0], [
                    'group_label' => empty($illnessList) ? Constant::LOW_RISK_GROUP : Constant::HIGH_RISK_GROUP,
                    'illness_list' => json_encode($illnessList)
                ]);
        }
        if ($age > 18 && $isRisk && $lessAge) {
            $weiXin->updateCommon('t_risk_screening_illness',
                ['consumer_id' => $consumerId, 'delivery_id' => $birthId, 'is_delete' => 0, 'illness' => 'less_age'],
                ['is_delete' => 1]);
            $illnessList = json_decode($riskIllnessId['illness_list'], TRUE);
            unset($illnessList['age']);
            $weiXin->updateCommon('t_risk_screening_result',
                ['consumer_id' => $consumerId, 'delivery_id' => $birthId, 'is_delete' => 0], [
                    'group_label' => empty($illnessList) ? Constant::LOW_RISK_GROUP : Constant::HIGH_RISK_GROUP,
                    'illness_list' => json_encode($illnessList)
                ]);
        }
    }


    /**
     * 添加复诊打卡
     */
    public function saveVisit()
    {
        $data = [
            'consumerId' => input('consumerId'),
            'visitTime' => input('visitTime'),
            'timePoint' => input('timePoint'),
        ];
        $validate = new Validate(
            [
                'consumerId' => 'require',
                'visitTime' => 'require|dateFormat:Y-m-d H:i'
            ]
        );
        if (!$validate->check($data)) {
            self::returnMsg(4400);
        }
        $birthId = input('deliveryId', '');
        if (!is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($data['consumerId']);
        $data['relOutpatientId'] = $this->userInfo['relOutpatientId'];

        $result = (new StudioService())->saveVisit($data, $birthId);

        self::returnMsg($result['code'], [], $result['msg']);
    }


    /**
     * 复诊记录列表
     */
    public function visitRecords()
    {
        $data = [
            'consumerId' => input('consumerId'),
            'deliveryId' => input('deliveryId'),
        ];
        $validate = new Validate(
            [
                'consumerId' => 'require'
            ]
        );
        if (!$validate->check($data)) {
            self::returnMsg(4400);
        }

        $result = (new StudioService())->getVisitRecords($data);
        $data = isset($result['data']) ? $result['data'] : [];

        self::returnMsg($result['code'], $data, $result['msg']);
    }


    /**
     * 撤销复诊打卡
     */
    public function revocationVisit()
    {
        $data = [
            'consumerId' => input('consumerId'),
            'id' => input('id'),
        ];
        $validate = new Validate(
            [
                'consumerId' => 'require',
                'id' => 'require'
            ]
        );
        if (!$validate->check($data)) {
            self::returnMsg(4400);
        }

        $result = (new StudioService())->revocationVisit($data);

        self::returnMsg($result['code'], [], $result['msg']);
    }

    /**
     * 切换为妊娠状态
     */
    public function pregnancy()
    {
        $params = [
            'consumerId' => input('consumerId'),
            'registrationNumber' => input('registrationNumber'),
            'lastMenstrual' => input('lastMenstrual'),
            'births' => input('births'),
            'pregnancyWeight' => input('pregnancyWeight'),
            'nowWeight' => input('nowWeight'),
        ];
        $validate = new Validate(
            [
                'consumerId' => 'require',
            ]
        );
        if (!$validate->check($params)) self::returnMsg(4400);

        $interventionModel = new InterventionModel();
        $consumerInfo = $interventionModel->selectConsumerInfo($params['consumerId']);
        if (empty($consumerInfo)) self::returnMsg(5601);

        if ($consumerInfo['pregnancyState'] == Constant::PREGNANCY_STATE[1]) {
            self::returnMsg(71001, [], '您当前已经是孕期状态了');
        }

        $params['height'] = $consumerInfo['height'];
        $result = (new DeliveryService())->pregnancy($params);

        self::returnMsg($result['code'], [], $result['msg']);
    }


    private function riskIllnessBmi($consumerId)
    {

    }
}
