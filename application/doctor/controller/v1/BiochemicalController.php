<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2019/10/21 16:49
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\doctor\controller\v1;

use app\common\model\WxUserInfoModel;
use app\consumer\model\BiochemicalModel;
use app\consumer\validate\BiochemicalValidate;
use app\utils\Checkout;
use app\utils\RemarkUtil;
use app\utils\Send;
use think\Request;

/**
 * Class BiochemicalController 医生端生化指标
 *
 * @package app\consumer\controller\v1
 */
class BiochemicalController extends UserInfoController
{

    use Send;
    use Checkout;

    /**
     * 方法描述 查询生化指标列表
     *
     * @author   zhd
     * @date     2019-10-21 16:50:30
     * @param
     * @name time
     */
    public function selectBiochemicalList(Request $request)
    {
        /** 获取当前用户信息 */
        $page = $request->get('page', 1);
        $pageSize = $request->get('pageSize', 10);

        /** 获取查询时间 */
        $startTime = $request->get('startTime');
        $endTime = $request->get('endTime');

        /** 获取时间列表 */
        //$timeType = $request->get('timeType');

        $consumerId = $request->get('consumerId');
        if ($consumerId == null) {
            self::returnMsg(4400);
        }
        /** 校验签名 */
        self::checkSign(
            $this->userInfo['unionid'],
            $this->userInfo['openid'],
            __METHOD__,
            WxUserInfoModel::USER_TYPE_DOCTOR,
            RemarkUtil::remark(__FUNCTION__),
            0
        );

        $biochemicalModel = new BiochemicalModel();

        $data = [
            'results.consumer_id' => $consumerId,
            'report.is_delete'    => 0,
            'report.op_status'    => 0,
            'results.is_delete'   => 0,
            'results.op_status'   => 0,
            'indicator.is_delete' => 0,
            'indicator.op_status' => 0,
        ];
        $str = '';
        /*if ($timeType != null) {
            switch ($timeType) {
                // 1个月内
                case 1:
                    $time = date("Y-m-d", strtotime("-1 month"));
                    break;
                case 2:
                    $time = date("Y-m-d", strtotime("-3 month"));
                    break;
                case 3:
                    $time = date("Y-m-d", strtotime("-6 month"));
                    break;
                default:
                    $time = '';
            }
            $str = "results.report_date >= "."'".$time."'";
        }*/

        if ($startTime != null) {
            $str .= "results.report_date >= "."'".$startTime."'";
        }
        if ($startTime != null && $endTime != null) {
            $str .= "and results.report_date <= "."'".$endTime."'";
        }
        if ($startTime == null && $endTime != null) {
            $str .= "results.report_date <= "."'".$endTime."'";
        }

        /** 查询数据列表 */
        $biochemicalList = $biochemicalModel->selectBiochemicalList($data, $str, $page, $pageSize);
        $array = $biochemicalList->toArray();

        /** count 数据总量 */
        $countBiochemicalList = $biochemicalModel->countBiochemicalList($data, $str);

        self::returnMsg(
            200,
            ['page' => getPage($page, $pageSize, $countBiochemicalList['countNum']), 'data' => $array['data']]
        );
    }

    /**
     * 方法描述  查询生化指标信息
     *
     * @author   zhd
     * @date     2019-10-21 16:50:30
     * @param    Request $request
     * @name             time
     */
    public function selectBiochemicalIndicatorInfo(Request $request)
    {

        $data = $request->get();
        $biochemicalValidate = new BiochemicalValidate();
        if (!$biochemicalValidate->scene('check2')->check($data)) {
            self::returnMsg(4400, [], $biochemicalValidate->getError());
        }

        $consumerId = $request->get('consumerId');
        if ($consumerId == null) {
            self::returnMsg(4400);
        }
        /** 校验签名 */
        self::checkSign(
            $this->userInfo['unionid'],
            $this->userInfo['openid'],
            __METHOD__,
            WxUserInfoModel::USER_TYPE_DOCTOR,
            RemarkUtil::remark(__FUNCTION__),
            0
        );
        $biochemicalModel = new BiochemicalModel();
        $where = [
            'results.consumer_id' => $consumerId,
            'results.report_date' => $data['reportDate'],
            'report.report_code'  => $data['reportCode'],
            'report.is_delete'    => 0,
            'report.op_status'    => 0,
            'results.is_delete'   => 0,
            'results.op_status'   => 0,
            'indicator.is_delete' => 0,
            'indicator.op_status' => 0,
        ];
        $indicatorInfo = $biochemicalModel->selectBiochemicalIndicatorInfo($where);

        if (!empty($indicatorInfo)) {
            foreach ($indicatorInfo as $item => $value) {
                if ($value['userResultValue'] == '0.00'){
                    $indicatorInfo[$item]['userResultValue'] = "";
                }

            }
        }

        self::returnMsg(200, $indicatorInfo);
    }
}