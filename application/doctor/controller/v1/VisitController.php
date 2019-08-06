<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    ConsumerVisitController.php
 * @author      rule.huang <rule.huang@doctopia.com.cn>
 * @datetime    2019/7/29 16:48
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\doctor\controller\v1;


use app\doctor\model\WxPushnoticebatchModel;
use app\doctor\validate\ConsumerVisitValidate;
use app\utils\Send;
use think\Request;

/**
 * Class ConsumerVisitController
 *
 * @datetime    2019/7/29 16:49
 * @description : 随访记录
 * @package     app\doctor\controller\v1
 */
class VisitController extends UserInfoController
{

    use Send;

    /**
     * 方法描述 : 随访历史记录表
     *
     * @param Request $request : 请求参数
     * @return \think\response\Json
     * @author   rule
     * @datetime 2019/7/30 17:49
     *
     */
    public function getVisitCalendar(Request $request)
    {
        $date = $request->param('date');
        $consumerId = $request->param('consumerId');
        if (!isset($consumerId)) {

            return self::returnMsg(200, [], "患者信息不存在");
        }
        $date = !isset($date) ? date('Y-m', time()) : $date;
        $result = model('ConsumerVisitModel')->getVisitCalendar($consumerId, $date);

        self::returnMsg(200, $result);
    }

    /**
     * 方法描述 : 随访历史记录
     *
     * @param $consumerId : 妈妈id
     * @return \think\response\Json
     * @author   rule
     * @datetime 2019/7/30 13:34
     *
     */
    public function getVisitHistory(Request $request)
    {
        $pages = $request->param('page');
        $pages = $pages ? $pages : 1;
        $pageSize = $request->param('pageSize');
        $pageSize = $pageSize ? $pageSize : 10;
        $consumerId = $request->param('consumerId');
        if (!isset($consumerId)) {

            self::returnMsg(999, [], "患者信息不存在");
        }

        $result = model('ConsumerVisitModel')->getVisitHistory($consumerId, 2, $pageSize, $pages);

        self::returnMsg(200, $result);
    }

    /**
     * 方法描述 : 随访预约
     *
     * @param $consumerId : 妈妈id
     * @return \think\response\Json
     * @author   rule
     * @datetime 2019/7/30 13:34
     *
     */
    public function getVisitFuture(Request $request)
    {
        $pages = $request->param('page');
        $pages = $pages ? $pages : 1;
        $pageSize = $request->param('pageSize');
        $pageSize = $pageSize ? $pageSize : 10;
        $consumerId = $request->param('consumerId');
        if (!isset($consumerId)) {

            self::returnMsg(200, [], "患者信息不存在");
        }

        $result = model('ConsumerVisitModel')->getVisitHistory($consumerId, 1, $pageSize, $pages);
        self::returnMsg(200, $result);
    }

    /**
     * 方法描述 : 医生添加随访记录
     * 1. 预约前7天推送通知；（以预约时间倒推）
     * 2. 预约前3天推送通知；
     * 3. 预约前1天推送通知
     *
     * @param Request $request : 请求参数
     * @return \think\response\Json
     * @author   rule
     * @datetime 2019/7/30 13:35
     *
     */
    public function addVisit(Request $request)
    {
        if ($request->contentType() !== 'application/json') {
            self::returnMsg(406, [], ' The Content-Type is not app/json');
        }
        $input = json_decode($request->getContent(), true);

        $validate = new ConsumerVisitValidate();
        // 校验 不合法添加信息
        if (!$validate->scene('addVisit')->check($input)) {

            self::returnMsg(4400, [], $validate->getError());
        } else {
            $param['consumer_id'] = $input['consumerId'];
            $param['date'] = $input['date'];
            $param['remark'] = $input['remark'];
            $param['create_by'] = $input['doctorId'];
            $param['operate_remark'] = '添加随访记录';

            $result = model('ConsumerVisitModel')->save($param);

            //妈妈端-随访推送 添加随访记录
            $now = date('Y-m-d', time());
            $diff = date_diff($input['date'], $now);
            if ($diff >= 7 && $diff < 3) {

                $wxPushnoticebatchModel = new WxPushnoticebatchModel();
                $wxPushnoticebatchModel->name = 'd';

                WxPushnoticebatchModel::create();
            }

            if ($result == 1) {
                self::returnMsg(0, [], '添加随访记录成功');
            } else {
                self::returnMsg(111, [], $validate->getError());
            }
        }
    }

    /**
     * 方法描述 : 删除随访
     *
     * @param $id : 请求参数 id
     * @return \think\response\Json
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     * @throws \think\Exception
     * @author   rule
     * @datetime 2019/7/30 15:10
     */
    public function delete($id)
    {
        if (empty($id)) {

            self::returnMsg(4400);
        }

        $result = db('t_consumer_visit')
            ->where('id', $id)
            ->where('is_delete = 1')
            ->find();
        if (is_array($result)) {

            self::returnMsg(4400, [], '随访记录已删除!');
        }

        $result = db('t_consumer_visit')
            ->where('id', $id)
            ->update(['is_delete' => 1]);
        if ($result == 1) {

            self::returnMsg();
        } else {

            self::returnMsg(111);
        }
    }

    /**
     * 方法描述
     *
     * @param $date : 计算日期
     * @author   rule
     * @datetime 2019/8/6 10:40
     *
     */
    private function calculationDate($date)
    {
        $now = date('', time);
    }
}