<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2021/1/7 14:35
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\common\service;

use app\common\model\Weixin;
use app\consumer\model\VisitModel;
use app\doctor\model\WxPushnoticebatchModel;
use app\utils\BaseUtil;
use app\utils\DateUtil;
use app\utils\Send;

class VisitService
{

    use Send;

    public function checkVisitLimit($relOutpatientId, $appointmentDate, $type)
    {
        $flag = (new EventService())->sendEvent('check_visit_limit',
            [
                'outpatientId'    => $relOutpatientId,
                'appointmentDate' => $appointmentDate,
                'type'            => $type
            ]
        );

        if ( !$flag) {
            self::returnMsg(5009);
        }
    }

    /**
     * 方法描述 : 随访预约日期
     *
     * @param $num : 比较大小
     * @param $strDate : 当前日期
     * @return array : 返回数组
     * @author   zhd
     * @datetime 2021-01-07 15:44:30
     */
    public function appointmentArray($num, $strDate)
    {
        $date = [];

        if ($num >= 7) {
            $date[0] = DateUtil::dateBefore($strDate, 1);
            $date[1] = DateUtil::dateBefore($strDate, 3);
            $date[2] = DateUtil::dateBefore($strDate, 7);
        } else if ($num >= 3 && $num < 7) {
            $date[0] = DateUtil::dateBefore($strDate, 1);
            $date[1] = DateUtil::dateBefore($strDate, 3);
        } else if ($num >= 0 && $num < 3) {

            $date[0] = DateUtil::dateBefore($strDate, 1);
        }

        return $date;
    }

    /**
     * 方法描述 : 添加随访通知信息
     *
     * @param $pushModelArray : 随访数组
     * @param $param : 入参
     * @author   zhd
     * @datetime 2021-01-07 15:46:30
     */
    public function addPushNoticeBatch($pushModelArray, $param)
    {
        //添加随访通知
        for ($i = 0; $i < count($pushModelArray); $i++) {
            $wxPushnoticebatchModel                 = new WxPushnoticebatchModel();
            $wxPushnoticebatchModel->visit_id       = $param['visitId'];
            $wxPushnoticebatchModel->target_id      = $param['consumer_id'];
            $wxPushnoticebatchModel->user_type      = 1;
            $wxPushnoticebatchModel->operate_remark = "添加随访记录";
            $wxPushnoticebatchModel->temp_id        = "visit_template";
            $wxPushnoticebatchModel->push_time      = $pushModelArray[$i];

            $wxPushnoticebatchModel->save();
        }
    }

    public function switchTime($visitType)
    {
        switch ($visitType) {
            case 1:
                return '09:00:00';
                break;
            case 2:
                return '14:00:00';
                break;
            default:
                return '';
                break;
        }
    }

    public function getVisitNum($relOutpatient, $date)
    {
        $result = [
            1 => ['todayNum' => 0],
            2 => ['todayNum' => 0],
        ];
        $maxNum = 1000;

        // 查询随访预约信息
        $visitModel = new VisitModel();
        $data       = $visitModel->countVisitNum($relOutpatient, $date);
        if ( !empty($data)) {
            foreach ($data as $item => $value) {
                if ($value['visitType'] === 0 || $value['visitType'] === 1) {
                    $result[1]['todayNum'] += $value['num'];
                }
                if ($value['visitType'] === 2) {
                    $result[2]['todayNum'] += $value['num'];
                }
            }
        }

        // 查询随访人数限制信息
        $weiXin = new Weixin();
        $limit  = $weiXin->queryCommon('t_visit_limit', ['hospital_outpatient_id' => $relOutpatient, 'is_open' => 0, 'is_delete' => 0], 'am_num amNum, pm_num pmNum, num');

        if ( !empty($limit)) {
            $result[1]['limitNum'] = $limit['amNum'] == NULL ? '∞' : $limit['amNum'];
            $result[2]['limitNum'] = $limit['pmNum'] == NULL ? '∞' : $limit['pmNum'];
        } else {
            $result[1]['limitNum'] = '∞';
            $result[2]['limitNum'] = '∞';
        }

        $res = [
            'num'      => $result[1]['todayNum'] + $result[2]['todayNum'],
            'limitNum' => $limit['num'] ? $limit['num'] : $maxNum,
        ];

        return $res;
    }
}