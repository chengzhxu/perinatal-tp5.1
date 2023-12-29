<?php

namespace app\doctor\service;

use app\admin\model\HospitalModel;
use app\doctor\model\dict\ConsumerControlDictModel;
use app\doctor\model\dict\HospitalControlDictItemModel;
use app\doctor\model\dict\HospitalControlDictItemRemindModel;
use think\Db;
use think\Exception;
use think\facade\Log;

class HospitalControlDictItemService
{
    protected $model;
    protected $remindModel;

    public function __construct()
    {
        $this->model = new HospitalControlDictItemModel();
        $this->remindModel = new HospitalControlDictItemRemindModel();
    }


    /**
     * 获取医院控制项列表
     */
    public function getControlDictItemList($hospitalId = 0)
    {
        try {
            if (!$hospitalId) return ['code' => 610001, 'msg' => '医院信息获取失败'];

            //筛查/工具
            $closeRes = $this->model->fetchRowsByHospitalId($hospitalId, 'item_key');
            $closeItems = array_column($closeRes, 'item_key');
            list($reportRes, $toolRes) = $this->getAllControlDictItems($closeItems);

            //门诊提醒文案
            $remindRes = $this->remindModel->fetchHospitalRemind($hospitalId, 'outpatient_id, text');
            $remindArr = [];
            foreach ($remindRes as $row) {
                $remindArr[$row['outpatient_id']] = $row['text'];
            }
            $field = 'outpatient.id outpatientId, outpatient.outpatient_name outpatientName';
            $outpatientList = (new HospitalModel())->getOutpatientsByHospital($hospitalId, $field);
            $generalText = isset($remindArr[0]) ? $remindArr[0] : '';            //通用文案
            $generalRow = ['outpatientId' => 0, 'outpatientName' => '通用', 'text' => $generalText];
            foreach ($outpatientList as &$row) {
                $row['text'] = isset($remindArr[$row['outpatientId']]) ? $remindArr[$row['outpatientId']] : '';
            }
            array_unshift($outpatientList, $generalRow);

            $result = [
                'itemResult' => [
                    'reportRes' => $reportRes,
                    'toolRes' => $toolRes
                ],
                'outpatientResult' => $outpatientList
            ];

            return ['code' => 200, 'data' => $result, 'msg' => ''];
        } catch (\Exception $e) {
            Log::error('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", ['message:' => $e->getMessage()]);

            return ['code' => $e->getCode(), 'msg' => $e->getMessage()];
        }
    }


    /**
     * 更新医院（筛查/工具）模块权限
     */
    public function makeControlDictItem(array $params)
    {
        Db::startTrans();
        try {
            if (empty($params['hospitalId'])) return ['code' => 610001, 'msg' => '医院信息获取失败'];
            $itemValueArr = !empty($params['itemValueArr']) ? $params['itemValueArr'] : [];           //控制项
            $remindArr = !empty($params['remindArr']) ? $params['remindArr'] : [];             //门诊提醒文案

            $this->model->delRowsByHospitalId($params['hospitalId']);
            $this->remindModel->delHospitalRemind($params['hospitalId']);

            $itemData['hospital_id'] = $params['hospitalId'];
            foreach ($itemValueArr as $itemVal) {
                if ($itemVal) {
                    $itemData['item_key'] = $itemVal;
                    $this->model->addData($itemData);
                }
            }

            $remindData['hospital_id'] = $params['hospitalId'];
            foreach ($remindArr as $remind) {
                if (!isset($remind['outpatientId']) || intval($remind['outpatientId']) < 0) {
                    return ['code' => 610002, 'msg' => '提示文案门诊信息异常'];
                }
                if (!empty($remind['text'])) {
                    $remindData['outpatient_id'] = $remind['outpatientId'];
                    $remindData['text'] = $remind['text'];
                    $this->remindModel->addData($remindData);
                }
            }

            Db::commit();
        } catch (\Exception $e) {
            Log::error('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", ['message:' => $e->getMessage()]);
            Db::rollback();

            return ['code' => $e->getCode(), 'msg' => $e->getMessage()];
        }

        return ['code' => 200, 'msg' => ''];
    }

    /**
     * 获取医院用户（筛查/工具）权限控制项
     */
    public function getHospitalConsumerDictControl($hospitalId = 0, $consumerId = 0)
    {
        try {
            if (!$hospitalId || !$consumerId) return [];

            $hospitalDictList = $this->getHospitalConsumerControlList($hospitalId);     //医院控制项
            $consumerDictArr = [];             //用户控制项

            if ($hospitalDictList) {
                $model = new ConsumerControlDictModel();
                $where = ['hospital_id' => $hospitalId, 'consumer_id' => $consumerId];
                $consumerDictList = $model->fetchRows($where, 'item_key');
                $consumerDictArr = array_column($consumerDictList, 'item_key');
            }

            $reportArr = ['consumer_progestation_report', 'consumer_health_center'];
            $reportRes = [];
            $toolRes = [];
            foreach ($hospitalDictList as $row) {
                $row['isCheck'] = in_array($row['itemValue'], $consumerDictArr) ? 1 : 0;

                if (in_array($row['code'], $reportArr)) {
                    $reportRes[] = $row;
                } else {
                    $toolRes[] = $row;
                }
            }

            return ['reportRes' => $reportRes, 'toolRes' => $toolRes];
        } catch (\Exception $e) {
            Log::error('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", ['message:' => $e->getMessage()]);

            return [];
        }
    }

    /**
     * 更新医院用户（筛查/工具）权限控制项
     */
    public function makeHospitalConsumerDictControl(array $params)
    {
        Db::startTrans();
        try {
            if (empty($params['consumerId'])) return ['code' => 610001, 'msg' => '用户信息传入失败'];
            if (empty($params['hospitalId'])) return ['code' => 610001, 'msg' => '医院信息传入失败'];
            $itemValueArr = !empty($params['itemValueArr']) ? $params['itemValueArr'] : [];

            $model = new ConsumerControlDictModel();
            $model->delDict($params['hospitalId'], $params['consumerId']);

            $itemData = [
                'hospital_id' => $params['hospitalId'],
                'consumer_id' => $params['consumerId'],
            ];
            foreach ($itemValueArr as $itemVal) {
                if ($itemVal) {
                    $itemData['item_key'] = $itemVal;
                    $model->addData($itemData);
                }
            }

            Db::commit();
        } catch (\Exception $e) {
            Log::error('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", ['message:' => $e->getMessage()]);
            Db::rollback();

            return ['code' => $e->getCode(), 'msg' => $e->getMessage()];
        }

        return ['code' => 200, 'msg' => ''];
    }


    /**
     * 获取全部控制项
     */
    private function getAllControlDictItems($closeItems = [])
    {
        $reportArr = ['consumer_health_center', 'consumer_progestation_report'];            //筛查
        $toolArr = ['gestation_tools'];                                //工具
        $all = array_merge($reportArr, $toolArr);

        $reportRes = [];                //筛查
        $toolRes = [];                //工具

        $where = [['dn.code', 'in', $all]];
        $result = (new HospitalModel())->queryDataDictArr($where);
        foreach ($result as $row) {
            $row['isCheck'] = 1;
            if (in_array($row['itemValue'], $closeItems)) $row['isCheck'] = 0;

            if ($row['code'] === $reportArr[0]) {
                array_unshift($reportRes, $row);
            } else if ($row['code'] === $reportArr[1]) {
                $reportRes[] = $row;
            } else {
                $toolRes[] = $row;
            }
        }

        return [$reportRes, $toolRes];
    }

    /**
     * 获取医院用户控制项
     */
    private function getHospitalConsumerControlList($hospitalId = 0)
    {
        if (!$hospitalId) return [];

        $where = ['dc.hospital_id' => $hospitalId];

        $sub = Db::name('t_sys_dict_item')->alias('di')
            ->join('t_sys_dict_new dn', 'di.dict_id = dn.id')
            ->join('t_hospital_control_dict_item dc', 'dc.item_key = di.item_value')
            ->where('di.is_delete', 0)
            ->where('dn.is_delete', 0)
            ->where('di.op_status', 0)
            ->where('dn.op_status', 0)
            ->where($where)
            ->group('itemValue')
            ->order('sort', 'asc')
            ->field('di.item_key itemKey,di.item_value itemValue,dn.code')
            ->select();

        return $sub;
    }
}