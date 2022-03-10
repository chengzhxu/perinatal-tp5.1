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
        $conModel    = new WxConsumerInfoModel();
        $wxuserInfo  = $wxuserModel->item(['openid' => $user['openid']], 'id');

        if ( !empty($wxuserInfo)) {
            $con = $conModel->item(['user_id' => $wxuserInfo['id']], 'id');

            if ( !empty($con)) {
                return $con['id'];
            }

            return $conModel->insertGetId(['user_id' => $wxuserInfo['id']]);
        }

        $data   = [
            'openid'       => $user['openid'],
            'unionid'      => $user['unionid'],
            'sex'          => $user['sex'],
            'nickname'     => $user['nickname'],
            'province'     => $user['province'],
            'city'         => $user['city'],
            'country'      => $user['country'],
            'head_img_url' => $user['headimgurl'],
            'user_type'    => 1,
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
            'attention_user'   => $consumerId,
            'user_type'        => 2,
            'is_delete'        => 0,
            'attention_source' => $relOutpatientId,
            'source_type'      => 3
        ];

        (new Weixin())->insertCommon('t_attention_all', $filter);

        if (empty($attModel->item($filter))) {
           $attModel::create($filter);
        }
    }


}