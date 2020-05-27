<?php
/**
 * Created by PhpStorm.
 * User: 12435
 * Date: 2020/5/9
 * Time: 10:47
 */

namespace app\consumer\controller\v1;

use app\common\model\Weixin;
use app\common\model\WxUserInfoModel;
use app\consumer\model\BloodSugarModel;
use app\consumer\validate\BloodSugarValidate;
use app\utils\Checkout;
use app\utils\CommonUtil;
use app\utils\Constant;
use app\utils\RemarkUtil;
use app\utils\Send;
use think\Request;

class BloodSugarController
{

    use Send;
    use Checkout;

    /**
     * 方法描述 获取记录表单
     *
     * @author   zhd
     * @date     2020-05-13 15:14:30
     * @param
     * @name time
     */
    public function queryRecordForm(Request $request)
    {


    }

    /**
     * 方法描述 获取血糖记录信息 如传时期则查询指定日期的信息 如不传日期则查询最近一天的信息
     *
     * @author   zhd
     * @date     2020-05-09 10:14:30
     * @param
     * @name time
     */
    public function queryRecodeInfo(Request $request)
    {
        /** 获取当前用户信息 */
        $userInfo = $request->userInfo;

        $infoData = $request->get('date', '');

        $recordCode = $request->get('recordCode', '');
        if ($recordCode == '') {

            self::returnMsg(4400);
        }

        /** 校验签名 */
        self::checkSign(
            $userInfo['unionid'],
            $userInfo['openid'],
            __METHOD__,
            WxUserInfoModel::USER_TYPE_CONSUMER,
            RemarkUtil::remark(__FUNCTION__),
            0
        );

        $where = [
            'result.is_delete' => 0,
            'result.op_status' => 0,
            'result.consumer_id' => $userInfo['id'],
            'indicator.report_code' => $recordCode,
            'indicator.is_delete' => 0,
            'indicator.op_status' => 0,
        ];

        $bloodSugarModel = new BloodSugarModel();

        // 若日期不等于空则为精确查询
        if ($infoData != '') {
            $where['record_date'] = $infoData;

            // 查询指定日期
            $result = $bloodSugarModel->queryBloodSugarInfo($where, 1);
        } else {

            // 查询最近一天
            $result = $bloodSugarModel->queryBloodSugarInfo($where, 0);
        }

        $resArray = $this->resentFiled($result, $recordCode);
        /*$data = array_values($resArray);

        if (key($resArray) != NULL) {
            $data[0]['recordDate'] = key($resArray);
        }*/

        self::returnMsg(200, $resArray);
    }


