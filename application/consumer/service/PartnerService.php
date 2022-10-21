<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename：  PartnerService.php
 * @author：    Clien <clien.chen@doctopia.com.cn>
 * @datetime：  2021/12/7 10:35
 * @license    http://www.doctopia.com.cn/
 * @since      Version 1.0.0
 */

namespace app\consumer\service;

use app\common\model\AttentionModel;
use app\common\model\WxConsumerInfoModel;
use app\common\model\Weixin;
use app\common\model\WxUserInfoModel;
use think\facade\Cache;
use app\utils\Constant;

class PartnerService
{
    /**
     * 合作渠道用户注册
     * @param $params
     * @return array
     */
    public function channelUserRegister($params)
    {
        if (empty($params['openid']) || empty($params['mobile']) || !isset($params['realName'])
            || empty($params['registrationNumber']) || empty($params['relOutpatientId'])) {
            return ['code' => 71040, 'data' => [], 'msg' => '请检查参数'];
        }

        $userModel = new WxConsumerInfoModel();
        $userInfo  = $userModel->item(['mobile' => $params['mobile']], 'id');

        if ( !empty($userInfo)) {
            $userId      = $userInfo['id'];
            $attentionId = $this->saveAttention($userId, $params['relOutpatientId']);
        } else {
            $wxuserModel = (new WxUserInfoModel());
            $wxUserId    = $wxuserModel->insertGetId([
                'openid'         => $params['openid'],
                'unionid'        => $params['openid'],
                'user_type'      => 1,
                'operate_remark' => '合作渠道注册用户'
            ]);

            $data = [
                'mobile'              => $params['mobile'],
                'real_name'           => $params['realName'],
                'registration_number' => $params['registrationNumber'],
                'register_status'     => 1,
                'pregnancy_state'     => Constant::PREGNANCY_STATE[1],
                'reg_time'            => date("Y-m-d H:i:s"),
                'user_id'             => $wxUserId
            ];

            $userId      = $userModel->insertGetId($data);
            $attentionId = $this->saveAttention($userId, $params['relOutpatientId']);
        }

        $token = $this->createUserToken($userId);

        return ['code' => 200, 'data' => ['token' => $token, 'attentionId' => $attentionId], 'msg' => 'success'];

    }

    /**
     * 创建患者与门诊的绑定关系
     */
    public function saveAttention($consumerId, $relOutpatientId)
    {
        $attModel = new AttentionModel();

        $filter = [
            'attention_user'   => $consumerId,
            'user_type'        => 2,
            'is_delete'        => 0,
            'attention_source' => $relOutpatientId,
            'source_type'      => 3
        ];

        $item = $attModel->item($filter);

        $filter['remark'] = '合作渠道注册';

        (new Weixin())->insertCommon('t_attention_all', $filter);

        if (empty($item)) {
            return $attModel->insertGetId($filter);
        }

        return $item['id'];
    }

    public function createUserToken($userId, $userType = 1, $expireTimes = 0)
    {
        if ( !$expireTimes) $expireTimes = 3600 * 4;
        $token = str_replace('-', '', uuid());
        Cache::store('redis')->set(
            sprintf(Constant::REDIS_CONSUMER_TOKEN, $token),
            $userId,
            $expireTimes
        );

        (new Weixin())->insertCommon('t_log_token',
            ['token' => $token, 'user_id' => $userId, 'openid' => $userId, 'user_type' => $userType]
        );

        return $token;
    }
}