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
        $recordDate = $request->get('recordDate', '');

        $hospitalName = $request->get('hospitalName', '');
        $province = $request->get('province', '');
        $outpatientName = $request->get('outpatientName', '');
        $hospitalType = $request->get('hospitalType', '');
        $numOrder = $request->get('numOrder', '1');

        if ($recordDate === '') {
            $recordStartDate = date('Y-m-d', time());
            $recordEndDate = date('Y-m-d', time());
        } else {
            $d = explode(' - ', $recordDate);
            $recordStartDate = $d[0];
            $recordEndDate = $d[1];
        }

        $map = [];
        ($hospitalName != '' && $map['hospital_name'] = $hospitalName);
        ($province != '' && $map['province'] = $province);
        ($outpatientName != '' && $map['outpatient_name'] = $outpatientName);
        ($hospitalType != '' && $map['hospital_type'] = $hospitalType);

        $order = 'reg_consumer_num desc';
        if ($numOrder == 2) {
            $order = 'reg_consumer_num asc';
        }

        $dataShowModel = new DataShowModel();
        if ($recordStartDate == $recordEndDate) {
            $map['record_date'] = $recordStartDate;
            $result = $dataShowModel->getDatePoor($map, $page, $pageSize, $order);
        } else {
            $where = [
                ['record_date', '>=', $recordStartDate],
                ['record_date', '<=', $recordEndDate],
            ];
            $result = $dataShowModel->getDatePoorBetween($map, $where, $page, $pageSize, $order);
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

        // (new Weixin())->insertAllCommon('t_log_data_record', $data);

        self::returnMsg(200, $data);
    }
}