    /**
     * 方法描述 添加血糖记录 或 修改血糖记录
     *
     * @author   zhd
     * @date     2020-05-09 10:14:30
     * @param
     * @name time
     */
    public function operationBloodSugarInfo(Request $request)
    {
        /** 获取当前用户信息 */
        $userInfo = $request->userInfo;

        $param = $request->post();
        $bloodSugarValidate = new BloodSugarValidate();

        if (!$bloodSugarValidate->scene('checkData')->check($param)) {
            self::returnMsg(4400, []);
        }

        if (!isset($param['indicatorList']) || $param['indicatorList'] == null) {
            self::returnMsg(4400);
        }

        // 记录时间不能大于当前时间
        if (strtotime($param['recordDate']) > time()) {
            self::returnMsg(4400, [], '记录时间不能大于当前时间');
        }

        /** 校验签名 */
        self::checkSign(
            $userInfo['unionid'],
            $userInfo['openid'],
            __METHOD__,
            WxUserInfoModel::USER_TYPE_CONSUMER,
            RemarkUtil::remark(__FUNCTION__),
            0
        );

        // 参数校验
        $bloodSugarModel = new BloodSugarModel();
        $field = 'indicator_code indicatorCode, low_standard lowStandard, high_standard highStandard, one_day_only oneDayOnly';
        $indicator = $bloodSugarModel->selectCommon('t_user_indicator', ['report_code' => $param['recordCode'], 'is_delete' => 0, 'op_status' => 0], $field);

        if (empty($indicator)) {
            self::returnMsg(444);
        }

        // 进行参数校验
        $flag = 0;
        foreach ($param['indicatorList'] as $item => $value) {
            if ($value['value'] != '' || $value['value'] === 0) {

                $flag = 1;

                $key = '';
                foreach ($indicator as $i1 => $v1) {

                    if (!array_search($value['indicatorCode'], $v1)){
                        continue;
                    } else {
                        $key = $i1;
                    };
                }

                if ($key === '') {
                    self::returnMsg(4400, [], '未知的指标类型');
                }

                // 参数值校验
                if ($indicator[$key]['lowStandard'] != NULL && $indicator[$key]['highStandard'] != NULL) {
                    // 低标准值
                    $lowStandard = $indicator[$key]['lowStandard'];

                    // 高标准值
                    $highStandard = $indicator[$key]['highStandard'];

                    if (!($lowStandard < $value['value'] && $value['value'] <= $highStandard)) {
                        self::returnMsg(4400, [], '参数值必须在' . $lowStandard . '-' . $highStandard . '之间');
                    }
                }
            }
        }

        if ($flag == 0) {
            self::returnMsg(4400);
        }

        $template = [];
        foreach ($indicator as $item1 => $value1) {
            $template[$value1['indicatorCode']] = $value1['oneDayOnly'];
        }

        // 进行 新增 或 修改操作
        foreach ($param['indicatorList'] as $item => $value) {

            //if ($value['value'] != '') {

            if ($value['value'] == '') {
                $value['value'] = NULL;
            }

            $weiXin = new Weixin();

            $recordKey = isset($value['recordKey']) ? $value['recordKey'] : NULL;
            // 若传id则直接进行修改操作
            if (isset($value['resultId']) && $value['resultId'] != NULL) {

                $where = ['consumer_id' => $userInfo['id'], 'record_date' => $param['recordDate'], 'record_type' => $value['indicatorCode'], 'id' => $value['resultId']];
                $weiXin->updateCommon('t_user_record_result', $where, ['record_key' => $recordKey,'record_value' => $value['value'], 'value_unit' => $value['valueUnit']]);
            } else {
                // 查询数据是否存在
                $queryWhere = ['consumer_id' => $userInfo['id'], 'record_date' => $param['recordDate'], 'record_type' => $value['indicatorCode'], 'op_status' => 0, 'is_delete' => 0];
                $res = $weiXin->queryCommon('t_user_record_result', $queryWhere, 'id');

                // 若目标日没有数据 则直接插入数据
                if (empty($res) || $res['id'] == NULL) {

                    $weiXin->insertCommon('t_user_record_result', ['record_key' => $recordKey, 'record_date' => $param['recordDate'], 'record_type' => $value['indicatorCode'], 'record_value' => $value['value'], 'consumer_id' => $userInfo['id'], 'value_unit' => $value['valueUnit']]);
                } else {

                    // 若目标日有数据 则判断是否当日数据唯一
                    if (isset($template[$value['indicatorCode']]) && $template[$value['indicatorCode']] == 1) {
                        $weiXin->insertCommon('t_user_record_result', ['record_key' => $recordKey, 'record_date' => $param['recordDate'], 'record_type' => $value['indicatorCode'], 'record_value' => $value['value'], 'consumer_id' => $userInfo['id'], 'value_unit' => $value['valueUnit']]);
                    }

                    if (isset($template[$value['indicatorCode']]) && $template[$value['indicatorCode']] == 0) {

                        $where1 = ['consumer_id' => $userInfo['id'], 'record_date' => $param['recordDate'], 'record_type' => $value['indicatorCode']];
                        $weiXin->updateCommon('t_user_record_result', $where1, ['record_key' => $recordKey,'record_value' => $value['value'], 'value_unit' => $value['valueUnit']]);
                    }
                }
            }

            //}
        }

        self::returnMsg();
    }

