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


use app\common\model\WxConsumerInfoModel;
use app\common\service\EvaluationService;
use app\doctor\repo\WxConsumerInfoRepo;
use app\utils\Constant;
use app\utils\RemarkUtil;
use function Sodium\increment;
use think\Request;
use think\Validate;

class StudioController extends UserInfoController
{
    /**
     * 方法描述 => 查询工作室妈妈列表
     *
     * @author   zhd
     * @date     2019-07-22 20:48:30
     * @param
     */
    public function motherList()
    {

        if ($this->userInfo['verify_status'] != 3) {
            self::returnMsg(4409);
        }
        $data = [
            'page'     => input('page'),
            'pageSize' => input('pageSize'),
            'search'   => input('search'),
            'type'     => input('type'),
            'illness'  => input('itemKey') == 'all' ? '' : input('illness'),
            'group'    => input('dictKey') == 'all' ? '' : input('group'),
        ];
        /** 校验签名 */
        self::checkSign(
            $this->userInfo['unionid'],
            $this->userInfo['openid'],
            __METHOD__,
            0,
            RemarkUtil::remark(__FUNCTION__),
            0
        );
        $data['page'] = $data['page'] == null ? 1 : $data['page'];
        $data['pageSize'] = $data['pageSize'] == null ? 15 : $data['pageSize'];
        $data['type'] = $data['type'] == null ? 'myConsumer' : $data['type'];
        /** 默认attention_source 为医生id */
        // 查询读权限
        $permissions = model('Weixin')->queryCommon(
            't_position_permissions',
            ['position_id' => $this->userInfo['positional_id'], 'is_delete' => 0, 'type' => 0],
            'permissions_value'
        );
        if (empty($permissions) || $permissions['permissions_value'] == null) {
            self::returnMsg(5007);
        }
        $base = [];
        /** 组标签 */
        if ($data['group'] != null) {
            $base['consumerInfo.group_label'] = $data['group'];
        }
        /** 疾病标签 */
        if ($data['illness'] != null) {
            $base['illness.illness_label'] = $data['illness'];
        }
        /** 是否搜索框搜索 */
        $where = '';
        if ($data['search'] != null) {

            $where = 'consumerInfo.real_name like "%'.$data['search'].'%" or consumerInfo.mobile like "%'
                .$data['search'].'%" or consumerInfo.registration_number like "%'.$data['search'].'%"';
        }
        switch ($permissions['permissions_value']) {
            case 0:
                // 查询全国所有的妈妈列表
                if ($data['type'] == 'myConsumer') {
                    $isNull = 'consumerInfo.rel_doctor_id IS NOT NULL';
                }
                /** 若查看新的病例则 attention_source = 医院id */
                if ($data['type'] == 'newConsumer') {
                    $isNull = 'consumerInfo.rel_doctor_id IS NULL';
                }
                $result = model('StudioModel')->selectMotherListNational(
                    $base,
                    $where,
                    $isNull,
                    $data['page'],
                    $data['pageSize']
                );
                break;
            case 1:
                // 查询本医院的妈妈列表
                if ($data['type'] == 'myConsumer') {
                    $isNull = 'consumerInfo.rel_doctor_id IS NOT NULL';
                    $result = model('StudioModel')->selectMotherListHospital(
                        $this->userInfo['hospital_id'],
                        $base,
                        $where,
                        $isNull,
                        $data['page'],
                        $data['pageSize']
                    );
                }
                /** 若查看新的病例则 attention_source = 医院id */
                if ($data['type'] == 'newConsumer') {
                    $base['attention_source'] = $this->userInfo['hospital_id'];
                    $result = model('StudioModel')->selectMotherListForHospital(
                        ['attention.attention_source' => $this->userInfo['hospital_id']],
                        $base,
                        $where,
                        $data['page'],
                        $data['pageSize']
                    );
                }
                break;
            case 2:
                // 查询本人的妈妈列表
                // 查看我的病例
                if ($data['type'] == 'myConsumer') {
                    $result = model('StudioModel')->selectMotherListForDoctor(
                        ['attention_source' => $this->userInfo['id']],
                        $base,
                        $where,
                        $data['page'],
                        $data['pageSize']
                    );
                }
                /** 若查看新的病例则 attention_source = 医院id */
                if ($data['type'] == 'newConsumer') {
                    $baseTwo['attention_source'] = $this->userInfo['hospital_id'];
                    $result = model('StudioModel')->selectMotherListForHospital(
                        ['attention.attention_source' => $this->userInfo['hospital_id']],
                        $base,
                        $where,
                        $data['page'],
                        $data['pageSize']
                    );
                }
                break;
        }
        //trace($result);
        $resArray = $result->toArray();
        $data = $resArray['data'];
        //trace($data);
        $page = [];
        if (!empty($data)) {
            foreach ($data as $item => $value) {
                if ($value['illnessLabel'] != null) {
                    $data[$item]['illnessLabelArray'] = explode(',', $value['illnessLabel']);
                } else {
                    $data[$item]['illnessLabelArray'] = [];
                }
                if ($value['birthDate'] != null) {
                    $data[$item]['age'] = birthday($value['birthDate'], '-');
                } else {
                    $data[$item]['age'] = null;
                }
            }
            $page = getPage($resArray['current_page'], $resArray['per_page'], $resArray['total']);
        }

        // 返回结果
        self::returnMsg(200, ['page' => $page, 'data' => $data]);
    }

