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
use app\consumer\model\BloodSugarModel;
use app\utils\AdminSend;
use app\utils\Constant;
use PHPExcel;
use PHPExcel_CachedObjectStorageFactory;
use PHPExcel_Settings;
use think\Controller;
use think\facade\Env;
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
            /*$recordStartDate = $recordDate;
            $recordEndDate = $recordDate;*/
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
        // TODO
        if ($recordStartDate === $recordEndDate) {
            // TODO dispose today data
            if ($recordDate == date('Y-m-d', time())) {

            }
            $map['record_date'] = $recordStartDate;
            $result = $dataShowModel->getDatePoor($map, $page, $pageSize, $order);
        } else {
            $where = [
                ['record_date', '>=', $recordStartDate],
                ['record_date', '<=', $recordEndDate],
            ];
            $result = $dataShowModel->getDatePoorBetween($map, $where, $page, $pageSize, $order, $recordStartDate, $recordEndDate);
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

        self::returnMsg();
    }

    public function export(Request $request)
    {
        $recordDate = $request->get('recordDate', '');
        $hospitalName = $request->get('hospitalName', '');
        $province = $request->get('province', '');
        $outpatientName = $request->get('outpatientName', '');
        $hospitalType = $request->get('hospitalType', '');

        $map = [
            'record_date' => $recordDate
        ];
        ($hospitalName != '' && $map['hospital_name'] = $hospitalName);
        ($province != '' && $map['province'] = $province);
        ($outpatientName != '' && $map['outpatient_name'] = $outpatientName);
        ($hospitalType != '' && $map['hospital_type'] = $hospitalType);

        $bloodSugarModel = new BloodSugarModel();
        $data = $bloodSugarModel->selectCommon('t_log_data_record', $map, '
            record_date recordDate, 
            province, 
            hospital_name hospitalName, 
            hospital_type hospitalType,
            outpatient_name outpatientName,
            verify_doctor_num verifyDoctorNum,
            reg_consumer_num regConsumerNum,
            increase_consumer_num increaseConsumerNum,
            first_verify_time firstVerifyTime,
            increase_visit_num increaseVisitNum,
            visit_num visitNum,
            increase_report_num increaseReportNum,
            report_total reportTotal,
            ffq_num_progestation ffqNumProgestation,
            intervention_num_progestation interventionNumProgestation,
            ffq_num_pregnant ffqNumPregnant,
            intervention_num_pregnant interventionNumPregnant,
            accurate_num accurateNum,
            risk_num riskNum,
            weight_num weightNum,
            hospital_outpatient_id hospitalOutpatientId
        ');

        $cacheMethod = PHPExcel_CachedObjectStorageFactory::cache_to_phpTemp;
        $cacheSettings = ['memoryCacheSize' => '512MB'];
        PHPExcel_Settings::setCacheStorageMethod($cacheMethod, $cacheSettings);
        $excel = new PHPExcel();

        $excel->setActiveSheetIndex(0);
        $excel->getActiveSheet()->setTitle($recordDate);

        // 列标
        $start = "A";
        foreach (Constant::DATA_SHOW_MAPPING as $i => $v) {
            $excel->getActiveSheet()->SetCellValue($start.'1', $v);
            $start++;
        }

        if (!empty($data)) {
            $sub = 2;
            $subStart = "A";
            foreach ($data as $i1 => $v1) {
                foreach ($v1 as $i2 => $v2) {
                    $excel->getActiveSheet()->SetCellValue($subStart . $sub, $v2);
                    $subStart++;
                }
                $sub++;
                $subStart = "A";
            }
        }

        $objWriter = new \PHPExcel_Writer_Excel2007($excel);
        if (!is_dir(Env::get('root_path') . 'public/static/upload')) {
            mkdir(Env::get('root_path') . 'public/static/upload');
        }

        $fileName = time() . '-' .$recordDate .'.xlsx';
        $save = Env::get('root_path') . 'public/static/upload/'. $fileName;
        $objWriter->save($save);
        // 获取文件下载地址
        $url = Env::get('APP_ADMIN_URL') . '/static/upload/' . $fileName;

        self::returnMsg(200, ["exportUrl" => $url]);
    }
}
