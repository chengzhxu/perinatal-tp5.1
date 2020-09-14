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
use app\utils\AdminSend;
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

        $map = [];
        if ($hospitalName != '') {
            $map['hospitalName'] = $hospitalName;
        }

        if ($province != '') {
            $map['province'] = $province;
        }

        $dataShowModel = new DataShowModel();
        $result = $dataShowModel->getDataShow($map, $page, $pageSize);

        self::returnMsg(200, $result);
    }
}
