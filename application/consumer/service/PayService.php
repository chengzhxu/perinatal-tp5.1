<?php

namespace app\consumer\service;

use app\admin\model\HospitalModel;
use app\common\model\Weixin;
use app\common\service\MiddleService;
use think\Db;
use think\facade\Log;

class PayService
{
    protected $orderNumPrefix = 'WCPT';
    protected $channelId = 'perinatal_customer';                //H5
    protected $mpChannelId = 'perinatal_customer_mina';              //小程序
    protected $mpToken = 'perinatal_consumer_manage';
    protected $tradeType = 'JSAPI';
    protected $orderTimeoutMinutes = 15;                    //订单超时时长 - 分钟

    //支付结果
    const PAY_CALLBACK_UNPAID = 0;                    //待支付
    const PAY_CALLBACK_FAIL = 1;                    //失败
    const PAY_CALLBACK_SUC = 2;                     //成功
    const PAY_CALLBACK_TIMEOUT = 3;                     //超时未支付

    //套餐周期类型
    const COMBO_PACKAGE_DAY = 0;                    //日
    const COMBO_PACKAGE_WEEK = 1;                    //周
    const COMBO_PACKAGE_MONTH = 2;                    //月
    const COMBO_PACKAGE_QUARTER = 3;                   //季度
    const COMBO_PACKAGE_YEAR = 4;                     //年
    const COMBO_PACKAGE_FOREVER = 9;                     //永久

