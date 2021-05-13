<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2021/5/12 16:37
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\doctor\controller\v1;


use app\common\model\Weixin;
use app\common\service\WeightService;
use app\doctor\model\PregnancyModel;
use app\utils\CalculatUtil;
use app\utils\RemarkUtil;
use think\Request;

class PregnancyController extends UserInfoController
{

    /**
     * 方法描述 孕前孕妇列表
     *
     * @author   zhd
     * @date 2021-05-12 16:38:30
     * @name time
     * @param Request $request
     */
    public function pregnancyList(Request $request)
    {

        /** 校验签名 */
        self::checkSign(
            $this->userInfo['unionid'],
            $this->userInfo['openid'],
            __METHOD__,
            0,
            RemarkUtil::remark(__FUNCTION__)
        );

        $startTime = $request->get("startTime", "");
        $endTime = $request->get("endTime", "");
        $page = $request->get("page", 1);
        $pageSize = $request->get("pageSize", 15);
        $search = $request->get("search", "");

        $str = '1 = 1';
        if ($search != '') {
            $str = 'consumerInfo.real_name like "%' . $search . '%" or consumerInfo.registration_number like "%' . $search . '%"';
        }

        $where = [];
        if ($startTime != '') {
            $where[] = ['consumerInfo.perfect_time', '>=', $startTime];
        }

        if ($endTime != '') {
            $where[] = ['consumerInfo.perfect_time', '<=', $endTime];
        }

        $weiXin = new Weixin();
        $pregnancyModel = new PregnancyModel();
        $result = $pregnancyModel->pregnancyList($where, $str, $this->userInfo['relOutpatientId'], $page, $pageSize);
        $total = $pregnancyModel->countPregnancyList($where, $str, $this->userInfo['relOutpatientId']);
        $resArray = $result->toArray();
        $data = $resArray['data'];
        if (!empty($data)) {
            $weightService = new WeightService();
            foreach ($data as $item => $value) {

                $weight = $weiXin->queryCommonOrder('t_consumer_weight', ['consumer_id' => $value['consumerId'], 'is_delete' => 0], 'weight', 'record_date desc');
                $bmi = round(CalculatUtil::bmi($value['height']  / 100, $weight['weight']), 2);

                $data[$item]['bmi'] = $bmi;
                $data[$item]['age'] = birthday($value['birthDate']);
            }
        }

        self::returnMsg(200, ['page' => getPage($page, $pageSize, $total[0]['total']), 'data' => $data]);
    }


}