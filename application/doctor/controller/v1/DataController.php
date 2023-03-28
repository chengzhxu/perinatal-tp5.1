<?php
/**
 * Created by PhpStorm.
 * User: 12435
 * Date: 2020/5/25
 * Time: 16:56
 */

namespace app\doctor\controller\v1;

use app\common\model\Weixin;
use app\common\model\WxUserInfoModel;
use app\common\service\DataService;
use app\common\service\PermissionsService;
use app\consumer\model\BloodSugarModel;
use app\doctor\model\DataModel;
use app\doctor\validate\DataValidate;
use app\utils\CalculatUtil;
use app\utils\Constant;
use app\utils\DateUtil;
use app\utils\ExcelUtil;
use app\utils\RemarkUtil;
use PHPExcel;
use PHPExcel_CachedObjectStorageFactory;
use PHPExcel_Settings;
use think\facade\Env;
use think\facade\Log;
use think\Request;

ini_set('memory_limit', '9999M');

class DataController extends UserInfoController
{

    public function dataShow(Request $request)
    {

        $param       = $request->param();
        $dataService = new DataService();
        $list        = $dataService->dataObtain($param, $this->userInfo['relOutpatientId']);

        self::returnMsg(200, $list);
    }

    public function varietyExport(Request $request)
    {

        $param             = $request->param();
        $dataService       = new DataService();
        $flag              = TRUE;
        $page              = 1;
        $param['pageSize'] = 200;

        $weiXin = new Weixin();
        $export = $weiXin->queryCommon('t_data_export', ['indicator_code' => $param['type'], 'is_delete' => 0, 'op_status' => 0], '
            indicator_name indicatorName,
            sheet_name sheetName
        ');

        if (empty($export)) {
            self::returnMsg(4400, [], '未知的操作类型');
        }

        // 校验导出权限
        if ( !in_array($this->userInfo['positional_id'], Constant::EXPORT_DATA_PERMISSION)) {
            self::returnMsg(5701);
        }

        $bloodSugarModel = new BloodSugarModel();
        $field           = $bloodSugarModel->selectCommon('t_data_export_mapper', ['indicator_code' => $param['type'], 'is_delete' => 0, 'op_status' => 0], '
            column_name columnName,
            column_mapper columnMapper
        ', 'sort asc');

        $mapper = [];
        foreach ($field as $item => $value) {
            $mapper[$value['columnMapper']] = $value['columnName'];
        }

        $fileName  = $export['indicatorName'];
        $sheetName = $export['sheetName'];

        set_time_limit(0);
        $cacheMethod   = PHPExcel_CachedObjectStorageFactory::cache_to_phpTemp;
        $cacheSettings = ['memoryCacheSize' => '512MB'];
        PHPExcel_Settings::setCacheStorageMethod($cacheMethod, $cacheSettings);
        $excel = new PHPExcel();

        $excel->setActiveSheetIndex(0);
        // 设置工作表名
        $excel->getActiveSheet()->setTitle($sheetName);

        $startRow = 2;
        ExcelUtil::writeHead($mapper, $excel);
        while ($flag) {
            $param['page'] = $page;
            $list          = $dataService->dataObtain($param, $this->userInfo['relOutpatientId'], 2);
            if ( !empty($list)) {

                $startRow = ExcelUtil::write($mapper, $list, $excel, $startRow);
                $page++;
            } else {
                $flag = FALSE;
            }
        }

        $objWriter = new \PHPExcel_Writer_CSV($excel);
        $objWriter->setUseBOM(TRUE);
        $fileName = $fileName . '_' . time() . '_' . $this->userInfo['id'] . '.csv';
        ob_get_contents() && ob_end_clean();
        header("Content-Type: application/force-download");
        header("Content-Type: application/octet-stream");
        header("Content-Type: application/download");
        header('Content-Type: application/vnd.ms-excel; charset=gb18030');
        header('Content-Disposition:inline;filename=' . $fileName);
        $objWriter->save('php://output');
        exit;
    }

    /**
     * 方法描述 查询数据导出类型列表
     *
     * @param
     * @name time
     * @author   zhd
     * @date     2020-05-25 19:46:30
     */
    public function selectExportList()
    {

        $bloodSugarModel = new BloodSugarModel();
        $res             = $bloodSugarModel->selectCommon('t_data_export', ['op_status' => 0, 'is_delete' => 0, 'type' => 1], 'indicator_name indicatorName, indicator_code indicatorCode', 'sort asc');

        self::returnMsg(200, $res);
    }


    /**
     * 方法描述 数据导出
     *
     * @param
     * @name time
     * @author   zhd
     * @date     2020-05-25 19:46:30
     */
    public function export(Request $request)
    {
        try {
            $param        = $request->param();
            $dataValidate = new DataValidate();
            // 校验参数
            if ( !$dataValidate->scene('scene')->check($param)) {
                self::returnMsg(4400, [], $dataValidate->getError());
            }

            if ( !in_array($this->userInfo['positional_id'], Constant::EXPORT_DATA_PERMISSION)) {
                self::returnMsg(5701);
            }

//            $diffDays = DateUtil::strDateDiff($param['endTime'], $param['startTime']);
//            if (intval($diffDays <= 0)) {
//                self::returnMsg(570001, [], '数据周期选择错误');
//            }
//            if (intval($diffDays > 365)) {
//                self::returnMsg(570002, [], '数据周期跨度不能超过一年');
//            }

            // 1、查询该门诊注册时间在 startTime 和 endTime 之前的患者
            $dataModel = new DataModel();
            $where     = [
                ['attention.attention_source', '=', $this->userInfo['relOutpatientId']],
                ['attention.source_type', '=', 3],
                ['consumerInfo.register_status', '=', 1],
                ['consumerInfo.is_evaluation', '=', 1],
                ['consumerInfo.reg_time', '>=', $param['startTime']],
                ['consumerInfo.reg_time', '<=', $param['endTime']],
                ['attention.is_delete', '=', 0]
            ];

            $userList = $dataModel->selectUserInfoForExport($where);

            $userArray = $this->userInfoChange($userList);

            // 3、若查询用户不为空 则查询患者的记录数据

            // 4、 查询导出映射关系信息
            $originMapper = $dataModel->selectExportMapper(['is_delete' => 0, 'op_status' => 0]);
            if (empty($originMapper)) {
                self::returnMsg(999, [], '映射关系缺失异常');
            }

            $mapper = [];
            foreach ($originMapper as $i => $v) {
                $mapper[$v['indicatorCode']][] = $v;
            }

            // 5 查询导出信息详情 及 对应关系
            $bloodSugarModel = new BloodSugarModel();
            $exportInfo      = $bloodSugarModel->selectCommon('t_data_export', ['is_delete' => 0, 'op_status' => 0], 'indicator_code indicatorCode, sheet_name sheetName', 'sort asc');

            $export = [];
            foreach ($exportInfo as $i => $v) {
                $export[$v['indicatorCode']] = $v['sheetName'];
            }

            $cacheMethod   = PHPExcel_CachedObjectStorageFactory::cache_to_phpTemp;
            $cacheSettings = ['memoryCacheSize' => '512MB'];
            PHPExcel_Settings::setCacheStorageMethod($cacheMethod, $cacheSettings);
            $excel = new PHPExcel();

            $permissions = (new PermissionsService())->getDoctorPermissions(['doctorInfo.id' => $this->userInfo['id']]);
            $index       = 0;
            // 根据类型进行数据操作
            $param['indicatorCode'] = [0 => $param['indicatorCode']];
            foreach ($param['indicatorCode'] as $item => $value) {

                if ($index > 0) {
                    $excel->createSheet();
                }
                $excel->setActiveSheetIndex($index);
                // 设置工作表名
                $excel->getActiveSheet()->setTitle($export[$value]);
                $userId   = array_keys($userArray);
                $startRow = 2;
                if (count($userId) > 200) {
                    $idArray = array_chunk($userId, 100);
                    foreach ($idArray as $a => $b) {
                        $date = $this->templatesAndHeaders($value, $b);

                        $endRow   = $this->writeFile($userArray, $date, $mapper['base'], $mapper[$value], $excel, $startRow);
                        $startRow = $endRow;

                        unset($date);
                    }
                } else {
                    $date = $this->templatesAndHeaders($value, $userId);

                    $this->writeFile($userArray, $date, $mapper['base'], $mapper[$value], $excel, $startRow);
                    unset($date);
                }

                if ($value == 'evaluation_information' && !empty($permissions['all_evaluation_data']) && $permissions['all_evaluation_data'] == 0) {
                    $column = ['CC', 'BZ', 'BY', 'BX', 'BW', 'BV', 'BU', 'BT', 'BS', 'BR', 'BQ', 'BP', 'BO', 'BN', 'BM', 'BL', 'BK', 'BJ', 'BI', 'BH', 'BG', 'BF', 'AJ', 'AD', 'AC', 'Z', 'Y', 'P', 'J'];
                    foreach ($column as $i => $v) {
                        $excel->getActiveSheet()->removeColumn($v);
                    }
                }
                $index++;
            }

            $objWriter = new \PHPExcel_Writer_CSV($excel);
            $objWriter->setUseBOM(TRUE);

            $fileName = date('YmdHi', time()) . '_' . $this->userInfo['id'] . '.csv';

            if (ob_get_length() > 0) {
                ob_clean();
            }

            header("Content-Type: application/force-download");
            header("Content-Type: application/octet-stream");
            header("Content-Type: application/download");
            header('Content-Disposition:inline;filename="' . $fileName . '"');
            header('Content-Type: application/vnd.ms-excel; charset=gb18030');
            $objWriter->save('php://output');
            exit;
        } catch (\Exception $e) {
            Log::record('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]" . ";return:" . $e->getMessage() . $e->getFile() . $e->getLine(), 'log');
        }

    }


    /**
     * 返回用户数据集合
     */
    private function templatesAndHeaders($type, $userList)
    {

        $dataModel       = new DataModel();
        $bloodSugarModel = new BloodSugarModel();
        $data            = [];
        switch ($type) {

            case 'evaluation_information':

                $res = $bloodSugarModel->selectCommon('t_answer', [['is_delete', '=', 0], ['consumer_id', 'in', $userList]], 'question_code questionCode, answer, consumer_id consumerId, DATE_FORMAT(create_time, "%Y-%m-%d") createTime');
                // 查询目标用户的第一次注册时间
                $firstWeight = $dataModel->selectFirstWeight($userList);
                $data        = $this->buildAnswerSequence($res, $firstWeight);
                break;
            case 'weight_record':

                $res  = $bloodSugarModel->selectCommon('t_consumer_pregnancy_weight', [['is_delete', '=', 0], ['op_status', '=', 0], ['consumer_id', 'in', $userList]], 'pregnancy_weight pregnancyWeight, gestation_age gestationAge, consumer_id consumerId');
                $data = $this->buildWeightSequence($res);
                break;
            case 'blood_sugar_record':

                $data = $this->buildDataSequence($dataModel->selectBloodSugarList($userList));
                break;
            case 'blood_sugar_ogtt':

                $data = $this->buildDataSequence($dataModel->selectBiochemicalList($type, $userList));
                break;
            case 'blood_sugar_insulin':

                $data = $this->buildDataSequence($dataModel->selectBiochemicalList($type, $userList));
                break;
            case 'blood_sugar_protein':

                $data = $this->buildDataSequence($dataModel->selectBiochemicalList($type, $userList));
                break;
            case 'blood_sugar_plasma_glucose':

                $data = $this->buildDataSequence($dataModel->selectBiochemicalList($type, $userList));
                break;
            case 'blood_lipid_test':

                $data = $this->buildDataSequence($dataModel->selectBiochemicalList($type, $userList));
                break;
            case 'thyroid_function_test':

                $data = $this->buildDataSequence($dataModel->selectBiochemicalList($type, $userList));
                break;
            case 'urine_ketone_body':

                $data = $this->buildDataSequence($dataModel->selectBiochemicalList($type, $userList));
                break;
            case 'vit_d':

                $data = $this->buildDataSequence($dataModel->selectBiochemicalList($type, $userList));
                break;
        }

        return $data;
    }

    /**
     * 构建数据序列
     * @param $data
     * @return array
     */
    public function buildDataSequence($data)
    {

        if (empty($data)) {
            return [];
        }

        $array = [];
        foreach ($data as $item => $value) {

            $array[$value['recordDate']][$value['consumerId']][$value['recordType']]               = $value['recordValue'];
            $array[$value['recordDate']][$value['consumerId']]['valueUnit' . $value['recordType']] = $value['valueUnit'];

        }

        return $array;
    }

    /**
     *
     *   构建答案结果数据序列
     */
    private function buildAnswerSequence($data, $firstWeight)
    {

        if (empty($data)) {
            return [];
        }

        $weight = [];
        foreach ($firstWeight as $i1 => $v1) {
            $weight[$v1['consumerId']] = $v1['weight'];
        }

        $array = [];

        $dateKey = [];
        foreach ($data as $i => $v) {
            $array[$v['consumerId']][$v['questionCode']] = $v['answer'];
            $array[$v['consumerId']]['firstWeight']      = $weight[$v['consumerId']];

            if ( !isset($dateKey['consumerId']) || $dateKey['consumerId'] == NULL) {
                $dateKey[$v['consumerId']] = $v['createTime'];
            }
        }

        foreach ($array as $i2 => $v2) {
            // 糖尿病处理
            if (isset($v2['1101']) && $v2['1101'] != NULL) {
                $array[$i2]['1101'] = $v2['1101'] . '型';
            }

            $diabetesTreatment = '';
            if (isset($v2['110301']) && $v2['110301'] != NULL) {
                $diabetesTreatment .= '饮食运动 ';
            }

            if (isset($v2['110302']) && $v2['110302'] != NULL) {
                $diabetesTreatment .= '胰岛素 ';
            }

            if (isset($v2['110303']) && $v2['110303'] != NULL) {
                $diabetesTreatment .= '口服降糖药 ';
            }

            $array[$i2]['diabetesTreatment'] = $diabetesTreatment;

            // 糖尿病家族史 处理
            $diabetesFamily = '';
            if (isset($v2['2101']) && $v2['2101'] != NULL) {
                $diabetesFamily .= '父亲患有糖尿病 ';
            }

            if (isset($v2['2102']) && $v2['2102'] != NULL) {
                $diabetesFamily .= '母亲患有糖尿病 ';
            }

            if (isset($v2['2103']) && $v2['2103'] != NULL) {
                $diabetesFamily .= '兄弟姐妹糖尿病 ';
            }

            $array[$i2]['diabetesFamily'] = $diabetesFamily;

            // 高血压家族史 处理
            $hypertensionFamily = '';
            if (isset($v2['2201']) && $v2['2201'] != NULL) {
                $hypertensionFamily .= '父亲患有高血压 ';
            }

            if (isset($v2['2202']) && $v2['2202'] != NULL) {
                $hypertensionFamily .= '母亲患有高血压 ';
            }

            if (isset($v2['2203']) && $v2['2203'] != NULL) {
                $hypertensionFamily .= '兄弟姐妹患有高血压 ';
            }

            $array[$i2]['hypertensionFamily'] = $hypertensionFamily;

            // 既往妊娠并发症 处理
            $pregnancyComplications = '';
            if (isset($v2['31']) && $v2['31'] != NULL) {
                $pregnancyComplications .= '妊娠期糖尿病 ';
            }

            if (isset($v2['32']) && $v2['32'] != NULL) {
                $pregnancyComplications .= '妊娠期高血压 ';
            }

            if (isset($v2['33']) && $v2['33'] != NULL) {
                $pregnancyComplications .= '早产 ';
            }

            if (isset($v2['34']) && $v2['34'] != NULL) {
                $pregnancyComplications .= '胎儿生长受限 ';
            }

            if (isset($v2['35']) && $v2['35'] != NULL) {
                $pregnancyComplications .= '甲亢 ';
            }

            if (isset($v2['36']) && $v2['36'] != NULL) {
                $pregnancyComplications .= '甲减 ';
            }

            if (isset($v2['37']) && $v2['37'] != NULL) {
                $pregnancyComplications .= '血液病 ';
            }

            if (isset($v2['38']) && $v2['38'] != NULL) {
                $pregnancyComplications .= '心脏病 ';
            }

            if (isset($v2['39']) && $v2['39'] != NULL) {
                $pregnancyComplications .= '多胎妊娠 ';
            }

            if (isset($v2['4001']) && $v2['4001'] != NULL) {
                $pregnancyComplications .= $v2['4001'];
            }

            $array[$i2]['pregnancyComplications'] = $pregnancyComplications;

            // 初次分娩
            if (isset($v2['42']) && $v2['42'] != NULL) {
                $array[$i2]['42'] = $v2['42'] == '0' ? '否' : '是';
            }

            // 本次妊娠胎数
            if (isset($v2['41']) && $v2['41'] != NULL) {
                if ($v2['41'] == '1') {
                    $array[$i2]['41'] = '单胎';
                }
                if ($v2['41'] == '2') {
                    $array[$i2]['41'] = '双胎';
                }
                if ($v2['41'] == '3') {
                    $array[$i2]['41'] = '三胎及以上';
                }
            }

        }

        $res = [];
        foreach ($dateKey as $i3 => $v3) {
            $base          = $array[$i3];
            $res[$v3][$i3] = $base;
        }

        unset($array);

        return $res;
    }


    /**
     * 构建体重数据序列
     */
    public function buildWeightSequence($data)
    {
        $date = date('Y-m-d', time());

        $array = [];
        foreach ($data as $item => $value) {
            $array[$date][$value['consumerId']]['gestationalWeek' . $value['gestationAge']] = $value['pregnancyWeight'] == '0.00' ? '' : $value['pregnancyWeight'];
        }

        return $array;
    }

    /**
     *
     * @param $userList
     * @return array
     */
    private function userInfoChange($userList)
    {
        if (empty($userList)) {
            return [];
        }

        $userArray = [];
        foreach ($userList as $item => $value) {
            $age = '';
            if (isset($value['birthDate']) && $value['birthDate'] != NULL) {
                $age = birthday($value['birthDate']);
            }
            $value['age'] = $age;

            $bmi = '';
            if (isset($value['height']) && $value['height'] != NULL && isset($value['pregnancyWeight']) && $value['pregnancyWeight'] != NULL) {
                $bmi = round(CalculatUtil::bmi($value['height'] / 100, $value['pregnancyWeight']), 2);
            }
            $value['bmi'] = $bmi;

            $userArray[$value['id']] = $value;
        }

        return $userArray;
    }

    /**
     * 将数据输出到excel中
     */
    private function writeFile($userInfo, $data, $baseMapper, $mapper, $excel, $startRow)
    {

        // 取出excel头信息
        $header = array_merge(array_column($baseMapper, 'columnName'), array_column($mapper, 'columnName'));

        // 取出excel字段对应关系
        $baseColumnMapper = array_column($baseMapper, 'columnMapper');
        $columnMapper     = array_column($mapper, 'columnMapper');

        // 列标
        $start = "A";

        // 添加表头信息
        if ( !empty($header)) {
            foreach ($header as $i => $v) {
                $excel->getActiveSheet()->SetCellValue($start . '1', $v);
                $start++;
            }
        }

        // 添加数据集
        $sub = $startRow;
        if ( !empty($data)) {
            $subStart = "A";
            foreach ($data as $item => $value) {
                foreach ($value as $i => $v) {

                    $user = $userInfo[$i];
                    foreach ($baseColumnMapper as $i1 => $v1) {
                        $excel->getActiveSheet()->setCellValue($subStart . $sub, $user[$v1], \PHPExcel_Cell_DataType::TYPE_STRING);
                        $subStart++;
                    }

                    foreach ($columnMapper as $i2 => $v2) {
                        $target = '';

                        switch ($v2) {
                            case 'gestationalWeek':
                                $target = strtotime($item) < strtotime($user['lastMenstrual']) ? 0 : gestationalWeek($user['lastMenstrual'], strtotime($item));
                                break;
                            case 'recordData':
                                $target = $item;
                                break;
                            case 'pregnancyWeight':
                                $target = $user['pregnancyWeight'];
                                break;
                            case 'profession':
                                $target = $user['profession'];
                                break;
                            case 'educationalLevel':
                                $target = $user['educationalLevel'];
                                break;
                            case 'height':
                                $target = $user['height'];
                                break;
                            case 'bmi':
                                $target = $user['bmi'];
                                break;
                            case 'bornWeight':
                                $target = $user['bornWeight'];
                                break;
                            default:
                                if (isset($v[$v2])) {
                                    $target = $v[$v2];
                                }
                        }
                        $excel->getActiveSheet()->setCellValue($subStart . $sub, $target, \PHPExcel_Cell_DataType::TYPE_STRING);
                        $subStart++;
                    }

                    $sub++;
                    $subStart = "A";
                }
            }

        }

        unset($data);

        return $sub;
    }

    /**
     * 驾驶室
     */
    public function cageData(Request $request)
    {
        $data = (new DataService())->cageData($this->userInfo['hospital_id']);

        self::returnMsg(200, $data);
    }

    /**
     * 用户注册趋势
     */
    public function registerTrend(Request $request)
    {
        $params = $request->param();

        $data = (new DataService())->registerTrend($params, $this->userInfo['hospital_id']);

        self::returnMsg(200, $data);
    }

    /**
     * 报告类型分布
    */
    public function reportData(Request $request){
        $params = $request->param();

        $result = (new DataService())->reportData($params, $this->userInfo['hospital_id']);

        self::returnMsg(200, $result);
    }
}