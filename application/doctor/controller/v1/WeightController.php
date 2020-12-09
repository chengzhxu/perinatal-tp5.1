<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2020/12/4 11:13
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\doctor\controller\v1;


use app\doctor\model\WeightModel;
use app\utils\CalculatUtil;
use think\Request;

class WeightController extends UserInfoController
{

    /**
     * 方法描述 获取体重列表
     *
     * @author   zhd
     * @date 2020-12-04 14:49:30
     * @name time
     * @param Request $request
     */
    public function getWeightList(Request $request)
    {

        $search = $request->get('search', '');
        $page = $request->get('page', 1);
        $pageSize = $request->get('pageSize', 15);

        $raw = ' 1 = 1';
        if ($search != '') {
            $raw = 'consumerInfo.real_name like "%'. $search .'%"  or consumerInfo.registration_number like "%'. $search .'%"';
        }

        $weightModel = new WeightModel();
        $weightList = $weightModel->getWeightList($this->userInfo['relOutpatientId'], $raw, $page, $pageSize);
        $count = $weightModel->countWeightList($this->userInfo['relOutpatientId'], $raw);

        $weightArray = $weightList->toArray();
        $data = $weightArray['data'];

        if (!empty($data)) {
            $idList = array_column($data, 'consumerId');
            $pregnancyWeight = $weightModel->getPregnancyWeight($idList);
            $pregnancy = [];
            foreach ($pregnancyWeight as $item => $value) {
                $pregnancy[$value['consumerId']] = $value;
            }

            foreach ($data as $item => $value) {
                $data[$item]['age'] = $value['birthDate'] != null ? birthday($value['birthDate'], '-') : null;
                $data[$item]['gestationalWeek'] = gestationalWeek($value['lastMenstrual']);
                $data[$item]['bmi'] = round(CalculatUtil::bmi($value['height'] / 100, $value['pregnancyWeight']), 2);
                if (isset($pregnancy[$value['consumerId']])) {
                    $data[$item]['weightChange'] = $pregnancy[$value['consumerId']]['weightChange'];
                    $data[$item]['weightLowLimit'] = $pregnancy[$value['consumerId']]['weightLowLimit'];
                    $data[$item]['weightUpperLimit'] = $pregnancy[$value['consumerId']]['weightUpperLimit'];
                    $data[$item]['screeningDate'] = $pregnancy[$value['consumerId']]['updateTime'];
                }
            }
        }

        self::returnMsg(200, ['page' => getPage($page, $pageSize, $count['num']), 'data' => $data]);
    }

}
