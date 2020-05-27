<?php
/**
 * Created by PhpStorm.
 * User: 12435
 * Date: 2020/5/25
 * Time: 16:56
 */

namespace app\doctor\controller\v1;

use app\doctor\model\DataModel;
use app\doctor\validate\DataValidate;
use PHPExcel;
use think\Request;


class DataController extends UserInfoController
{

    /**
     * 方法描述 数据导出
     *
     * @author   zhd
     * @date     2020-05-25 19:46:30
     * @param
     * @name time
     */
    public function export(Request $request)
    {

        $param        = $request->post();
        $dataValidate = new DataValidate();
        // 校验参数
        if ( !$dataValidate->scene('scene')->check($param)) {
            self::returnMsg(4400, [], $dataValidate->getError());
        }

        // 1、查询该门诊注册时间在 startTime 和 endTime 之前的患者
        $dataModel = new DataModel();
        $where     = [
            'attention.attention_source'   => $this->userInfo['relOutpatientId'],
            'attention.source_type'        => 3,
            'consumerInfo.register_status' => 1,
            'consumerInfo.is_evaluation'   => 1,

        ];
        $userList = $dataModel->selectUserInfoForExport($where);

        $userArray = $this->userInfoChange($userList);

        // 3、若查询用户不为空 则查询患者的记录数据
        if (!empty($userArray)) {

            // 4、 查询导出映射关系信息
            $originMapper = $dataModel->selectExportMapper(['is_delete' => 0, 'op_status' => 0]);
            if (empty($originMapper)) {
                self::returnMsg(999, [], '映射关系缺失异常');
            }

            $mapper = [];
            foreach ($originMapper as $i => $v) {
                $mapper[$v['indicatorCode']][] = $v;
            }

            $excel = new PHPExcel();
            // 根据类型进行数据操作
            foreach ($param['dataType'] as $item => $value) {

                $excel->setActiveSheetIndex(0);
                // 设置工作表名
                $excel->getActiveSheet()->setTitle('日常血糖记录（指尖血）');

                $date = $this->templatesAndHeaders($value, array_keys($userArray));
                $this->writeFile($userArray, $date, $mapper['base'], $mapper[$value], $excel);
            }

            $objWriter = new \PHPExcel_Writer_Excel5($excel);
            $objWriter->save('/var/www/test/perinatal/public/static/images/aaaaaaaaaa.xlsx');

            self::returnMsg();
        } else {

        }

    }


    /**
     * 返回用户数据集合
     */
    private function templatesAndHeaders($type, $userList)
    {

        $dataModel = new DataModel();
        $data = [];
        switch ($type) {

            case 'evaluation_information':
                break;
            case 'weight_record':
                break;
            case 'blood_sugar_record':

                $data = $this->buildDataSequence($dataModel->selectBloodSugarList($userList));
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
            /*if (isset($array[$value['recordDate']])) {
                if (isset($array[$value['recordDate']][$value['consumerId']])) {*/
                    $array[$value['recordDate']][$value['consumerId']][$value['recordType']] = $value['recordValue'];
                /*} else {

                }
            }*/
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
            if (isset($value['birthDate']) && $value['birthDate'] != NULL) {
                $value['age'] = birthday($value['birthDate']);

                $userArray[$value['id']] = $value;
            }
        }

        return $userArray;
    }

    /**
     * 将数据输出到excel中
     */
    private function writeFile($userInfo, $data, $baseMapper, $mapper, $excel)
    {

        // 取出excel头信息
        $header = array_merge(array_column($baseMapper, 'columnName'), array_column($mapper, 'columnName'));

        // 取出excel字段对应关系
        $baseColumnMapper = array_column($baseMapper, 'columnMapper');
        $columnMapper = array_column($mapper, 'columnMapper');

        // 列标
        $start = "A";

        // 添加表头信息
        if (!empty($header)) {
            foreach ($header as $i => $v) {
                $excel->getActiveSheet()->SetCellValue($start.'1', $v);
                $start++;
            }
        }

        // 添加数据集
        if (!empty($data)) {
            $sub = 2;
            $subStart = "A";
            foreach ($data as $item => $value) {
                foreach ($value as $i => $v) {

                    $user = $userInfo[$i];
                    foreach ($baseColumnMapper as $i1 => $v1) {
                        $excel->getActiveSheet()->setCellValue($subStart.$sub, $user[$v1], \PHPExcel_Cell_DataType::TYPE_STRING);
                        $subStart++;
                    }

                    foreach ($columnMapper as $i2 => $v2) {
                        $target = '';
                        if ($v2 == 'gestationalWeek') {
                            $target = gestationalWeek($user['lastMenstrual'], strtotime($item));
                        } elseif ($v2 == 'recordData') {
                            $target = $item;
                        } else {
                            if (isset($v[$v2])) {
                                $target = $v[$v2];
                            }
                        }
                        $excel->getActiveSheet()->setCellValue($subStart.$sub, $target, \PHPExcel_Cell_DataType::TYPE_STRING);
                        $subStart++;
                    }

                    $sub++;
                    $subStart = "A";
                }
            }
        }

    }
}