    /**
     * 方法描述 count组人数
     *
     * @author   zhd
     * @date     2019-07-23 20:19:30
     * @param
     * @name time
     */
    public function countGroupNum()
    {
        if ($this->userInfo['verify_status'] != 3) {
            self::returnMsg(4409);
        }
        /** 校验签名 */
        self::checkSign(
            $this->userInfo['unionid'],
            $this->userInfo['openid'],
            __METHOD__,
            0,
            RemarkUtil::remark(__FUNCTION__),
            0
        );
        /** 查询所有群类型 */
        $group = model('Weixin')->queryDataDict(Constant::USER_GROUP);
        $array = $group->toArray();
        $arrayGroup = $array['data'];

        // 查询读权限
        $permissions = model('Weixin')->queryCommon(
            't_position_permissions',
            ['position_id' => $this->userInfo['positional_id'], 'is_delete' => 0, 'type' => 0],
            'permissions_value'
        );
        if (empty($permissions) || $permissions['permissions_value'] == null) {
            self::returnMsg(5007);
        }
        $numArray = [];
        switch ($permissions['permissions_value']) {
            case 0:
                // 查询全国的医生
                $where = 'rel_doctor_id is not null';
                $numArray = model('StudioModel')->countGroupNumForNational($where);
                $where = 'rel_doctor_id is null';
                $hospitalNum = model('StudioModel')->countGroupNumForNational($where);
                break;
            case 1:
                $numArray = model('StudioModel')->countGroupNumMyNum($this->userInfo['hospital_id']);

                $hospitalNum =
                    model('StudioModel')->countGroupNumForHospital($this->userInfo['hospital_id']);
                break;
            case 2:
                $numArray = model('StudioModel')->countGroupNumDoctor($this->userInfo['id']);
                $hospitalNum =
                    model('StudioModel')->countGroupNumForHospital($this->userInfo['hospital_id']);
                break;
        }
        /** 处理医生的数量 */
        $doctorGroupNum = $this->foreachArray($numArray, $arrayGroup);
        /** 处理医院的数量 */
        $hospitalGroupNum = $this->foreachArray($hospitalNum, $arrayGroup);

        /** count 医生组的全部人数 */
        $doctorNum = $this->countNum($doctorGroupNum);
        /** count 医院的全部人数 */
        $hospitalNum = $this->countNum($hospitalGroupNum);

        $doctorGroupNumPlusOne = arrayPlusOne($doctorGroupNum);
        $doctorGroupNumPlusOne[0] = [
            'itemId'     => -1,
            'dictId'     => -1,
            'item_key'   => '',
            "item_value" => "全部组",
            "num"        => $doctorNum,
            'sort'       => 0,
        ];

        $hospitalNumPlusOne = arrayPlusOne($hospitalGroupNum);
        $hospitalNumPlusOne[0] = [
            'itemId'     => -1,
            'dictId'     => -1,
            'item_key'   => '',
            "item_value" => "全部组",
            "num"        => $hospitalNum,
            'sort'       => 0,
        ];
        $i = 7;
        foreach ($doctorGroupNumPlusOne as $item => $value) {
            $doctorGroupNumPlusOne[$item]['flag'] = $i;
            $i--;
        }
        $i = 7;
        foreach ($hospitalNumPlusOne as $item => $value) {
            $hospitalNumPlusOne[$item]['flag'] = $i;
            $i--;
        }
        self::returnMsg(200, ['hospital' => $hospitalNumPlusOne, 'doctor' => $doctorGroupNumPlusOne]);
    }

