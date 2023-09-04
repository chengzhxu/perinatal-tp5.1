<?php

namespace app\consumer\controller\v1;

use app\admin\model\HospitalModel;
use app\common\model\Weixin;
use app\common\service\HospitalStoreService;
use app\utils\Checkout;
use app\utils\Send;
use think\Controller;
use think\Request;

class UtilController extends Controller
{
    use Send;
    use Checkout;

    /**
     * 记录商城点击日志
     */
    public function storeLog(Request $request)
    {
        $userInfo  = $request->userInfo;
        $storeId   = $request->param('storeId');
        $pageType  = $request->param('pageType');
        $extension  = $request->param('extension');

        (new HospitalStoreService())->logs($userInfo['id'], $storeId, $pageType, $userInfo['pregnancy_state'], $extension, $userInfo['birthId']);

        self::returnMsg(200, []);
    }

    public function goodsClick(Request $request)
    {
        $userInfo  = $request->userInfo;
        $hospital      = (new HospitalModel())->findConsumerHospitalIfo($userInfo['id'], ['hospital.id']);
        $data = [
            'consumer_id' => $userInfo['id'],
            'hospital_id' => $hospital['id'],
            'goods_url' => $request->param('goodsUrl',''),
            'page_type' => $request->param('pageType',''),
            'other' => $request->param('other','')
        ];

        (new Weixin())->insertCommon('t_goods_click_log',$data);

        self::returnMsg(200, []);
    }
}