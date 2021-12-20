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


use app\common\model\Weixin;
use app\common\model\WxConsumerInfoModel;
use app\common\model\WxUserInfoModel;
use app\consumer\model\MyModel;
use app\consumer\repo\WxConsumerInfoRepo;
use app\consumer\repo\WxUserInfoRepo;
use app\doctor\model\InterventionModel;
use app\utils\Checkout;
use app\utils\Constant;
use app\utils\RemarkUtil;
use app\utils\Send;
use PHPUnit\Util\Filesystem;
use think\Controller;
use think\Request;
use think\response\Json;

class MyController extends Controller
{

    use Send;
    use Checkout;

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
     * @param  Request $request
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     */
    public function info(Request $request)
    {
        $userInfo = $request->userInfo;
        $consumerId = $userInfo['id'];

        if ($request->isPost()) {

            $params = $request->only(['birth_date', 'real_name', 'educational_level', 'sex']);

            /** 校验签名 */
            self::checkSign(
                $userInfo['unionid'],
                $userInfo['openid'],
                __METHOD__,
                WxUserInfoModel::USER_TYPE_CONSUMER,
                RemarkUtil::remark($request->moduleControllerAction)
            );

            /* @var WxConsumerInfoModel $consumerInfo */
            $consumerInfo = WxConsumerInfoRepo::getConsumerBy($consumerId);

            if (isset($params['birth_date'])) {
                $consumerInfo->birth_date = $params['birth_date'];
            }

            if (isset($params['real_name'])) {
                $consumerInfo->real_name = $params['real_name'];
            }

            if (isset($params['educational_level'])) {
                $consumerInfo->educational_level = $params['educational_level'];
            }

            if (isset($params['sex'])
                && in_array(
                    $params['sex'],
                    [WxConsumerInfoModel::SEX_MALE, WxConsumerInfoModel::SEX_FEMALE]
                )
            ) {
                $consumerInfo->sex = $params['sex'];
            }

            $consumerInfo->save();

            self::returnMsg(200, []);
        }

        /** 校验签名 */
        self::checkSign(
            $userInfo['unionid'],
            $userInfo['openid'],
            __METHOD__,
            WxUserInfoModel::USER_TYPE_CONSUMER,
            RemarkUtil::remark($request->moduleControllerAction)
        );

        $wxUser = WxUserInfoRepo::getWxUserBy($userInfo['user_id']);

        $data = [
            'info' => [
                'avatar'            => $wxUser['head_img_url'],
                'real_name'         => $userInfo['real_name'],
                'birth_date'        => $userInfo['birth_date'],
                'mobile'            => $userInfo['mobile'],
                'educational_level' => $userInfo['educational_level'],
                'sex'               => $userInfo['sex'],
                'lastMenstrual'     => $userInfo['last_menstrual'],
                'isEvaluation'      => $userInfo['is_evaluation'],
                'profession'        => $userInfo['profession'],
                'height'            => round($userInfo['height']),
                'pregnancyWeight'   => round($userInfo['pregnancy_weight']),
            ],
        ];

        self::returnMsg(200, $data);
    }

    /**
     * 方法描述 妈妈端干预指导列表查询
     *
     * @author   zhd
     * @date     2019-09-26 14:35:30
     * @param    $request
     */
    public function selectInterventionList(Request $request)
    {

        $userInfo = $request->userInfo;
        $consumerId = $userInfo['id'];
        /** 校验签名 */
        self::checkSign(
            $userInfo['unionid'],
            $userInfo['openid'],
            __METHOD__,
            WxUserInfoModel::USER_TYPE_CONSUMER,
            RemarkUtil::remark($request->moduleControllerAction)
        );

        $pregnancyState = $request->get('pregnancyState', Constant::PREGNANCY_STATE[1]);

        $intervention = new InterventionModel();
        $interventionList = $intervention->selectInterventionList(
            [
                'consumerId' => $consumerId,
                'page'       => $request->get('page', 1),
                'is_send'    => 1,
                'pageSize'   => $request->get('pageSize', 15),
                'pregnancyState' => $pregnancyState,
                'extraType' => $request->get('extraType', '')
            ]
        );

        self::returnMsg(200, $interventionList);
    }

    public function myReportState(Request $request)
    {

        $userInfo = $request->userInfo;
        $consumerId = $userInfo['id'];
        /** 校验签名 */
        self::checkSign(
            $userInfo['unionid'],
            $userInfo['openid'],
            __METHOD__,
            WxUserInfoModel::USER_TYPE_CONSUMER,
            RemarkUtil::remark($request->moduleControllerAction)
        );

        $my = new MyModel();
        $result = $my->reportState($consumerId);

        self::returnMsg(200, $result[0]);
    }

    /**
     * 查询报告是否生成
     * @param Request $request
     */
    public function reportIsReady(Request $request)
    {
        $userInfo   = $request->userInfo;
        $consumerId = $userInfo['id'];

        $weiXin = new Weixin();
        $item   = $weiXin->queryCommon('t_risk_screening_result',
            ['consumer_id' => $consumerId, 'is_send' => 1, 'is_delete' => 0], '*');

        $isReady = !empty($item) ? TRUE : FALSE;

        self::returnMsg(200, ['isReady' => $isReady]);
    }
}