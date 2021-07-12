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

    public function regConsumerNum(&$data)
    {

        $res = $this->dataShowModel->regConsumerNum();
        $this->assemble($res, 'reg_consumer_num', $data, 'num');
    }

    public function visitNum(&$data)
    {
        $res = $this->dataShowModel->visitNum();
        $this->assemble($res, 'visit_num', $data, 'num');
    }

    public function ffqNum(&$data)
    {
        $progestation = $this->dataShowModel->ffqNum(Constant::PREGNANCY_STATE[0]);
        $this->assemble($progestation, 'ffq_num_progestation', $data, 'num');

        $pregnant = $this->dataShowModel->ffqNum(Constant::PREGNANCY_STATE[1]);
        $this->assemble($pregnant, 'ffq_num_pregnant', $data, 'num');
    }

    public function gdmNum(&$data)
    {
        $progestation = $this->dataShowModel->gdmNum(Constant::PREGNANCY_STATE[0]);
        $this->assemble($progestation, 'gdm_num_progestation', $data, 'num');

        $pregnant = $this->dataShowModel->gdmNum(Constant::PREGNANCY_STATE[1]);
        $this->assemble($pregnant, 'gdm_num_pregnant', $data, 'num');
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
                $data[$item][$alias] = $result[$item][$var];
            } else {
                $data[$item][$alias] = 0;
            }
        }

        unset($result);
    }
}