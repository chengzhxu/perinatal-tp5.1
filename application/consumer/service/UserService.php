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

use app\common\model\WxConsumerInfoModel;
use app\common\model\WxUserInfoModel;

class UserService
{
    public function createUser(array $user)
    {
        $wxuserModel = new WxUserInfoModel();
        $conModel    = new WxConsumerInfoModel();
        $wxuserInfo  = $wxuserModel->item(['openid' => $user['openid']]);

        if ( !empty($wxuserInfo)) {
            $con = $conModel->item(['user_id' => $wxuserInfo['id']]);

            if (empty($con)) {
                $conModel->save(['user_id' => $wxuserInfo['id']]);
            }

        } else {

            $data = [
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
            $wxuserModel::create($data);

            $conModel->save(['user_id' => $wxuserModel->id]);
        }
    }

}