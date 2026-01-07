<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename：  UserService.php
 * @author：    Clien <clien.chen@doctopia.com.cn>
 * @datetime：  2022/2/16 15:33
 * @license    http://www.doctopia.com.cn/
 * @since      Version 1.0.0
 */

namespace app\consumer\service;

use app\common\model\Weixin;
use app\common\model\WxConsumerInfoModel;
use app\common\model\WxUserInfoModel;
use app\common\model\AttentionModel;
use app\common\service\WeightService;
use app\utils\CalculatUtil;
use app\utils\Constant;

class UserService
{
    /**
     * 创建用户
     * @param array $user
     * @return int|string
     */
    public function createUser(array $user)
    {
        $wxuserModel = new WxUserInfoModel();
        $conModel = new WxConsumerInfoModel();
        $wxuserInfo = $wxuserModel->item(['openid' => $user['openid']], 'id, nickname, head_img_url');

        if (!empty($wxuserInfo)) {
            $set = [];
            if ($user['headimgurl'] && $wxuserInfo['head_img_url'] != $user['headimgurl']) {
                $set['head_img_url'] = $user['headimgurl'];
            }
            if ($user['nickname'] && $wxuserInfo['nickname'] != $user['nickname']) {
                $set['nickname'] = $user['nickname'];
            }
            if ($set) $wxuserModel->updateItem(['id' => $wxuserInfo['id']], $set);

            $con = $conModel->item(['user_id' => $wxuserInfo['id']], 'id');

            if (!empty($con)) {
                return $con['id'];
            }

            return $conModel->insertGetId(['user_id' => $wxuserInfo['id']]);
        }

        $data = [
            'openid' => $user['openid'],
            'unionid' => $user['unionid'],
            'sex' => $user['sex'],
            'nickname' => $user['nickname'],
            'province' => $user['province'],
            'city' => $user['city'],
            'country' => $user['country'],
            'head_img_url' => $user['headimgurl'],
            'user_type' => 1,
        ];
        $userId = $wxuserModel->insertGetId($data);

        return $conModel->insertGetId(['user_id' => $userId]);
    }


    /**
     * 创建患者与门诊的绑定关系
     */
    public function saveAttention($consumerId, $relOutpatientId)
    {
        $attModel = new AttentionModel();

        $filter = [
            'attention_user' => $consumerId,
            'user_type' => 2,
            'is_delete' => 0,
            'attention_source' => $relOutpatientId,
            'source_type' => 3
        ];

        (new Weixin())->insertCommon('t_attention_all', $filter);

        if (empty($attModel->item($filter))) {
            $attModel::create($filter);
        }
    }

    public function saveUserInfo(array $params, array $filter, $birthId = '')
    {
        if (empty($params) || empty($filter)) {
            return FALSE;
        }

        $user = WxConsumerInfoModel::where($filter)->option("resultset_type", "connection")->find();

        if (empty($user)) {
            return FALSE;
        }

        $data = [
//            'last_menstrual'    => $params['lastMenstrual'],
//            'due_date'          => dueDate($params['lastMenstrual']),
//            'birth_date'        => $params['birthDate'],
//            'height'            => $params['height'],
//            'pregnancy_weight'  => $params['pregnancyWeight'],
            'now_weight' => $params['nowWeight'],
//            'born_weight'       => $params['bornWeight'] ?? 0,
//            'profession'        => $params['profession'] ?? '',
//            'educational_level' => $params['educationalLevel'] ?? '',
//            'household_income'  => $params['householdIncome'] ?? 0,
        ];

        if (!empty($params['lastMenstrual'])) {
            $data['last_menstrual'] = $params['lastMenstrual'];
            $data['due_date'] = dueDate($params['lastMenstrual']);
        }
        isset($params['height']) && $data['height'] = $params['height'];
        isset($params['pregnancyWeight']) && $data['pregnancy_weight'] = $params['pregnancyWeight'];
        isset($params['birthDate']) && $data['birth_date'] = $params['birthDate'];
        isset($params['bornWeight']) && $data['born_weight'] = $params['bornWeight'];
        isset($params['profession']) && $data['profession'] = $params['profession'];
        isset($params['educationalLevel']) && $data['educational_level'] = $params['educationalLevel'];

        isset($params['registrationNumber']) && $data['registration_number'] = $params['registrationNumber'];
        isset($params['husbandBirthday']) && $data['husband_birthday'] = $params['husbandBirthday'];
        isset($params['husbandHeight']) && $data['husband_height'] = $params['husbandHeight'];
        isset($params['husbandWeight']) && $data['husband_weight'] = $params['husbandWeight'];
        isset($params['attendingGroup']) && $data['attending_group'] = $params['attendingGroup'];
        isset($params['householdIncome']) && $data['household_income'] = $params['householdIncome'];
        !empty($params['births']) && $data['births'] = intval($params['births']);

        //$userBmi = CalculatUtil::bmi($user['height'], $user['pregnancy_weight']);
        $bmi = 0;
        if (!empty($params['pregnancyWeight']) && !empty($params['height'])) {
            $bmi = CalculatUtil::bmi($params['height'], $params['pregnancyWeight']);
        }

        WxConsumerInfoModel::where($filter)->limit(1)->update($data);
        $deliverySet = ['now_weight' => $params['nowWeight']];
        isset($params['pregnancyWeight']) && $deliverySet['pregnancy_weight'] = $params['pregnancyWeight'];
        !empty($params['lastMenstrual']) && $deliverySet['pregnancy_date'] = $params['lastMenstrual'];
        (new Weixin())->updateCommon('t_delivery_result', ['id' => $birthId], $deliverySet);

        $weightService = new WeightService();

        if ($user['pregnancy_state'] == 'pregnant') {
            $consumer = new WxConsumerInfoModel();
            $consumer->id = $user['id'];

            if ($bmi && ($user['height'] != $params['height'] || $user['pregnancy_weight'] != $params['pregnancyWeight'])) {
                $count = (new Weixin())->countCommon('t_consumer_pregnancy_weight',
                    ['consumer_id' => $user['id'], 'delivery_id' => $birthId, 'is_delete' => 0, 'op_status' => 0]);
                if ($count == 0) {
                    $weightService->resetCurve($user['id'], $bmi, FALSE, $birthId);
                } else {
                    $weightService->resetCurve($user['id'], $bmi, TRUE, $birthId);
                }
            }

            // 重置每周体重
            if (!empty($params['lastMenstrual']) && !empty($params['pregnancyWeight'])) {
                $consumer->last_menstrual = $params['lastMenstrual'];
                $consumer->pregnancy_weight = $params['pregnancyWeight'];
                if ($user['last_menstrual'] !== $consumer->last_menstrual
                    || intval($user['pregnancy_weight'] * 100) !== intval($params['pregnancyWeight'] * 100)) {
                    $weightService->resetWeight($consumer, $birthId);
                }
            }
        }

        // 7.2问卷中的当前体重当作当天记体重的值
        if (!empty($params['lastMenstrual']) && !empty($params['pregnancyWeight'])) {
            $user->last_menstrual = $params['lastMenstrual'];
            $user->pregnancy_weight = $params['pregnancyWeight'];

            $weightService->day($user, date('Y-m-d'), $params['nowWeight'], '', $birthId);
        }

        return TRUE;
    }
}