    /**
     * 方法描述 删除记录信息
     *
     * @author   zhd
     * @date     2020-05-09 10:14:30
     * @param
     * @name time
     */
    public function deleteRecord(Request $request)
    {

        /** 获取当前用户信息 */
        $userInfo = $request->userInfo;

        $resultIdArray = $request->post("resultIdArray", '');
        if ($resultIdArray == '') {
            self::returnMsg(4400);
        }

        /** 校验签名 */
        self::checkSign(
            $userInfo['unionid'],
            $userInfo['openid'],
            __METHOD__,
            WxUserInfoModel::USER_TYPE_CONSUMER,
            RemarkUtil::remark(__FUNCTION__),
            0
        );

        $weiXin = new Weixin();
        foreach ($resultIdArray as $key => $value) {
            $weiXin->updateCommon('t_user_record_result', ['id' => $value, 'op_status' => 0], ['op_status' => 1]);
        }

        self::returnMsg();
    }

    /**
     * 方法描述 查询 血糖表格
     *
     * @author   zhd
     * @date     2020:05:11 10:14:30
     * @param
     * @name time
     */
    public function queryBloodSugarTable(Request $request)
    {
        /** 获取当前用户信息 */
        $userInfo = $request->userInfo;

        $page = $request->get('page', '1');

        $recordCode = $request->get('recordCode', '');
        if ($recordCode == '') {

            self::returnMsg(4400);
        }

        /** 校验签名 */
        self::checkSign(
            $userInfo['unionid'],
            $userInfo['openid'],
            __METHOD__,
            WxUserInfoModel::USER_TYPE_CONSUMER,
            RemarkUtil::remark(__FUNCTION__),
            0
        );

        $endDate = date("Y-m-d", time());
        $bloodSugarModel = new BloodSugarModel();

        $where = [
            'result.is_delete' => 0,
            'result.op_status' => 0,
            'result.consumer_id' => $userInfo['id'],
            'indicator.report_code' => $recordCode,
            'indicator.is_delete' => 0,
            'indicator.op_status' => 0,
        ];
        $recordDate = $bloodSugarModel->querySpecifiedInfo($where, 'min(record_date) recordDateMin');

        if (!empty($recordDate) && $recordDate[0]['recordDateMin'] != NULL) {
            $startDate = $recordDate[0]['recordDateMin'];

            $lastTime = [];
            if ($page > 1) {
                $lastTime = $this->computationTime($page - 1, $endDate, $startDate);
            }
            $target = $this->computationTime($page, $endDate, $startDate, $lastTime);

            $one = $this->computationTime(1, $endDate, $startDate);

            if ($page != 1 && $target['startDate'] == $one['startDate'] && $target['endDate'] == $one['endDate']) {
                self::returnMsg();
            }

            if (strtotime($target['endDate']) < strtotime($target['startDate'])) {
                self::returnMsg();
            }

            $whereTwo = [
                ['result.is_delete', '=', 0],
                ['result.op_status', '=', 0],
                ['result.consumer_id', '=', $userInfo['id']],
                ['result.record_date', '>=', $target['startDate']],
                ['result.record_date', '<=', $target['endDate']],
                ['indicator.report_code', '=', $recordCode],
                ['indicator.is_delete', '=', 0],
                ['indicator.op_status', '=', 0],
            ];

            // 查询相应数据
            $result = $bloodSugarModel->queryBloodSugarInfo($whereTwo, 1);

            // 组装结果集的时间序列
            $result = $this->dateSequence($result, $recordCode, $target['startDate'], $target['endDate']);


            self::returnMsg(200, $result);
        } else {

            self::returnMsg();
        }
    }

