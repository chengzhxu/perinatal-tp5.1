<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2020/9/14 13:45
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\admin\controller\v1;


use app\admin\model\DataShowModel;
use app\common\model\Weixin;
use app\utils\AdminSend;
use app\utils\CommonUtil;
use think\Controller;
use think\Request;

class DataShowController extends Controller
{

    use AdminSend;

    public function getDataShow(Request $request)
    {

        $page = $request->get('page', 1);
        $pageSize = $request->get('pageSize', 15);

        $hospitalName = $request->get('hospitalName', '');
        $province = $request->get('province', '');
        $numOrder = $request->get('numOrder', '1');

        $map = [];
        if ($hospitalName != '') {
            $map['hospitalName'] = $hospitalName;
        }

        if ($province != '') {
            $map['province'] = $province;
        }

        $order = 'regConsumerNum desc';
        if ($numOrder == 2) {
            $order = 'regConsumerNum asc';
        }

        $dataShowModel = new DataShowModel();
        $result = $dataShowModel->getDataShow($map, $page, $pageSize, $order);

        self::returnMsg(200, $result);
    }

    /**
     * 方法描述 数据记录
     *
     * @author   zhd
     * @date 2020-09-14 16:47:30
     * @param
     * @name time
     */
    public function record()
    {

        $dataShowModel = new DataShowModel();
        $result = $dataShowModel->getDataShow([], 1, 99999);
        $arr = $result->toArray();

        $weiXin = new Weixin();

        foreach ($arr['data'] as $item => $value) {
            $local = [];

            foreach ($value as $i => $v) {
                $local[CommonUtil::humpToLine($i)] = $v;
            }

            $local['rocord_date'] = date('Y-m-d', time());
            $weiXin->insertCommon('t_log_data_record', $local);
        }

        self::returnMsg();
    }
}
