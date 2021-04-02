<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2021/4/2 14:25
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\doctor\controller\v1;


use app\doctor\model\RiskScreeningModel;
use app\utils\CalculatUtil;
use app\utils\RemarkUtil;
use think\Request;

class RiskScreeningController extends UserInfoController
{

    /**
     * 方法描述 高危因素筛查列表
     *
     * @author   zhd
     * @date 2021-04-02 16:55:30
     * @param Request $request
     * @name time
     * @param Request $request
     */
    public function RiskScreeningList(Request $request)
    {

        $search = $request->get('search', '');
        $page = $request->get('page', 1);
        $pageSize = $request->get('pageSize', 15);

        /** 校验签名 */
        self::checkSign(
            $this->userInfo['unionid'],
            $this->userInfo['openid'],
            __METHOD__,
            0,
            RemarkUtil::remark(__FUNCTION__),
            0
        );

        $raw = ' 1 = 1';
        if ($search != '') {
            $raw = 'consumerInfo.real_name like "%'. $search .'%"  or consumerInfo.registration_number like "%'. $search .'%"';
        }

        $riskScreeningModel = new RiskScreeningModel();
        $data = $riskScreeningModel->riskScreeningList($raw, $this->userInfo['relOutpatientId'], $page, $pageSize);
        $array = $data->toArray();
        $res = $array['data'];

        $total = $riskScreeningModel->countRiskScreeningList($raw, $this->userInfo['relOutpatientId']);
        $page = getPage($data['page'], $data['pageSize'], $total[0]['total']);

        if (!empty($res)) {
            foreach ($res as $item => $value) {
                $res[$item]['age'] = birthday($value['birthDate'], '-');
                // 根据末次生理期算出孕周，预产期
                $gestationalWeek = gestationalWeek($value['lastMenstrual']);
                $res[$item]['gestationalWeek'] = $gestationalWeek;
                $res[$item]['bmi'] = round(CalculatUtil::bmi($value['height'] / 100, $value['pregnancyWeight']), 2);
            }
        }

        self::returnMsg(200, ['page' => $page, 'data' => $res]);
    }
}