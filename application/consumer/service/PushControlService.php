<?php

namespace app\consumer\service;

use app\common\model\Weixin;
use think\Db;
use think\facade\Log;

class PushControlService
{
    protected $table = 't_common_push_control';
    protected $cTable = 't_consumer_push_control';

    /**
     * 获取用户推送控制项
     */
    public function getConsumerPushControl($consumerId = 0)
    {
        try {
            if ( !$consumerId) return [];

            $where = ['a.status' => 1];
            $field = 'a.id controlId, a.name, a.desc, a.remind_text remindText, 
                    a.sample_img sampleImg, IFNULL(b.is_close,0) as isClose';

            return Db::name($this->table)->alias('a')
                ->join($this->cTable . ' b', "b.control_id = a.id and b.consumer_id = {$consumerId}", 'left')
                ->where($where)
                ->order('a.sort ')
                ->field($field)
                ->select();
        } catch (\Exception $e) {
            Log::error('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", ['message:' => $e->getMessage()]);

            return [];
        }
    }

    /**
     * 设置用户推送控制项
     */
    public function setConsumerPushControl(array $params)
    {
        Db::startTrans();
        try {
            if (empty($params['consumerId'])) return ['code' => 610001, 'msg' => '用户信息获取失败'];
            if (empty($params['controlId'])) return ['code' => 610001, 'msg' => '控制项传入失败'];
            $isClose = !empty($params['isClose']) ? $params['isClose'] : 0;

            $model  = new Weixin();
            $filter = ['consumer_id' => $params['consumerId'], 'control_id' => $params['controlId']];
            $item   = $model->queryCommon($this->cTable, $filter, 'id');
            $set    = [];
            if ($isClose == 1) {              //关闭
                $item ? $set = ['is_close' => 1] : $filter['is_close'] = 1;
            } else {                            //开启
                $item ? $set = ['is_close' => 0] : $filter['is_close'] = 0;
            }
            if ($set) {
                $set['update_time'] = date('Y-m-d H:i:s');
                $model->updateCommon($this->cTable, $filter, $set);
            } else {
                $model->insertCommon($this->cTable, $filter);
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
     * 获取推送关闭项的用户
     */
    public function getControlConsumer($controlKey, $consumerId = 0)
    {
        if ( !$controlKey) return [];

        $where = [
            ['a.status', '=', 1],
            ['b.is_close', '=', 1],
        ];
        if (is_array($controlKey)) {
            $where[] = ['a.key', 'in', $controlKey];
        } else {
            $where[] = ['a.key', '=', $controlKey];
        }

        if ($consumerId) {
            $where[] = ['b.consumer_id', '=', $consumerId];

            $res = Db::name($this->table)->alias('a')
                ->join($this->cTable . ' b', 'b.control_id = a.id')
                ->where($where)->field('b.id')->find();

            return $res;
        }

        $field = 'a.key, b.consumer_id';
        $res   = Db::name($this->table)->alias('a')
            ->join($this->cTable . ' b', 'b.control_id = a.id')
            ->where($where)->field($field)->select();

        $result = [];
        foreach ($res as $r) {
            $result[$r['key']][] = $r['consumer_id'];
        }

        return $result;
    }
}