<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    MyController.php
 * @author      Dylan.Zhou <Dylan.Zhou@doctopia.com.cn>
 * @datetime    2019-08-07 10:27
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\consumer\controller\v1;


use app\consumer\model\WxConsumerInfoModel;
use think\Controller;
use think\Request;
use think\response\Json;

class MyController extends Controller
{

    /**
     * 我的-首页
     *
     * @author   Dylan
     * @datetime 2019-08-07 10:28
     *
     * @return Json
     */
    public function index()
    {
        $data = [];

        return json(['code' => 200, 'msg' => '', 'content' => $data]);
    }

    /**
     * 我的-个人资料
     *
     * @author   Dylan
     * @datetime 2019-08-07 10:29
     *
     * @param  Request  $request
     * @return Json
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     */
    public function info(Request $request)
    {
        $userInfo = $request->userInfo;
        $consumerId = $userInfo['id'];

        if ($request->isPost()) {

            $params = $request->only(['birth_date', 'real_name', 'educational_level']);

            // TODO 校验

            /* @var WxConsumerInfoModel $consumerInfo */
            $consumerInfo = WxConsumerInfoModel::whereIsDelete('=', 0)
                ->where('id', $consumerId)
                ->find();


            if (isset($params['birth_date'])) {
                $consumerInfo->birth_date = $params['birth_date'];
            }

            if (isset($params['real_name'])) {
                $consumerInfo->real_name = $params['real_name'];
            }

            if (isset($params['educational_level'])) {
                $consumerInfo->educational_level = $params['educational_level'];
            }

            $consumerInfo->save();

            return json(['code' => 200, 'msg' => '']);
        }


        // TODO 获取微信用户信息
        $wxUser  = [];

        $data = [
            'info' => [
                'avatar'            => 'http://thirdwx.qlogo.cn/mmopen/rtfRhxR1HEFWTTKBgHRK8KkoDur19DYo4q1r3LnPGPPrVfBAU2omny4GBxIdp1zXyrTpASiazB0eeYOMZcPtJTWrKIEkcxh9j/132',
                'real_name'         => 'ss',
                'birth_date'        => '1999-01-01',
                'mobile'            => '15155390732',
                'educational_level' => '本科',
                'sex' => '0',
            ]
        ];


        return json(['code' => 200, 'msg' => '', 'content' => $data]);
    }
}