    /**
     * 方法描述 查询 血糖曲线
     *
     * @author   zhd
     * @date     2020:05:12 15:00:00
     * @param
     * @name time
     */
    public function queryBloodSugarCurve(Request $request)
    {

        /** 获取当前用户信息 */
        $userInfo = $request->userInfo;

        $recordCode = $request->get('recordCode', '');
        if ($recordCode == '') {

            self::returnMsg(4400);
        }

        /** 校验签名 */
        self::checkSign(
            $userInfo['unionid'],
            $userInfo['openid'],
            __METHOD__,
            WxUserInfoModel::USER_TYPE_CONSUMER,
            RemarkUtil::remark(__FUNCTION__),
            0
        );

        $bloodSugarModel = new BloodSugarModel();

        $field = 'value_days valueDays, is_interval isInterval, is_today isToday, interval_days intervalDays';

        $curveRule = $bloodSugarModel->selectCommon('t_user_record_curve_rule', ['report_code' => $recordCode, 'is_delete' => 0, 'op_status' => 0], $field);

        if (empty($curveRule)) {
            self::returnMsg(444, [], '曲线规则信息不存在');
        }

        $maxValueDay = $this->countMaxValueDay($curveRule);

        $startDate = date('Y-m-d', strtotime('-' . $maxValueDay . ' day', time()));
        $where = [
            ['result.is_delete', '=', 0],
            ['result.op_status', '=', 0],
            ['result.consumer_id', '=', $userInfo['id']],
            ['result.record_date', '>=', $startDate],
            ['indicator.report_code', '=', $recordCode],
            ['indicator.is_delete', '=', 0],
            ['indicator.op_status', '=', 0],
        ];

        // 查询相应数据
        $result = $bloodSugarModel->queryBloodSugarInfo($where, 1);

        // 加载时间序列结果
        $res = $this->dateSequence($result, $recordCode, $startDate, date('Y-m-d', time()));

        $collection = [];
        foreach ($curveRule as $item => $value) {
            $data = $this->extractIntervalData($res, $value['valueDays'], $value['isInterval'], $value['isToday'], $value['intervalDays']);

            $collection[$value['valueDays']] = $data;
        }

        self::returnMsg(200, $collection);
    }

    /**
     * 方法描述 查询 血糖曲线 （暂不用）
     *
     * @author   zhd
     * @date     2020:05:12 15:00:00
     * @param
     * @name time
     */
    public function queryBloodSugarCurveOld(Request $request)
    {

        /** 获取当前用户信息 */
        $userInfo = $request->userInfo;

        $recordCode = $request->get('recordCode', '');
        if ($recordCode == '') {

            self::returnMsg(4400);
        }

        $bloodSugarModel = new BloodSugarModel();

        $field = 'curve_alias curveAlias, indicator_code_list indicatorCodeList, value_days valueDays, is_interval isInterval, is_today isToday, interval_days intervalDays, indicator_alias indicatorAlias';

        $curveRule = $bloodSugarModel->selectCommon('t_user_record_curve_rule', ['report_code' => $recordCode, 'is_delete' => 0, 'op_status' => 0], $field);

        if (empty($curveRule)) {

            self::returnMsg(444);
        }

        $collection = [];

        $where = [
            'result.is_delete' => 0,
            'result.op_status' => 0,
            'result.consumer_id' => $userInfo['id'],
            'indicator.report_code' => $recordCode,
            'indicator.is_delete' => 0,
            'indicator.op_status' => 0,
        ];

        foreach ($curveRule as $item => $value) {
            $alias = $value['curveAlias'];
            // 若没有 , 号 则直接进行查询
            if (strpos($value['indicatorCodeList'], ',') === FALSE) {

                $last = $this->curveDataConversion($where, $value, $userInfo, $recordCode);

                $collection[$alias][$value['valueDays']][$value['indicatorAlias']] = $last;
            } else {

                // 指标code
                $indicatorCodeList = explode(',', $value['indicatorCodeList']);
                // 指标别名
                $indicatorAlias = explode(',', $value['indicatorAlias']);
                foreach ($indicatorCodeList as $k => $v) {

                    $value['indicatorCodeList'] = $v;
                    $last = $this->curveDataConversion($where, $value, $userInfo, $recordCode);

                    $collection[$alias][$value['valueDays']][$indicatorAlias[$k]] = $last;
                }
            };
        }

        self::returnMsg(200, $collection);
    }

