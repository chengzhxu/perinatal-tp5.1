<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    WeightController.php
 * @author      Dylan.Zhou <Dylan.Zhou@doctopia.com.cn>
 * @datetime    2019-08-06 20:46
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\consumer\controller\v1;


use app\common\exception\FailureException;
use app\consumer\model\ConsumerWeightModel;
use app\consumer\repo\ConsumerPregnancyWeightRepo;
use app\consumer\repo\ConsumerWeightRepo;
use app\consumer\validate\ConsumerWeightValidate;
use think\Controller;
use think\Request;
use think\response\Json;

class WeightController extends Controller
{

    /**
     * 体重首页
     *
     * @author   Dylan
     * @datetime 2019-08-06 20:48
     *
     * @param  Request  $request
     * @return Json
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     */
    public function index(Request $request)
    {
        $userInfo = $request->userInfo;
        $consumerId = $userInfo['id'];

        $params = $request->param();
        // TODO 校验参数
        isset($params['date']) || $params['date'] = null;

        $list = ConsumerWeightRepo::getMonthWeight($consumerId, $params['date']);

        $data = [
            'list' => $list
        ];

        return json(['code' => 200, 'msg' => '', 'content' => $data]);
    }

    /**
     * 编辑体重
     *
     * @author   Dylan
     * @datetime 2019-08-06 20:49
     *
     * @param  Request  $request
     * @return Json
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     * @throws FailureException
     */
    public function day(Request $request)
    {
        $userInfo = $request->userInfo;
        $consumerId = $userInfo['id'];

        $params = $request->param();

        $validate = new ConsumerWeightValidate;
        if (!$validate->scene('day')->check($params)) {
            throw new FailureException($validate->getError(), 6100);
        }

        $consumerWeight = ConsumerWeightModel::where('consumer_id', $consumerId)
            ->where('is_delete', 0)
            ->where('record_date', $params['date'])
            ->find();

        if (is_null($consumerWeight)) {
            $consumerWeight = new ConsumerWeightModel;
            $consumerWeight->consumer_id = $consumerId;
        }

        $consumerWeight->record_date = $params['date'];
        $consumerWeight->weight = $params['weight'];
        $consumerWeight->record_remark = $params['remark'];
        $consumerWeight->save();

        // TODO 更改孕妇体重表
        // 判断是孕几周

        $lastMenstrual = $userInfo['last_menstrual'];





        return json(['code' => 200, 'msg' => '操作成功', 'content' => []]);
    }

    /**
     * 体重曲线
     *
     * @author   Dylan
     * @datetime 2019-08-06 20:50
     *
     * @param  Request  $request
     * @return Json
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     */
    public function curve(Request $request)
    {
        $userInfo = $request->userInfo;
        $consumerId = $userInfo['id'];

        $curves = ConsumerPregnancyWeightRepo::getCurve($consumerId);

        $data = [
            'list' => $curves
        ];

        return json(['code' => 200, 'msg' => '', 'content' => $data]);
    }
}