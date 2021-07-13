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
use app\common\service\DataShowService;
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

        if (!empty($result)) {
            $data = $result->toArray();

            $ids = [];
            foreach ($data['data'] as $item => $value) {
                if ($value['hospitalOutpatientId'] != null) {
                    array_push($ids, $value['hospitalOutpatientId']);
                }
            }

            if (!empty($ids)) {
                $where = [
                    ['record_date', '<=', date('Y-m-d', strtotime("-1 day"))],
                    ['record_date', '>=', date("Y-m-d", strtotime("-2 day"))],
                    ['hospital_outpatient_id', 'in', $ids],
                ];
                $list = $dataShowModel->getDatePoor($where);
                $map = [];
                if (!empty($list)) {
                    foreach ($list as $item => $value) {
                        if (isset($map[$value['hospital_outpatient_id']])) {
                            $map[$value['hospital_outpatient_id']] = $value['reg_consumer_num'] - $map[$value['hospital_outpatient_id']];
                        } else {
                            $map[$value['hospital_outpatient_id']] = $value['reg_consumer_num'];
                        }
                    }
                }
            }

            foreach ($data['data'] as $item => $value) {
                if ($value['hospitalOutpatientId'] != null && isset($map[$value['hospitalOutpatientId']])) {
                    $data['data'][$item]['regConsumerNumPoor'] = $map[$value['hospitalOutpatientId']];
                } else {
                    $data['data'][$item]['regConsumerNumPoor'] = '';
                }
            }

            self::returnMsg(200, ['page' => getPage($page, $pageSize, $data['total']), 'data' => $data['data']]);
        }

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
    public function record(Request $request, DataShowService $dataShowService)
    {

        $dataShowModel = new DataShowModel();
        $hospital = $dataShowModel->getHospitalInfo();

        $data = [];
        if (!empty($hospital)) {
            foreach ($hospital as $item => $value) {
                $data[$value['hospital_outpatient_id']] = $value;
            }
            unset($hospital);
        }

        // add verify doctor num
        $dataShowService->verifyDoctorNum($data);

        // add register consumer num
        $dataShowService->regConsumerNum($data);

        // add visit num
        $dataShowService->visitNum($data);

        // add ffq num
        $dataShowService->ffqNum($data);

        // add gdm num
        $dataShowService->gdmNum($data);

        // add evaluation num
        $dataShowService->evaluation($data);

        // add accurate num
        $dataShowService->accurate($data);

        // add weight num
        $dataShowService->weight($data);

        // add risk num
        $dataShowService->risk($data);

        // count calculate
        $dataShowService->diff($data);

        (new Weixin())->insertAllCommon('t_log_data_record', $data);

        self::returnMsg(200, $data);
    }
}
