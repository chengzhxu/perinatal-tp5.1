<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2021/11/9 14:27
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\doctor\controller\v1;

use app\common\model\Weixin;
use app\doctor\validate\ClinicalValidate;
use app\utils\RemarkUtil;
use think\Request;

class ClinicalController extends UserInfoController
{

    /**
     * 方法描述 添加临床信息
     *
     * @param Request $request
     * @author   zhd
     * @date 2021-11-09 14:37:30
     * @name time
     */
    public function addClinical(Request $request)
    {

        $param            = $request->post();
        $clinicalValidate = new ClinicalValidate();
        // 校验参数
        if ( !$clinicalValidate->scene('scene')->check($param)) {
            self::returnMsg(4400, [], $clinicalValidate->getError());
        }

        $weiXin = new Weixin();
        // $weiXin->updateCommon('t_clinical_diagnose', ['consumer_id' => $param['consumer_id'], 'is_delete' => 0], ['is_delete' => 1]);
        $insertAll = [];
        $birthId   = (isset($param['deliveryId']) && is_numeric($param['deliveryId']))
            ? $param['deliveryId'] : findConsumerLastDeliveryId($param['consumerId']);
        foreach ($param['clinicalList'] as $item => $value) {
            $insertAll[] = [
                'consumer_id'  => $param['consumerId'],
                'delivery_id'  => $birthId,
                'doctor_id'    => $this->userInfo['id'],
                'clinical_tag' => $value,
            ];
        }

        $weiXin->insertAllCommon('t_clinical_diagnose', $insertAll);

        self::returnMsg();
    }


    /**
     * 方法描述 删除临床信息
     *
     * @param Request $request
     * @author   zhd
     * @date 2021-11-09 14:39:30
     * @name time
     */
    public function removeClinical(Request $request)
    {

        $param            = $request->put();
        $clinicalValidate = new ClinicalValidate();
        // 校验参数
        if ( !$clinicalValidate->scene('remove')->check($param)) {
            self::returnMsg(4400, [], $clinicalValidate->getError());
        }

        $birthId = (isset($param['deliveryId']) && is_numeric($param['deliveryId']))
            ? $param['deliveryId'] : findConsumerLastDeliveryId($param['consumerId']);
        $weiXin  = new Weixin();
        $weiXin->updateCommon('t_clinical_diagnose',
            ['consumer_id' => $param['consumerId'], 'delivery_id' => $birthId, 'clinical_tag' => $param['clinicalTag'], 'is_delete' => 0],
            ['is_delete' => 1]);

        self::returnMsg();
    }
}