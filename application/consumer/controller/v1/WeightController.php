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
     */
    public function index(Request $request)
    {
        $params = $request->param();

        $params['month'] = '2019-08';


        $list = [
            ['date' => '2019-08-01', 'weight' => '50.11'],
            ['date' => '2019-08-02', 'weight' => '50.12'],
            ['date' => '2019-08-03', 'weight' => '50.13'],
            ['date' => '2019-08-05', 'weight' => '51.12'],
            ['date' => '2019-08-10', 'weight' => '52.12'],
        ];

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

        $consumerWeight = ConsumerWeightModel::whereIsDelete('=', 0)
            ->where('consumer_id', $consumerId)
            ->where('record_date', $params['date'])
            ->find();

        if (is_null($consumerWeight)) {
            $consumerWeight = new ConsumerWeightModel;
        }

        $consumerWeight->consumer_id = $consumerId;
        $consumerWeight->record_date = $params['date'];
        $consumerWeight->weight = $params['weight'];
        $consumerWeight->record_remark = $params['remark'];
        $consumerWeight->save();

        // TODO 更改孕妇体重表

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
     */
    public function curve(Request $request)
    {


        for ($i = 0; $i < 40; $i++) {
            $list[$i] = [
                'week'               => $i + 1,
                'weight_low_limit'   => $i + 10,
                'weight_upper_limit' => $i + 20,
                'weight_change' => $i + 11.5
            ];
        }


        $data = [
            'list' => $list
        ];

        return json(['code' => 200, 'msg' => '', 'content' => $data]);
    }
}