    /**
     * 过滤数据库查询结果集
     * @param $result
     * @return array
     */
    private function resentFiled($result, $reportCode)
    {

        $bloodSugarModel = new BloodSugarModel();
        $res = $bloodSugarModel->selectCommon('t_user_indicator', ['report_code' => $reportCode, 'is_delete' => 0, 'op_status' => 0], 'indicator_code indicatorCode, one_day_only oneDayOnly');

        $template = [];
        if (empty($res)) {

            return $result;
        } else {
            foreach ($res as $item => $value) {
                $template[$value['indicatorCode']] = ['oneDayOnly' => $value['oneDayOnly']];
            }
        }

        if (empty($result)) {
            $data = [];
            foreach ($res as $item => $value) {
                if ($value['oneDayOnly'] == 0) {
                    $data[$value['indicatorCode']] = ['resultId' => '','recordDate' => '', 'value' => '', 'indicatorCode' => $value['indicatorCode'], 'valueUnit' => '', 'recordKey' => ''];
                } else {
                    $data[$value['indicatorCode']] = [];
                }
            }

            return $data;
        } else {

            $data = [];
            foreach ($result as $item => $value) {

                if ($template[$value['indicatorCode']]['oneDayOnly'] == 1) {
                    $data[$value['indicatorCode']][] = $value;
                } else {
                    $data[$value['indicatorCode']] = $value;
                }
            }

            foreach ($template as $item => $value) {

                if (isset($data[$item])) {

                    $template[$item] = $data[$item];
                } else {
                    if ($value['oneDayOnly'] == 0) {
                        $template[$item] = ['resultId' => '','recordDate' => '', 'value' => '', 'indicatorCode' => $item, 'valueUnit' => '', 'recordKey' => ''];
                    } else {
                        $template[$item] = [];
                    }
                }
            }

            return $template;
        }
    }

    /**
     * 构建日期结果序列
     * @param $data
     * @param $startDate
     * @param $endDate
     * @return array
     */
    private function dateSequence($data, $recordCode, $startDate, $endDate)
    {

        $bloodSugarModel = new BloodSugarModel();
        $resCodeList = $bloodSugarModel->selectCommon('t_user_indicator', ['report_code' => $recordCode, 'is_delete' => 0, 'op_status' => 0], 'indicator_code indicatorCode');

        $template = [];
        if (empty($resCodeList)) {

            return $resCodeList;
        } else {
            foreach ($resCodeList as $item => $value) {
                $template[$value['indicatorCode']] = '';
            }
        }

        $res = [];

        $fieldData = [];
        // 处理查询结果集
        foreach ($data as $item => $value) {
            if (isset($fieldData[$value['recordDate']])) {

                $fieldData[$value['recordDate']][$value['indicatorCode']] = $value['value'];

            } else {

                $template[$value['indicatorCode']] = $value['value'];

                $fieldData[$value['recordDate']] = $template;

                $template[$value['indicatorCode']] = '';
            }
        }

        while ($endDate != $startDate) {

            // 若查询结果为空 则拼装空结果集放入总结果集中 ； 若不为空则将数据组装放入结果集中
            if (isset($fieldData[$endDate])) {

                $fieldData[$endDate]['date'] = date('m/d', strtotime($endDate));
                $fieldData[$endDate]['dateStr'] = date('m月d日', strtotime($endDate));
                $fieldData[$endDate]['timeStamp'] = strtotime($endDate);
                $res[] = $fieldData[$endDate];
            } else {

                $template['date'] = date('m/d', strtotime($endDate));
                $template['dateStr'] = date('m月d日', strtotime($endDate));
                $template['timeStamp'] = strtotime($endDate);

                $res[] = $template;

                // 重置该字段值
                $template['date'] = '';
                $template['dateStr'] = '';
                $template['timeStamp'] = '';
            }

            $endDate = date('Y-m-d', strtotime('-1 day', strtotime($endDate)));
        }

        // 对开始时间 进行处理(及数据集的最后一条记录)
        if (isset($fieldData[$startDate])) {

            $fieldData[$startDate]['date'] = date('m/d', strtotime($startDate));
            $fieldData[$endDate]['dateStr'] = date('m月d日', strtotime($endDate));
            $fieldData[$endDate]['timeStamp'] = strtotime($endDate);
            $res[] = $fieldData[$startDate];
        } else {

            $template['date'] = date('m/d', strtotime($startDate));
            $template['dateStr'] = date('m月d日', strtotime($endDate));
            $template['timeStamp'] = strtotime($endDate);
            $res[] = $template;

            // 重置该字段值
            $template['date'] = '';
            $template['dateStr'] = '';
            $template['timeStamp'] = '';
        }

        return $res;
    }

