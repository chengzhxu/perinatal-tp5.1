<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2020/12/2 14:33
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\common\service;


use app\common\model\Weixin;
use app\consumer\model\BloodSugarModel;

class StudioService
{

    /**
     * 方法描述 获取健康中心列表权限数据
     *
     * @author   zhd
     * @date 2020-12-02 14:34:30
     * @param
     * @name time
     */
    public function getCenterList($consumerId)
    {

        // 查询健康中心列表
        $weiXin = new Weixin();

        $count = $weiXin->countCommon('t_attention', ['attention_source' => 5, 'source_type' => 3, 'attention_user' => $consumerId, 'user_type' => 2]);

        $res = $weiXin->queryDataDict('consumer_health_center', 1, 99);
        $resArray = $res->toArray();
        $data = $resArray['data'];

        // TODO 对除北京的医院限制
        if ($count == 0) {

            foreach ($data as $item => $value) {
                $data[$item]['flag'] = 1;
            }

            return $data;
        }

        // 查询用户权限列表数据
        $bloodSugarModel = new BloodSugarModel();
        $centerPermission = $bloodSugarModel->selectCommon('t_log_center_permission', ['consumer_id' => $consumerId, 'is_delete' => 0], 'center_value centerValue, start_date startDate, end_date endDate');

        $center = [];

        if (!empty($centerPermission)) {
            foreach ($centerPermission as $item => $value) {
                $center[$value['centerValue']] = $value;
            }
        }

        // 判断是否具有权限
        foreach ($data as $item => $value) {
            if (isset($center[$value['item_value']])) {
                $date = date('Y-m-d', time());
                $local = $center[$value['item_value']];
                if (($value['item_value2'] == 1 && $date >= $local['startDate'] && $date <= $local['endDate']) || $value['item_value2'] == 0) {
                    $data[$item]['flag'] = 1;
                } else {
                    $data[$item]['flag'] = 0;
                }
            } else {
                $data[$item]['flag'] = 0;
            }
        }

        return $data;
    }

}
