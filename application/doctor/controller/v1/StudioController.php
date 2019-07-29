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


use function Sodium\increment;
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

        if (request()->isGet()) {
            $data = [
                'page'        => input('page'),
                'pageSize'    => input('pageSize'),
                'search'      => input('search'),
                'myConsumer'  => input('myConsumer'),
                'newConsumer' => input('newConsumer'),
                'itemId'      => input('itemId'),
                'dictId'      => input('dictId'),
            ];
            $data['page'] = $data['page'] == null ? 1 : $data['page'];
            $data['pageSize'] = $data['pageSize'] == null ? 15 : $data['pageSize'];
            /** 默认attention_source 为医生id */
            $base = [
                'attention.attention_source' => $this->userInfo['id'],
                'attention.source_type'      => 2,
                'attention.user_type'        => 2,
                'item.is_delete'             => 0,
            ];

            /** 组标签 */
            if ($data['dictId'] != null) {
                $base['consumerInfo.group_label'] = $data['dictId'];
            }
            /** 疾病标签 */
            if ($data['itemId'] != null) {
                $base['consumerInfo.illness_label'] = $data['itemId'];
            }

            /** 是否搜索框搜索 */
            $where = '';
            if ($data['search'] != null) {

                $where = 'consumerInfo.real_name = '.$data['search'].' or consumerInfo.mobile = '.$data['search']
                    .' or consumerInfo.registration_number = '.$data['search'];
            }
            /** 若查看新的病例则 attention_source = 医院id */
            if ($data['myConsumer'] == null && $data['newConsumer'] != null) {
                /** 查询所有的扫过医院二维码的妈妈 */


                //查询t_attention 查看所有扫过本医院的妈妈id
                return self::returnMsg(
                    200,
                    model('Weixin')->selectMotherListForHospital($base, $where, $data['page'], $data['pageSize'])
                );
            }

            //查询t_attention 查看所有扫过本医生的妈妈id
            return self::returnMsg(200, model('Weixin')->selectMotherListForDoctor($base, $where, 1, 15));
        } elseif (request()->isOptions()) {

            return self::returnMsg(200);
        }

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

        /** 查询所有群类型 */
        $group = model('Weixin')->queryDataDict('user_group');
        $array = $group->toArray();
        $arrayGroupHos = $array['data'];
        /** 处理医院的数量 */
        $hospital =
            model('StudioModel')->countGroupNumForHospital($this->userInfo['id'], 1, $this->userInfo['hospital_id']);
        $hosNum = 0;
        if (!empty($hospital) && count($hospital) > 0) {
            if (!empty($group)) {
                foreach ($arrayGroupHos as $item => $value) {
                    foreach ($hospital as $item1 => $value1) {
                        if ($value['item_value'] == $value1['groupName']) {
                            $arrayGroupHos[$item]['num'] = $value1['num'];
                            $hosNum += $value1['num'];
                        } else {
                            $arrayGroupHos[$item]['num'] = 0;
                        }
                    }
                }
            }
        } else {
            foreach ($arrayGroupHos as $item => $value) {
                $arrayGroupHos[$item]['num'] = 0;
            }
        }
        $plusOneHos = arrayPlusOne($arrayGroupHos);
        $plusOneHos[0] = [
            'item_key'   => 'all',
            "item_value" => "全部组",
            "num"        => $hosNum,
            'sort'       => 0,
        ];

        /** 处理医生的数量 */
        $arrayGroup = $array['data'];
        $myDoctor = model('StudioModel')->countGroupNumForDoctor($this->userInfo['id'], 2);
        $docNum = 0;

        if (!empty($myDoctor) && count($myDoctor) > 0) {
            if (!empty($group)) {
                foreach ($arrayGroup as $item => $value) {
                    foreach ($myDoctor as $item1 => $value1) {
                        if ($value['item_value'] == $value1['groupName']) {
                            $arrayGroup[$item]['num'] = $value1['num'];
                            $docNum += $value1['num'];
                        } else {
                            $arrayGroup[$item]['num'] = 0;
                        }
                    }
                }
            }
        } else {
            foreach ($arrayGroup as $item => $value) {
                $arrayGroup[$item]['num'] = 0;
            }
        }
        $plusOne = arrayPlusOne($arrayGroup);
        $plusOne[0] = [
            'item_key'   => 'all',
            "item_value" => "全部组",
            "num"        => $docNum,
            'sort'       => 0,
        ];

        return self::returnMsg(200, ['hospital' => $plusOneHos, 'doctor' => $plusOne]);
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

        $res = model('StudioModel')->selectConsumerInfo($consumerId);
        if (empty($res)) {
            return self::returnMsg(4411);
        } else {
            $userInfo = $res[0];
            //TODO 根据出生日期算出年龄
            $age = birthday($userInfo['birthDate'], '-');
            $userInfo['age'] = $age;
            //TODO 根据末次生理期算出孕周，预产期
            $gestationalWeek = gestationalWeek($userInfo['lastMenstrual']);
            $userInfo['gestationalWeek'] = $gestationalWeek;
            //TODO 取医生的医院信息，科室信息返回数据
            $hospitalName = model('Weixin')->queryCommon(
                't_hospital',
                ['id' => $this->userInfo['hospital_id'], 'is_delete' => 0],
                'name hospitalName'
            );
            $userInfo['hospitalName'] = $hospitalName['hospitalName'];
            $userInfo['department'] = $this->userInfo['department'];

            return self::returnMsg(200, $userInfo);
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
            'consumerId' => input('consumerId')
        ];
        $validate = new Validate(
            [
                'consumerId' => 'require',
            ]
        );
        if (!$validate->check($data)) {
            return self::returnMsg(4400);
        }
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
        }

        return self::returnMsg();
    }

    /**
     * 方法描述  转组
     *
     * @author   zhd
     * @date     2019-07-27 16:06:30
     * @param    * @param $consumerId
     * @param $itemId
     * @name  time
     * @param $consumerId 消费者id
     * @param $itemId     组id
     * @return \think\response\Json
     */
    public function updateGroupLabel($consumerId, $itemId)
    {
        /** 查询该组是否存在 */
        $itemValue = model('Weixin')->queryCommon('sys_dict_item', ['id' => $itemId, 'is_delete' => 0], 'item_value');
        if (!empty($itemValue) && $itemValue['item_value'] != null) {

            /** 查询目标用户当前的组类型 */
            $groupLabel = model('Weixin')->queryCommon(
                't_wx_consumer_info',
                ['id' => $consumerId, 'is_delete' => 0],
                'group_label'
            );
            if (empty($groupLabel) || $groupLabel['group_label'] == null || $groupLabel['group_label'] != $itemId) {
                model('Weixin')->updateCommon(
                    't_wx_consumer_info',
                    ['id' => $consumerId, 'is_delete' => 0],
                    ['group_label' => $itemId]
                );
                /** 记录转组 */
                model('')->insertCommon(
                    'log_group',
                    [
                        'group_label'          => $itemId,
                        'original_group_label' => $itemValue['item_value'],
                        'consumerId'           => $consumerId,
                        'create_by'            => $this->userInfo['id'],
                    ]
                );
            }

            return self::returnMsg(200, ['groupLabel' => $itemValue['item_value']]);
        } else {

            return self::returnMsg(4400);
        }

    }
}