    /**
     * 处理血糖记录表的开始、结束时间判定
     * @param $page
     * @param $endDate
     * @param $startDate
     * @return array
     */
    private function computationTime($page, $endDate, $startDate, $lastTime = [])
    {
        // 计算天数
        $day = Constant::BLOOD_SUGAR_END_DATE + ($page - 1) * 30;

        $targetDate = date("Y-m-d",strtotime('-' . $day . ' day', strtotime($endDate)));

        if (strtotime($targetDate) >= strtotime($startDate)) {
            $startDate = $targetDate;
        }

        $endDate = date("Y-m-d",strtotime('+' . Constant::BLOOD_SUGAR_END_DATE . ' day', strtotime($startDate)));

        if (!empty($lastTime)) {
            $endDate = date("Y-m-d",strtotime('-' . 1 . ' day', strtotime($lastTime['startDate'])));
        }

        if (strtotime($endDate) > time()) {
            $endDate = date("Y-m-d", time());
        }

        return ['startDate' => $startDate, 'endDate' => $endDate];
    }


    /**
     * 构建图形数据
     * @param $where
     * @param $value
     * @param $userInfo
     * @param $recordCode
     * @return array
     */
    private function curveDataConversion($where, $value, $userInfo, $recordCode)
    {

        $where['result.record_type'] = $value['indicatorCodeList'];

        // 查询
        $bloodSugarModel = new BloodSugarModel();
        $recordDate = $bloodSugarModel->querySpecifiedInfo($where, 'max(record_date) recordDateMax');

        // 如果为空 则直接将空结果集放入结果集合中
        if (empty($recordDate) || $recordDate[0]['recordDateMax'] == NULL) {

            return [];
        }

        // 1.若不为空 则查询数据集
        // 2.判断是否需要间隔时间 isInterval == 0 为不间隔时间 ; isInterval == 1 为需要间隔时间计算
        $day = $value['valueDays'] - 1;
        $startDate = date('Y-m-d', strtotime('-' . $day . ' day', strtotime($recordDate[0]['recordDateMax'])));

        $where = [
            ['result.is_delete', '=', 0],
            ['result.op_status', '=', 0],
            ['result.consumer_id', '=', $userInfo['id']],
            ['result.record_date', '>=', $startDate],
            ['result.record_date', '<=', $recordDate[0]['recordDateMax']],
            ['indicator.report_code', '=', $recordCode],
            ['indicator.is_delete', '=', 0],
            ['indicator.op_status', '=', 0],
            ['result.record_type', '=', $value['indicatorCodeList']],
        ];

        // 查询相应数据
        $result = $bloodSugarModel->queryBloodSugarInfo($where, 1);
        $resultArr = $this->dateSequence($result, $recordCode, $startDate, $recordDate[0]['recordDateMax']);

        if ($value['isInterval'] == 0) {

            // 切换数据排序顺序
            $last = [];
            $count = count($resultArr);

            for ($i = 0; $i < count($resultArr); $i++) {
                $last[] = ['value' => $resultArr[$count - 1][$value['indicatorCodeList']], 'date' => $resultArr[$count - 1]['date'], 'dateStr' => $resultArr[$count - 1]['dateStr'], 'timeStamp' => $resultArr[$count - 1]['timeStamp']];
                $count--;
            }

        } else {

            $intervalDate = $value['isToday'] == 0 ? $value['intervalDays'] - 1 : $value['intervalDays'];

            $first = strtotime('-' . $day . ' day', strtotime($recordDate[0]['recordDateMax']));

            $last = [];

            $stop = true;

            $dayFlag = 0;

            // 判断减去天数是否是奇数 0 = 奇数 1 = 偶数
            if($day % 2 == 0) {
                $dayFlag = 1;
            }

            while ($stop) {
                if ($first <= strtotime($recordDate[0]['recordDateMax'])) {
                    foreach ($resultArr as $i2 => $v2) {
                        if ($first == $v2['timeStamp']) {

                            $last[] = ['value' => $v2[$value['indicatorCodeList']], 'date' => $v2['date'], 'dateStr' => $v2['dateStr'], 'timeStamp' => $v2['timeStamp']];
                        }
                    }

                    $first = strtotime('+' . $intervalDate . ' day', $first);
                    if ($dayFlag == 0 && strtotime('+1 day', $first) == strtotime($recordDate[0]['recordDateMax'])) {
                        $first = strtotime('+1 day', $first);
                    }
                } else {

                    $stop = FALSE;
                }
            }
        }

        return $last;
    }