    /**
     * 方法描述 循环数组
     *
     * @author   zhd
     * @date     2019-08-06 11:10:30
     * @param $numArray      目标数组
     * @param $arrayGroupHos 模板数组
     * @return mixed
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
     * @author   zhd
     * @date     2019-08-06 11:10:30
     * @param    $array
     * @name     time
     * @return int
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
     * @author   zhd
     * @date     2019-07-27 15:45:30
     * @param    * @param $consumerId
     * @name  time
     * @param $consumerId 消费者id
     * @return \think\response\Json
     */
    public function selectConsumerInfo($consumerId)
    {
        if ($this->userInfo['verify_status'] != 3) {
            self::returnMsg(4409);
        }
        /** 校验签名 */
        self::checkSign(
            $this->userInfo['unionid'],
            $this->userInfo['openid'],
            __METHOD__,
            0,
            RemarkUtil::remark(__FUNCTION__),
            0
        );
        $res = model('StudioModel')->selectConsumerInfo($consumerId);
        if (empty($res)) {
            self::returnMsg(4411);
        } else {
            if ($res[0]['isEvaluation'] == 0) {
                self::returnMsg(6004);
            }
            // 查询改权限
            $permissions = model('Weixin')->queryCommon(
                't_position_permissions',
                ['position_id' => $this->userInfo['positional_id'], 'is_delete' => 0, 'type' => 1],
                'permissions_value'
            );
            /** 0 = 只显示 测评问卷 和 体重曲线 */
            $flag = 0;
            /** 0 = 确认就诊不显示 */
            $value = 0;

            switch ($permissions['permissions_value']) {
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
            }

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
            $userInfo['department'] = $this->userInfo['department'];
            $userInfo['flag'] = $flag;
            $userInfo['value'] = $value;

            /** 干预指导是否可点 0：不可点击 */
            $intervention = 0;
            if ($userInfo['groupLabel'] != '其他疾病组') {
                $intervention = 1;
            }
            $userInfo['intervention'] = $intervention;

            $illnessArray = explode(',', $userInfo['illnessLabel']);
            foreach ($illnessArray as $item => $value) {
                $userInfo['illnessArray'][$item] = $value;
            }

            self::returnMsg(200, $userInfo);
        }
    }

    /**
     * 方法描述 确认就诊
     *
     * @author   zhd
     * @date     2019:07:29 15:54:30
     * @param    * @param $consumerId
     * @param $doctorId
     * @name  time
     * @param $consumerId 消费者id
     * @param $doctorId   医生id
     * @return \think\response\Json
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
        if ($this->userInfo['verify_status'] != 3) {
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
        /** 校验签名 */
        self::checkSign(
            $this->userInfo['unionid'],
            $this->userInfo['openid'],
            __METHOD__,
            0,
            RemarkUtil::remark(__FUNCTION__),
            0
        );
        $res = model('Weixin')->queryCommon(
            't_attention',
            [
                'attention_user'   => $data['consumerId'],
                'user_type'        => 2,
                'attention_source' => $this->userInfo['id'],
                'source_type'      => 2,
                'is_delete'        => 0,
            ],
            'id'
        );
        if (empty($res) && $res['id'] == null) {
            model('Weixin')->insertCommon(
                't_attention',
                [
                    'attention_user'   => $data['consumerId'],
                    'user_type'        => 2,
                    'attention_source' => $this->userInfo['id'],
                    'source_type'      => 2,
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
     * @author   zhd
     * @date     2019-07-27 16:06:30
     * @param  EvaluationService $evaluationService
     * @return void
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     */
    public function updateGroupLabel(EvaluationService $evaluationService)
    {
        $data = [
            'consumerId' => input('consumerId'),
            'itemKey'    => input('itemKey'),
        ];
        $validate = new Validate(
            [
                'consumerId' => 'require',
                'itemKey'    => 'require',
            ]
        );
        if (!$validate->check($data)) {
            self::returnMsg(4400);
        }

        if ($this->userInfo['verify_status'] != 3) {
            self::returnMsg(4409);
        }
        /** 校验签名 */
        self::checkSign(
            $this->userInfo['unionid'],
            $this->userInfo['openid'],
            __METHOD__,
            0,
            RemarkUtil::remark(__FUNCTION__),
            0
        );

        /** 查询该组是否存在 */
        $itemValue =
            model('Weixin')->queryCommon(
                't_sys_dict_item',
                ['item_key' => $data['itemKey'], 'is_delete' => 0],
                'item_value'
            );
        if (!empty($itemValue) && $itemValue['item_value'] != null) {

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
            if (empty($groupLabel) || $groupLabel['group_label'] == null
                || $groupLabel['group_label'] != $data['itemKey']
            ) {
                model('Weixin')->updateCommon(
                    't_wx_consumer_info',
                    ['id' => $data['consumerId'], 'is_delete' => 0],
                    ['group_label' => $data['itemKey']]
                );

                /**
                 * @author Dylan
                 */
                $consumer = WxConsumerInfoRepo::getConsumerBy($data['consumerId']);

                $groupLabelKeys = array_keys(WxConsumerInfoModel::GROUP_LABELS);
                $key = array_search($data['itemKey'], $groupLabelKeys);
                $keyOld = array_search($groupLabel['group_label'],$groupLabelKeys);

                // 更新文案
                list($txt, $keyword) = $evaluationService->getSuggestion($consumer, true, ($key > $keyOld) ? $groupLabel['group_label'] : false);
                $evaluationService->addResult($consumer, $txt, $keyword);


                /** 记录转组 */
                model('Weixin')->insertCommon(
                    't_log_group',
                    [
                        'group_label'          => $data['itemKey'],
                        'original_group_label' => $groupLabel['group_label'],
                        'consumer_id'          => $data['consumerId'],
                        'create_by'            => $this->userInfo['id'],
                        'is_group_change'      => $key > $keyOld ? 1 : 0
                    ]
                );
            }

            self::returnMsg(200, ['groupLabel' => $itemValue['item_value']]);
        } else {
            self::returnMsg(4400);
        }
    }
}
