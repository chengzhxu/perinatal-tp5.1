<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2021/11/9 14:50
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\doctor\model;

use think\Db;

class ClinicalModel
{

    public function selectClinical($idList)
    {
        return Db::table('t_clinical_diagnose')
            ->whereIn('consumer_id', $idList)
            ->where(['is_delete' => 0])
            ->field('consumer_id consumerId, clinical_tag clinicalTag, delivery_id deliveryId')
            ->select();
    }


    public function selectClinicalByDelivery($consumerId = 0, $deliveryId = '')
    {
        if ( !$consumerId) return [];
        if ( !is_numeric($deliveryId)) $deliveryId = findConsumerLastDeliveryId($consumerId);

        return Db::table('t_clinical_diagnose')
            ->where('consumer_id', $consumerId)
            ->where('delivery_id', $deliveryId)
            ->where(['is_delete' => 0])
            ->field('consumer_id consumerId, clinical_tag clinicalTag')
            ->select();
    }

}