    /**
     * 获取医院套餐
     *
     * @param $hospitalId
     *
     * @return array
     */
    public function getCombo($consumerId, $hospitalId = 0)
    {
        try {
            if ( !$consumerId && !$hospitalId) return ['code' => 610001, 'msg' => '参数传入失败'];
            if ( !$hospitalId) {
                $hospital = (new HospitalModel())->findConsumerHospitalIfo($consumerId, ['hospital.id']);
                if ($hospital) $hospitalId = $hospital['id'];
            }
            if ( !$hospitalId) return ['code' => 610001, 'msg' => '参数传入失败'];

            $model = new Weixin();
            $where = ['hospital_id' => $hospitalId, 'is_effective' => 1];
            $field = 'id comboId, duration_title durationTitle, price, spec_title specTitle, sub_title subTitle';
            $res   = $model->selectCommon('t_pay_hospital_combo', $where, $field, 1, 3, 'sort')->toArray();
            if (empty($res['data'])) {                   //获取默认套餐
                $where['hospital_id'] = 0;
                $res                  = $model->selectCommon('t_pay_hospital_combo', $where, $field, 1, 3, 'sort')->toArray();
            }
            $combo = !empty($res['data']) ? $res['data'] : [];

            $bannerWhere = ['is_delete' => 0];
            $bannerField = 'title, img_url imgUrl, desc';
            $bannerRes   = $model->selectCommon('t_pay_background_banner', $bannerWhere, $bannerField, 1, 10, 'sort')->toArray();
            $banner      = !empty($bannerRes['data']) ? $bannerRes['data'] : [];

            $result = [
                'combo'  => $combo,
                'banner' => $banner
            ];

            return ['code' => 200, 'msg' => '', 'data' => $result];
        } catch (\Exception $e) {
            Log::error('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", ['message:' => $e->getMessage()]);

            return ['code' => $e->getCode(), 'msg' => $e->getMessage()];
        }
    }


    /**
     * 发起支付
     *
     * @param array $params
     *
     * @return array
     */
    public function setupPay(array $params)
    {
        Db::startTrans();
        try {
            Log::record('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]" . ";param:" . json_encode($params), 'log');

            if ( !$params['consumerId']) return ['code' => 610001, 'msg' => '用户传入失败'];
            if ( !$params['comboId']) return ['code' => 610001, 'msg' => '请选择套餐'];

            $model = new Weixin();

            $openId    = $params['openId'];
            $channelId = !empty($params['channelId']) ? $params['channelId'] : $this->channelId;
            if ($channelId == $this->mpChannelId) {              //小程序下单 - 获取小程序用户 openid
                $mpConfig = $model->queryCommon('t_wx_mp_config',
                    ['mp_token' => $this->mpToken, 'is_delete' => 0], 'id');
                if ( !$mpConfig) return ['code' => 610001, 'msg' => '小程序配置异常，请联系管理员'];

                $mpUser = $model->queryCommon('t_wx_mp_user_info',
                    ['consumer_id' => $params['consumerId'], 'mp_id' => $mpConfig['id']], 'openid');
                if ( !$mpUser || empty($mpUser['openid'])) return ['code' => 610001, 'msg' => '小程序用户获取失败，请联系管理员'];

                $openId = $mpUser['openid'];
            }

            $where = ['id' => $params['comboId'], 'is_effective' => 1];
            $combo = $model->queryCommon('t_pay_hospital_combo', $where, '*');
            if ( !$combo) return ['code' => 610002, 'msg' => '未找到对应的套餐信息'];

            $mchId = config('app.consumer_combo_mchid');
            if ( !$mchId) return ['code' => 610003, 'msg' => '商户配置异常，请联系管理员'];

            $ip         = get_client_ip();
            $orderNum   = $this->createOrderNum();            //业务订单号
            $orderParam = [
                'consumerId' => $params['consumerId'],
                'orderNum'   => $orderNum,
                'comboId'    => $params['comboId'],
                'price'      => $combo['price'],
                'mchId'      => $mchId,
                'ip'         => $ip,
                'channel'    => $channelId
            ];
            $orderId    = $this->createOrder($orderParam);                //生成业务订单
            if ( !$orderId) return ['code' => 610004, 'msg' => '订单创建失败，请稍后重试'];

            //预支付下单 - 中台
            $payData = [
                'productId'  => "combo_" . $params['comboId'],
                'mchId'      => $mchId,
                'mchOrderNo' => $orderNum,
                'channelId'  => $channelId,
                'currency'   => 'cny',
                'amount'     => $combo['price'] * 100,
                'clientIp'   => $ip,
                'subject'    => $combo['sub_title'],
                'body'       => $combo['sub_title'],
                'extra'      => json_encode(['openId' => $openId]),
                'tradeType'  => !empty($params['tradeType']) ? $params['tradeType'] : $this->tradeType,
                'orderId'    => $orderId,
            ];
            $payRes  = (new MiddleService())->payOrder($payData);
            if ( !$payRes || empty($payRes['prepayId'])) return ['code' => 610005, 'msg' => '支付异常，请稍后重试'];

            $orderSet = [
                'prepay_id'  => $payRes['prepayId'],
                'pay_result' => json_encode($payRes)
            ];
            $model->updateCommon('t_pay_consumer_order', ['id' => $orderId], $orderSet);

            Db::commit();
        } catch (\Exception $e) {
            Log::error('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", ['message:' => $e->getMessage()]);
            Db::rollback();

            return ['code' => $e->getCode(), 'msg' => $e->getMessage()];
        }

        return ['code' => 200, 'msg' => '', 'data' => $payRes];
    }


    /**
     * 支付结果回调
     *
     * @param array $params
     *
     * @return array
     */
    public function payCallback(array $params)
    {
        Db::startTrans();
        try {
            Log::record('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]" . ";param:" . json_encode($params), 'log');

            if ( !$params['mchOrderNo']) return ['code' => 610001, 'msg' => '业务订单传入失败'];
            $status = !empty($params['status']) ? $params['status'] : 0;
            if ($status) {
                $model = new Weixin();

                $where = ['order_num' => $params['mchOrderNo']];
                $order = $model->queryCommon('t_pay_consumer_order', $where, '*');
                if ( !$order) return ['code' => 610002, 'msg' => '未找到对应的订单信息'];

                Log::record('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]" . ";consumerOrder:" . json_encode($order), 'log');
                if ($order['status'] == self::PAY_CALLBACK_UNPAID) {
                    $set = [];
                    switch ($status) {
                        case self::PAY_CALLBACK_FAIL:                         //支付失败
                            $set = [
                                'status'   => self::PAY_CALLBACK_FAIL,
                                'pay_time' => date('Y-m-d H:i:s')
                            ];
                            break;
                        case self::PAY_CALLBACK_SUC:
                            $set = [
                                'status'   => self::PAY_CALLBACK_SUC,
                                'pay_time' => date('Y-m-d H:i:s')
                            ];
                            break;
                    }
                    if ($set) {
                        $model->updateCommon('t_pay_consumer_order', ['id' => $order['id']], $set);
                        $consumerWhere = ['id' => $order['consumer_id']];
                        $consumer      = $model->queryCommon('t_wx_consumer_info', $consumerWhere, '*');
                        $orderDetail   = $model->queryCommon('t_pay_consumer_order_detail', ['order_id' => $order['id']], '*');
                        $combo         = [];
                        if ( !empty($orderDetail['combo_id'])) {
                            $comboWhere = ['id' => $orderDetail['combo_id']];
                            $combo      = $model->queryCommon('t_pay_hospital_combo', $comboWhere, '*');
                        }
                        if ($consumer && $combo) {
                            //计算用户套餐服务时长
//                            $vipExpireTimes = strtotime($consumer['vip_expire_time']);
                            $comboDays      = $this->getComboDays($combo['pack_type'], $combo['pack_val']);
                            $comboTimes     = $comboDays * 24 * 60 * 60;
//                            if ($vipExpireTimes > time()) {                   //累加服务时长
//                                $expireTime = date('Y-m-d H:i:s', $vipExpireTimes + $comboTimes);
//                            } else {
//                                $expireTime = date('Y-m-d H:i:s', time() + $comboTimes);
//                            }

                            //更新用户付费信息
//                            $consumerSet = [
//                                'is_vip'          => 1,
//                                'vip_expire_time' => $expireTime
//                            ];
//                            $model->updateCommon('t_wx_consumer_info', $consumerWhere, $consumerSet);
                            $this->insertConsumerVipLog($order['consumer_id'], $combo['hospital_id'], $comboTimes);
                        }
                    }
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
     * 记录用户 vip 信息
     */
    private function insertConsumerVipLog($consumerId = 0, $hospitalId = 0, $comboTimes = 0)
    {
        try {
            if ( !$consumerId || !$hospitalId || !$comboTimes) return FALSE;

            $table = 't_consumer_pay_log';
            $model = new Weixin();

            $where = [
                'consumer_id' => $consumerId,
                'hospital_id' => $hospitalId
            ];
            $res   = $model->queryCommon($table, $where, 'id, service_time');
            if (empty($res)) {
                $data = [
                    'consumer_id'  => $consumerId,
                    'hospital_id'  => $hospitalId,
                    'pay_time'     => date('Y-m-d H:i:s'),
                    'service_time' => date('Y-m-d H:i:s', time() + $comboTimes)
                ];
                $model->insertCommon($table, $data);
            } else {
                $set['pay_time'] = date('Y-m-d H:i:s');
                if (strtotime($res['service_time']) < time()) {
                    $set['service_time'] = date('Y-m-d H:i:s', time() + $comboTimes);
                } else {
                    $set['service_time'] = date('Y-m-d H:i:s', strtotime($res['service_time']) + $comboTimes);
                }
                $model->updateCommon($table, $where, $set);
            }
        } catch (\Exception $e) {
            Log::error('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", ['message:' => $e->getMessage()]);

            return FALSE;
        }

        return TRUE;
    }


    //计算套餐服务时长
    private function getComboDays($packType, $packVal)
    {
        $days = 0;
        switch ($packType) {
            case self::COMBO_PACKAGE_DAY:               //天
                $days = $packVal;
                break;
            case self::COMBO_PACKAGE_WEEK:              //周
                $days = $packVal * 7;
                break;
            case self::COMBO_PACKAGE_MONTH:             //月
                $days = $packVal * 30;
                break;
            case self::COMBO_PACKAGE_QUARTER:           //季度
                $days = $packVal * 90;
                break;
            case self::COMBO_PACKAGE_YEAR:              //年
                $days = $packVal * 365;
                break;
            case self::COMBO_PACKAGE_FOREVER:           //永久
                $days = $packVal * 36500;
                break;
        }

        return $days;
    }


    //创建业务订单
    private function createOrder(array $params)
    {
        $validateArr = ['consumerId', 'orderNum', 'price', 'mchId'];
        foreach ($validateArr as $v) {
            if ( !$params[$v]) return FALSE;
        }

        $model = new Weixin();

        $order   = [
            'consumer_id' => $params['consumerId'],
            'mchid'       => $params['mchId'],
            'order_num'   => $params['orderNum'],
            'currency'    => 'cny',
            'total_price' => $params['price'],
            'type'        => 1,
            'ip'          => !empty($params['ip']) ? $params['ip'] : get_client_ip(),
            'channel'     => !empty($params['channel']) ? $params['channel'] : '',
            'order_time'  => date('Y-m-d H:i:s', time()),
            'remark'      => !empty($params['remark']) ? $params['remark'] : '',
        ];
        $orderId = $model->insertCommon('t_pay_consumer_order', $order);
        if ( !$orderId) return FALSE;

        $orderDetail = [
            'order_id'    => $orderId,
            'combo_id'    => !empty($params['comboId']) ? $params['comboId'] : 0,
            'price'       => $params['price'],
            'number'      => 1,
            'total_price' => $params['price'],
            'remark'      => !empty($params['remark']) ? $params['remark'] : ''
        ];
        if ( !$model->insertCommon('t_pay_consumer_order_detail', $orderDetail)) return FALSE;

        return $orderId;
    }


    //生成业务订单号
    private function createOrderNum()
    {
        $random   = randomKeys(8, TRUE);
        $orderNum = $this->orderNumPrefix . date('Ymd', time()) . $random;

        $where = ['order_num' => $orderNum];
        if ( !(new Weixin())->queryCommon('t_pay_consumer_order', $where, 'id')) return $orderNum;

        return $this->createOrderNum();
    }


    /**
     * 患者人数套餐 - check 数量
     *
     * @param int $type 类型
     * @param int $val 值
     *
     * @return bool
     */
    public function checkHospitalConsumerCombo($type = 0, $val = 0, $consumerId = 0)
    {
        try {
            Log::record('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]" . ";type:" . $type . ";val:" . $val, 'log');
            if ( !$type || !$val) return FALSE;

            $hospitalId = 0;
            switch ($type) {
                case 1:                 //医院
                    $hospitalId = $val;
                    break;
                case 2:                 //门诊
                    $hospital = (new HospitalModel())->findHospitalByRelOutpatient($val, ['hospital.id']);
                    if ($hospital) $hospitalId = $hospital['id'];
                    break;
                case 3:                 //用户
                    $hospital   = (new HospitalModel())->findConsumerHospitalIfo($val, ['hospital.id']);
                    $consumerId = $val;
                    if ($hospital) $hospitalId = $hospital['id'];
                    break;
            }

            if ( !$hospitalId || !$consumerId) return FALSE;

            //判断是否患者人数套餐
            $model      = new Weixin();
            $comboWhere = ['hospital_id' => $hospitalId, 'is_enable' => 1];
            $combo      = $model->queryCommon('t_pay_hospital_consumer_combo', $comboWhere, '*');
            Log::record('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]" . ";combo:" . json_encode($combo), 'log');

            if ( !$combo) return FALSE;

            if (intval($combo['use_count']) >= intval($combo['total_count'])) {
                return TRUE;
            } else {
                $comboDetailWhere = ['combo_id' => $combo['id'], 'consumer_id' => $consumerId];
                $res              = $model->queryCommon('t_pay_hospital_consumer_combo_detail', $comboDetailWhere, '*');
                if ( !$res) {
                    $model->insertCommon('t_pay_hospital_consumer_combo_detail', $comboDetailWhere);
                    $model->updateCommon('t_pay_hospital_consumer_combo', $comboWhere,
                        ['use_count' => intval($combo['use_count']) + 1]);
                } else {
                    $model->updateCommon('t_pay_hospital_consumer_combo_detail', $comboDetailWhere, ['update_time' => date('Y-m-d H:i:s')]);
                }
            }
        } catch (\Exception $e) {
            Log::error('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", ['message:' => $e->getMessage()]);

            return FALSE;
        }

        return FALSE;
    }


    /**
     * 更新订单状态（超时未支付） - 定时执行
     */
    public function setOrderTimeout()
    {
        try {
            $mchId    = config('app.consumer_combo_mchid');
            $lastTime = date('Y-m-d H:i:s', time() - $this->orderTimeoutMinutes * 60);
            //超时未支付订单
            $where = [
                ['status', '=', 0],
                ['order_time', '<', $lastTime]
            ];
            if ($mchId) $where[] = ['mchid', '=', $mchId];
            $set = ['status' => self::PAY_CALLBACK_TIMEOUT];

            (new Weixin())->updateCommon('t_pay_consumer_order', $where, $set);
        } catch (\Exception $e) {
            Log::error('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", ['message:' => $e->getMessage()]);
        }
    }


    /**
     * 更新用户 VIP 状态 - 超出服务周期
     */
    public function resetConsumerVip()
    {
        try {
            $where = [
                ['is_vip', '<>', 0],
                ['vip_expire_time', '<', date('Y-m-d H:i:s')]
            ];

            (new Weixin())->updateCommon('t_wx_consumer_info', $where, ['is_vip' => 0]);
        } catch (\Exception $e) {
            Log::error('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", ['message:' => $e->getMessage()]);
        }
    }
}