    /**
     * 提取间隔数据
     * $data 数据集
     * @param $valueDays 取值天数
     * @param $isInterval 是否间隔
     * @param $isToday 是否计算今天
     * @param $intervalDays 间隔天数
     */
    private function extractIntervalData($data, $valueDays, $isInterval, $isToday, $intervalDays)
    {

        // 如果不间隔 则取目标天数的数据
        $last = [];

        if ($isInterval == 0) {

            // 获取指定天数的数据
            foreach ($data as $item => $value) {
                if ($item >= $valueDays) {
                    break;
                }

                $last[] = $value;
            }
            $last = array_reverse($last);

        } else {

            $current = strtotime(date('Y-m-d'), time());
            $intervalDate = $isToday == 0 ? $intervalDays - 1 : $intervalDays;

            $day = $isToday == 0 ? $valueDays - 1 : $valueDays;

            $first = strtotime('-' . $day . ' day', $current);

            $stop = true;

            while ($stop) {

                // 如果开始时间不大于当前时间 就需要去寻找相同时间戳的数据
                if ($first <= $current) {
                    foreach ($data as $i2 => $v2) {
                        if ($first == $v2['timeStamp']) {

                            $last[] = $v2;
                        }
                    }

                    $first = strtotime('+' . $intervalDate . ' day', $first);
                    if (strtotime('+' . $intervalDate . ' day', $first) > $current && $first < $current) {
                        $first = $current;
                    }
                } else {

                    $stop = FALSE;
                }
            }
        }

        return $last;
    }

    /**
     * 计算最大时间区间
     *
     */
    private function countMaxValueDay($data)
    {

        $day = 0;
        foreach ($data as $i => $v) {
            $valueDays = $v['isToday'] == 0 ? $v['valueDays'] - 1 : $v['valueDays'];
            if ($valueDays > $day) {
                $day = $valueDays;
            }
        }

        return $day;
    }
}
