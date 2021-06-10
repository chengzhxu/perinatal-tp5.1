<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2021/5/31 14:30
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\common\service;


use app\common\model\Weixin;

class SignService
{

    /**
     * 方法描述
     *
     * @author   zhd
     * @date 2021-05-31 14:33:30
     * @param $consumerId
     * @param $targetId
     * @param $type
     * @param $sign
     * @param int $isOnly
     * @name time
     */
    public function operationSign($consumerId, $targetId, $type, $sign, $isOnly = 0)
    {

        $weiXin = new Weixin();
        $where = [
            'consumer_id' => $consumerId,
            'sign_type' => $type,
            'is_delete' => 0
        ];

        $insert = [
            'consumer_id' => $consumerId,
            'sign_type' => $type,
            'is_sign' => $sign
        ];
        if ($isOnly == 1) {

        } else {
            $where['target_id'] = $targetId;
            $insert['target_id'] = $targetId;
        }

        $c = $weiXin->countCommon('t_sign_center', $where);
        if ($c == 0) {
            $weiXin->insertCommon('t_sign_center', $insert);
        } else {
            $weiXin->updateCommon('t_sign_center', $where, ['is_sign' => $sign]);
        }

        return true;
    }

    public function cancelSign($consumerId, $signId)
    {

        $weiXin = new Weixin();
        $weiXin->updateCommon('t_sign_center', $where, ['is_sign' => $sign]);

        return true;
    }
}