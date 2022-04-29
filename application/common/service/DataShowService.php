<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2021/7/12 14:42
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\common\service;


use app\admin\model\DataShowModel;
use app\consumer\model\BloodSugarModel;
use app\utils\Constant;

class DataShowService
{

    public $dataShowModel;

    public function __construct()
    {
        $this->dataShowModel = new DataShowModel();
    }

    public function verifyDoctorNum(&$data)
    {

        $res = $this->dataShowModel->doctorGroupNum();
        $this->assemble($res, 'verify_doctor_num', $data, 'num');
        $this->assemble($res, 'first_verify_time', $data, 'verifyTime');
    }

    public function regConsumerNum(&$data, $cutTime)
    {
        $res = $this->dataShowModel->regConsumerNum($cutTime);
        $this->assemble($res, 'reg_consumer_num', $data, 'num');
    }

    public function visitNum(&$data, $cutTime)
    {
        $res = $this->dataShowModel->visitNum($cutTime);
        $this->assemble($res, 'visit_num', $data, 'num');
    }

    public function ffqNum(&$data, $cutTime)
    {
        $progestation = $this->dataShowModel->ffqNum(Constant::PREGNANCY_STATE[0], $cutTime);
        $this->assemble($progestation, 'ffq_num_progestation', $data, 'num');

        $pregnant = $this->dataShowModel->ffqNum(Constant::PREGNANCY_STATE[1], $cutTime);
        $this->assemble($pregnant, 'ffq_num_pregnant', $data, 'num');
    }

    public function gdmNum(&$data, $cutTime)
    {
        $progestation = $this->dataShowModel->gdmNum(Constant::PREGNANCY_STATE[0], $cutTime);
        $this->assemble($progestation, 'intervention_num_progestation', $data, 'num');

        $pregnant = $this->dataShowModel->gdmNum(Constant::PREGNANCY_STATE[1], $cutTime);
        $this->assemble($pregnant, 'intervention_num_pregnant', $data, 'num');
    }

    public function evaluation(&$data)
    {

        $progestation = $this->dataShowModel->evaluation(Constant::PREGNANCY_STATE[0]);
        $this->assemble($progestation, 'gdm_num_progestation', $data, 'num');

        $pregnant = $this->dataShowModel->evaluation(Constant::PREGNANCY_STATE[1]);
        $this->assemble($pregnant, 'gdm_num_pregnant', $data, 'num');
    }

    public function accurate(&$data, $cutTime)
    {
        $res = $this->dataShowModel->accurate($cutTime);
        $this->assemble($res, 'accurate_num', $data, 'num');
    }

    public function weight(&$data, $cutTime)
    {
        $res = $this->dataShowModel->weight($cutTime);
        $this->assemble($res, 'weight_num', $data, 'num');
    }

    public function risk(&$data, $cutTime)
    {
        $res = $this->dataShowModel->risk($cutTime);
        $this->assemble($res, 'risk_num', $data, 'num');
    }

    public function diff(&$data, $date = '')
    {
        if($date){
            $now = $date;
            $yesterday = date('Y-m-d', strtotime($date) - 3600 * 24);
        }else{
            $now = date('Y-m-d', time());
            $yesterday = date("Y-m-d", strtotime("-1 day"));
        }

        $bloodSugarModel = new BloodSugarModel();
        $de = $bloodSugarModel->selectCommon('t_log_data_record',
            ['record_date' => $yesterday],
            'report_total, reg_consumer_num, hospital_outpatient_id, visit_num');

        $d = [];
        if (!empty($de)) {
            foreach ($de as $item => $value) {
                $d[$value['hospital_outpatient_id']] = $value;
            }
        }

        foreach ($data as $item => $value) {

            $data[$item]['report_total'] = $value['intervention_num_pregnant'] +
                $value['intervention_num_progestation'] +
                $value['ffq_num_pregnant'] +
                $value['ffq_num_progestation'] +
                $value['accurate_num'] +
                $value['weight_num'] +
                $value['risk_num'];
            $data[$item]['record_date'] = $now;
            if (isset($d[$value['hospital_outpatient_id']])) {
                $data[$item]['increase_report_num'] = $data[$item]['report_total'] - $d[$value['hospital_outpatient_id']]['report_total'];
                $data[$item]['increase_consumer_num'] = $value['reg_consumer_num'] - $d[$value['hospital_outpatient_id']]['reg_consumer_num'];
                $data[$item]['increase_visit_num'] = $value['visit_num'] - $d[$value['hospital_outpatient_id']]['visit_num'];
            } else {
                $data[$item]['increase_report_num'] = 0;
                $data[$item]['increase_consumer_num'] = 0;
                $data[$item]['increase_visit_num'] = 0;
            }
        }
    }

    private function assemble($res, $alias, &$data, $var)
    {

        $result = [];
        if (!empty($res)) {
            foreach ($res as $item => $value) {
                $result[$value['hospitalOutpatientId']] = $value[$var];
            }
        }

        foreach ($data as $item => $value) {
            if (isset($result[$item])) {
                $data[$item][$alias] = $result[$item];
            } else {
                $data[$item][$alias] = 0;
            }
        }

        unset($result);
    }
}