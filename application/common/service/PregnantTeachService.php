<?php

namespace app\common\service;

use app\admin\model\HospitalModel;
use app\common\logic\redis\RedisManager;
use app\common\model\TeachCategoryHospitalModel;
use app\common\model\TeachCategoryModel;
use app\common\model\TeachCustomModel;
use app\common\model\TeachPrintModel;
use app\common\model\TeachSchemaModel;
use app\common\model\TeachSchemaVideoModel;
use app\common\model\TeachVideoModel;
use app\common\model\Weixin;
use app\doctor\model\InterventionModel;
use app\utils\BaseUtil;
use app\utils\Constant;
use think\Db;
use think\facade\Log;

class PregnantTeachService
{
    protected $consumerCurrentSchemaId = 0;
    protected $schemaCover = "";

    /**
     * 获取菜单 Tree
     */
    public function getCategoryTree($hospitalId = 0)
    {
        if ( !$hospitalId) return [];

        $model = new TeachCategoryModel();

        $categoryList = $this->getAllCategory($hospitalId, $model);

        $result = $this->transCategoryTree($categoryList);

        $redis            = RedisManager::getRedisConn();
        $hospitalRedisKey = sprintf(Constant::PREGNANT_TEACH_CATEGORY_HOSPITAL_MENU, $hospitalId);
        $cateMenu         = $redis->get($hospitalRedisKey);
        $newCateMenu      = json_encode($result, JSON_UNESCAPED_UNICODE);

        if ( !$cateMenu || $cateMenu != $newCateMenu) {
            $redis->set($hospitalRedisKey, $newCateMenu);
            $childrenRedisKey = sprintf(Constant::PREGNANT_TEACH_CATEGORY_HOSPITAL_CHILDREN, $hospitalId, 0);
            $redis->set($childrenRedisKey, implode(',', array_column($categoryList, 'id')));
            $this->setChildrenCode($categoryList, $hospitalId, $redis);
        }

        return $result;
    }

    private function getAllCategory($hospitalId = 0, $model = NULL)
    {
        if ( !$hospitalId) return [];
        if ( !$model) $model = new TeachCategoryModel();

        //获取医院自定义菜单
        $categoryList = $model->fetchCategoryByHospital($hospitalId);
        if ( !$categoryList) {          //没有设置自定义菜单 - 获取默认菜单
            $field        = 'id, title, parent_id parentId';
            $categoryList = $model->fetchCategoryList([], $field);
        }

        return $categoryList;
    }

    /**
     * 更新医院科教菜单
     */
    public function updateCategory(array $params)
    {
        Db::startTrans();
        try {
            $hospitalId = !empty($params['hospitalId']) ? $params['hospitalId'] : 0;
            if ( !$hospitalId) return ['code' => 710001, 'msg' => '医院ID传入失败'];

            $categoryIdArr = !empty($params['categoryIdArr']) ? $params['categoryIdArr'] : [];

            $model          = new TeachCategoryHospitalModel();
            $aldWhere       = ['hospital_id' => $hospitalId];
            $categoryIdList = $model->where($aldWhere)->field('category_id, is_delete')->select();
            $delIdArr       = [];
            $retIdArr       = [];
            foreach ($categoryIdList as $row) {
                if ( !isset($categoryIdArr[$row['category_id']])) {
                    $delIdArr[] = $row['category_id'];
                } else {
                    if ($row['is_delete'] == 1) $retIdArr[] = $row['category_id'];
                    unset($categoryIdArr[$row['category_id']]);
                }
            }

            //新增
            $data = [];
            foreach ($categoryIdArr as $id => $sort) {
                $data[] = [
                    'category_id' => $id,
                    'hospital_id' => $hospitalId,
                    'sort'        => $sort
                ];
            }
            if ($data) $model->insertAll($data);

            //删除
            if ($delIdArr) {
                $delWhere = [
                    ['hospital_id', '=', $hospitalId],
                    ['category_id', 'in', $delIdArr]
                ];
                $model->where($delWhere)->update(['is_delete' => 1]);
            }

            //更新
            if ($retIdArr) {
                $retWhere = [
                    ['hospital_id', '=', $hospitalId],
                    ['category_id', 'in', $retIdArr]
                ];
                $model->where($retWhere)->update(['is_delete' => 0]);
            }

            Db::commit();
        } catch (\Exception $e) {
            Db::rollback();
            Log::error('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", ['message:' => $e->getMessage()]);

            return ['code' => $e->getCode(), 'msg' => $e->getMessage()];
        }

        return ['code' => 200, 'msg' => ''];
    }

    /**
     * 根据分类id获取 schema
     */
    public function getSchemaByCategory(array $params, $hospitalId = 0)
    {
        try {
            $categoryId = !empty($params['categoryId']) ? $params['categoryId'] : 0;
            $consumerId = !empty($params['consumerId']) ? $params['consumerId'] : 0;
            if ( !$consumerId) return [];

            $birthId = (empty($params['deliveryId']) || !is_numeric($params['deliveryId']))
                ? findConsumerLastDeliveryId($consumerId) : $params['deliveryId'];

            $this->consumerCurrentSchemaId = (new TeachCustomModel())->findCurrentSchema($hospitalId, $consumerId, $birthId);
            $result                        = (new TeachSchemaModel())->fetchSchemaByHospitalCategory($hospitalId, $categoryId);
            $currentSchemaProgress         = 0;
            foreach ($result as &$row) {
                $row['watchProgress'] = $this->getConsumerSchemaProgress($hospitalId, $consumerId, $row['schemaId'], $row['periodType'], $row['periodVal'], $birthId);
                $currentSchema        = 0;
                if ($this->consumerCurrentSchemaId == $row['schemaId']) {
                    $currentSchema         = 1;
                    $currentSchemaProgress = $row['watchProgress'];
                }
                $row['currentSchema'] = $currentSchema;
            }

            $sort = array_column($result, 'currentSchema');
            array_multisort($sort, SORT_DESC, $result);

            return [
                'schemaList'            => $result,
                'currentSchemaProgress' => $currentSchemaProgress,
                'currentSchemaId'       => $this->consumerCurrentSchemaId
            ];
        } catch (\Exception $e) {
            Log::error('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", ['message:' => $e->getMessage()]);

            return [];
        }
    }

    /**
     * 根据 schema 获取视频
     */
    public function getVideoBySchema(array $params, $hospitalId = 0)
    {
        try {
            $schemaId   = !empty($params['schemaId']) ? $params['schemaId'] : 0;
            $consumerId = !empty($params['consumerId']) ? $params['consumerId'] : 0;
            if ( !$schemaId || !$consumerId) return [];

            $date = !empty($params['date']) ? $params['date'] : date('Y-m-d');
            if ( !$hospitalId) {
                $hospital = (new HospitalModel())->findConsumerHospitalIfo($consumerId, 'hospital.id');
                if ( !$hospital) return [];

                $hospitalId = $hospital['id'];
            }

            $birthId = ( !empty($params['deliveryId']) && is_numeric($params['deliveryId']))
                ? $params['deliveryId'] : findConsumerLastDeliveryId($consumerId);

            $model   = new TeachVideoModel();
            $tcModel = new TeachCustomModel();

            $field  = "category_id, title, desc, label, period_type periodType, period_val periodVal, frequency, group, count, gap_time gapTime";
            $schema = (new TeachSchemaModel())->findSchema($schemaId, $field);
            if ( !$schema) return [];

            //所属菜单分类
            $cateField    = "title, short_desc shortDesc, introduce";
            $categoryInfo = (new TeachCategoryModel())->where(['id' => $schema['category_id']])->field($cateField)->find();
            unset($schema['category_id']);

            $videoList       = [];
            $isCurrentSchema = 0;
            $currentSchemaId = $tcModel->findCurrentSchema($hospitalId, $consumerId, $birthId);
//            $watchArr        = [];
            $totalDuration = 0;             //视频总时长
            $watchDuration = 0;             //观看总时长
            $isTrainingDay = 0;             //是否训练日
            //用户当前课程视频
            if ($currentSchemaId == $schemaId) {
                $isCurrentSchema = 1;
                $videoList       = $tcModel->getConsumerVideoBySchema($schemaId, $hospitalId, $consumerId, $birthId, TRUE, $date);
                if ($videoList) $isTrainingDay = 1;
//                $watchWhere      = [
//                    'consumer_id' => $consumerId,
//                    'delivery_id' => $birthId,
//                    'hospital_id' => $hospitalId,
//                    'date'        => $date,
//                    'schema_id'   => $schemaId,
//                    'status'      => 0
//                ];
//                $watchList       = $tcModel->where($watchWhere)->field('video_id, watch_duration, is_finish')->select();
//                foreach ($watchList as $w) {
//                    $watchArr[$w['video_id']] = $w['is_finish'] == 1 ? -1 : $w['watch_duration'];
//                }
            }
            if ( !$videoList) $videoList = $model->fetchVideoBySchema($schemaId);     //课程默认视频
            foreach ($videoList as &$row) {
                if ($row['videoUrl'] && !$row['duration'] && empty($row['attribute'])) {
                    $attribute = getAssetInfo($row['videoUrl']);
                    if ($attribute) {
                        $row['attribute'] = $attribute;
                        $set              = ['attribute' => json_encode($attribute, JSON_UNESCAPED_UNICODE)];
                        if ( !empty($attribute['duration'])) $set['duration'] = $attribute['duration'];

                        $model->where(['id' => $row['videoId']])->update($set);
                    }
                }
                if ( !empty($row['attribute'])) $row['attribute'] = json_decode($row['attribute'], TRUE);

                //视频观看进度
//                $wd                   = isset($watchArr[$row['videoId']]) ? ($watchArr[$row['videoId']] == -1 ? $row['duration'] : $watchArr[$row['videoId']]) : 0;
                if ($isTrainingDay) {
                    $wd                   = $row['isFinish'] == 1 ? $row['duration'] : $row['watchDuration'];
                    $row['watchProgress'] = $row['duration'] ? strval(round($wd / $row['duration'], 2) * 100) : 0;
                    $watchDuration        += $wd;
                } else {
                    $row['watchProgress'] = 0;
                    $watchDuration        += 0;
                }
                $totalDuration += $row['duration'];
            }

            return [
                'categoryInfo'       => $categoryInfo,
                'schema'             => $schema,
                'videoList'          => $videoList,
                'totalWatchProgress' => $totalDuration ? strval(round($watchDuration / $totalDuration, 2) * 100) : 0,
                'isCurrentSchema'    => $isCurrentSchema,
                'currentSchemaId'    => $currentSchemaId,
                'isTrainingDay'      => $isTrainingDay
            ];
        } catch (\Exception $e) {
            Log::error('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", ['message:' => $e->getMessage()]);

            return [];
        }
    }

    public function addSchema(array $params, $hospitalId = 0)
    {
        Db::startTrans();
        try {
            if ( !$hospitalId) return ['code' => 710001, 'msg' => '医院ID传入失败'];
            if (empty($params['title'])) return ['code' => 710001, 'msg' => '课程方案名称不能为空'];
            if (empty($params['categoryId'])) return ['code' => 710001, 'msg' => '请选择课程方案分类'];
            $schemaData = $this->transSchemaParams($params);
            $schemaId   = (new TeachSchemaModel())->insertGetId($schemaData);

            $svData     = [];
            $videoIdArr = !empty($params['videoIdArr']) ? $params['videoIdArr'] : [];
            foreach ($videoIdArr as $id => $sort) {
                $svData[] = [
                    'video_id'  => $id,
                    'schema_id' => $schemaId,
                    'sort'      => $sort
                ];
            }
            if ($svData) (new TeachSchemaVideoModel())->insertGetId($svData);

            Db::commit();
        } catch (\Exception $e) {
            Db::rollback();
            Log::error('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", ['message:' => $e->getMessage()]);

            return ['code' => $e->getCode(), 'msg' => $e->getMessage()];
        }
    }

    /**
     * 更新 schema
     */
    public function updateSchema(array $params, $hospitalId = 0)
    {
        Db::startTrans();
        try {
            if ( !$hospitalId) return ['code' => 710001, 'msg' => '医院ID传入失败'];
            if (empty($params['id'])) return ['code' => 710001, 'msg' => '课程方案ID不能为空'];

            $videoIdArr = !empty($params['videoIdArr']) ? $params['videoIdArr'] : [];

            $model   = new TeachSchemaModel();
            $setData = $this->transSchemaParams($params);
            $where   = ['id' => $params['id'], 'is_delete' => 0, 'hospital_id' => $hospitalId];
            $schema  = $model->where($where)->field('id')->find();
            if ( !$schema) return ['code' => 710002, 'msg' => '未找到对应的课程信息'];

            $model->where(['id' => $params['id']])->update($setData);

            $svModel  = new TeachSchemaVideoModel();
            $svWhere  = ['schema_id' => $params['id']];
            $svList   = $svModel->where($svWhere)->field('video_id, is_delete')->select();
            $delIdArr = [];
            $retIdArr = [];
            foreach ($svList as $sv) {
                if ( !isset($videoIdArr[$row['video_id']])) {
                    $delIdArr[] = $sv['video_id'];
                } else {
                    if ($sv['is_delete'] == 1) $retIdArr[] = $sv['category_id'];
                    unset($videoIdArr[$sv['video_id']]);
                }
            }
            //新增
            $svData = [];
            foreach ($videoIdArr as $id => $sort) {
                $svData[] = [
                    'video_id'  => $id,
                    'schema_id' => $params['id'],
                    'sort'      => $sort
                ];
            }
            if ($svData) $svModel->insertAll($svData);

            //删除
            if ($delIdArr) {
                $delWhere = [
                    ['schema_id', '=', $params['id']],
                    ['video_id', 'in', $delIdArr]
                ];
                $svModel->where($delWhere)->update(['is_delete' => 1]);
            }

            //更新
            if ($retIdArr) {
                $retWhere = [
                    ['schema_id', '=', $params['id']],
                    ['video_id', 'in', $retIdArr]
                ];
                $svModel->where($retWhere)->update(['is_delete' => 0]);
            }

            Db::commit();
        } catch (\Exception $e) {
            Db::rollback();
            Log::error('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", ['message:' => $e->getMessage()]);

            return ['code' => $e->getCode(), 'msg' => $e->getMessage()];
        }

        return ['code' => 200, 'msg' => ''];
    }

    private function transSchemaParams(array $params)
    {
        $data = [];

        if ( !empty($params['categoryId'])) $data['category_id'] = $params['categoryId'];
        if ( !empty($params['title'])) $data['title'] = $params['title'];
        if ( !empty($params['desc'])) $data['desc'] = $params['desc'];
        if ( !empty($params['label'])) $data['label'] = $params['label'];
        if ( !empty($params['periodType'])) $data['period_type'] = $params['periodType'];
        if ( !empty($params['periodVal'])) $data['period_val'] = $params['periodVal'];
        if ( !empty($params['frequency'])) $data['frequency'] = $params['frequency'];
        if ( !empty($params['group'])) $data['group'] = $params['group'];
        if ( !empty($params['count'])) $data['count'] = $params['count'];
        if ( !empty($params['gap_time'])) $data['gap_time'] = $params['gap_time'];
        if ( !empty($params['sort'])) $data['sort'] = $params['sort'];
        $data['status'] = !empty($params['status']) ? $data['status'] = $params['status'] : 1;

        return $data;
    }


    /**
     * 发送方案（schema）给用户
     */
    public function sendSchemaToConsumer(array $params, $hospitalId = 0, $doctorId = 0)
    {
        Db::startTrans();
        try {
            if (empty($params['consumerId'])) return ['code' => 710001, 'msg' => '用户ID传入失败'];
            if (empty($params['schemaId'])) return ['code' => 710001, 'msg' => '方案传入失败'];

//            $birthId = findConsumerLastDeliveryId($params['consumerId']);
//            if ($birthId == 0) {
//                $delivery = (new DeliveryService())->findLastBirth($params['consumerId'], 'id');
//                if ( !$delivery) return ['code' => 710001, 'msg' => '胎次信息获取失败'];
//                $birthId = $delivery['id'];
//            }
//            if ( !empty($params['deliveryId']) && $birthId != $params['deliveryId']) {
//                return ['code' => 710001, 'msg' => '仅能发送课程给现在胎次'];
//            }
            $consumerField = "consumerInfo.real_name realName, userInfo.openid";
            $consumerInfo  = (new InterventionModel)->selectConsumerInfo($params['consumerId'], $consumerField);
            if ( !$consumerInfo) return ['code' => 710001, 'msg' => '未找到对应的用户信息'];
            list($haveDelivery, $stage, $deliveryDate) = (new DeliveryService())->fetchConsumerDeliveryStatus($params['consumerId']);

            $birthId = (empty($params['deliveryId']) || !is_numeric($params['deliveryId']))
                ? findConsumerLastDeliveryId($params['consumerId']) : $params['deliveryId'];
            $replace = !empty($params['replace']) ? $params['replace'] : 0;       //是否覆盖相同方案 - 1:是

            if ( !$hospitalId) {
                $hospital = (new HospitalModel())->findConsumerHospitalIfo($params['consumerId'], 'hospital.id');
                if ( !$hospital) return ['code' => 710001, 'msg' => '医院信息获取失败'];
                $hospitalId = $hospital['id'];
            }

            $schemaField = 'title, period_type, period_val, frequency, group, count, gap_time gapTime';
            $schema      = (new TeachSchemaModel())->findSchema($params['schemaId'], $schemaField);
            if ( !$schema) return ['code' => 710002, 'msg' => '未找到对应的训练方案信息'];

            $dateList = $this->execSchema($schema['period_type'], $schema['period_val'], $schema['frequency']);
            if ( !$dateList) return ['code' => 710002, 'msg' => '训练方案解析失败'];

            $customModel = new TeachCustomModel();
            if ($replace == 0) {
                $customWhere = [
                    ['consumer_id', '=', $params['consumerId']],
                    ['delivery_id', '=', $birthId],
                    ['hospital_id', '=', $hospitalId],
                    ['date', '>=', $dateList[0]],
                    ['date', '<=', end($dateList)],
//                    ['schema_id', '=', $params['schemaId']],
                    ['status', '=', 0]
                ];
                $custom      = $customModel->item($customWhere, 'id');
                if ($custom) return ['code' => 710100, 'msg' => '该用户已有当前课程，请选择是否替换'];
            }

            //作废已有课程（用户只能有一个在用课程）
            $dWhere = [
                'consumer_id' => $params['consumerId'],
                'delivery_id' => $birthId,
                'hospital_id' => $hospitalId,
                'status'      => 0
            ];
            $customModel->where($dWhere)->update(['status' => 1]);

            //获取当前 schema 下的视频
            $videoList = (new TeachVideoModel())->fetchVideoBySchema($params['schemaId'], 'video.id');
            if ( !$videoList) return ['code' => 710003, 'msg' => '当前课程为空，请检查'];

            //设置用户训练计划
            $batch      = 'SC' . time();
            $customData = [];
            foreach ($dateList as $date) {
                foreach ($videoList as $video) {
                    $customData[] = [
                        'consumer_id' => $params['consumerId'],
                        'delivery_id' => $birthId,
                        'hospital_id' => $hospitalId,
                        'doctor_id'   => $doctorId,
                        'date'        => $date,
                        'schema_id'   => $params['schemaId'],
                        'video_id'    => $video['id'],
                        'status'      => 0,
                        'batch'       => $batch
                    ];
                }
            }
            if ( !$customData || !$customModel->insertAll($customData)) {
                return ['code' => 710004, 'msg' => '课程方案发送失败'];
            }

            //todo 发送模板消息
            if ($doctorId && !empty($params['hospitalName']) && !empty($params['outpatientName'])) {
                $periodType = $this->switchSchemaPeriodType($schema['period_type']);
                $frequency  = $this->switchSchemaFrequency($schema['frequency']);
                $remark     = "课程方案周期：" . $schema['period_val'] . $periodType . "\n方案训练频次：" . $frequency .
                    "\n每天锻炼次数：" . $schema['count'] . "次\n每次锻炼组数：" . $schema['group'] . "组\n每组间隔时间：" .
                    $schema['gapTime'] . "秒";
                $array      = [
                    'first'    => $consumerInfo['realName'] . '【' . $stage . '】',
                    'keyword1' => $schema['title'],
                    'keyword2' => $params['hospitalName'] . $params['outpatientName'] . '医生',
                    'remark'   => $remark
                ];
                BaseUtil::sendInterventionInfo($array, $consumerInfo['openid'], 1, Constant::PREGNANT_TEACH_SCHEMA_TEMPLATE, $params['consumerId']);
            }

            Db::commit();
        } catch (\Exception $e) {
            Db::rollback();
            Log::error('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", ['message:' => $e->getMessage()]);

            return ['code' => $e->getCode(), 'msg' => $e->getMessage()];
        }

        return ['code' => 200, 'msg' => ''];
    }

    private function switchSchemaPeriodType($periodType = 0)
    {
        $text = '';
        switch ($periodType) {
            case 0:
                $text = '天';
                break;
            case 1:
                $text = '周';
                break;
        }

        return $text;
    }

    private function switchSchemaFrequency($frequency = 0)
    {
        $text = '';
        switch ($frequency) {
            case 0:
                $text = '每天';
                break;
            case 1:
                $text = '隔天';
                break;
        }

        return $text;
    }


    /**
     * 打印课程
     */
    public function printSchema(array $params, $hospitalId = 0, $doctorId)
    {
        try {
            if ( !$hospitalId || !$doctorId) return ['code' => 710001, 'msg' => '参数传入失败'];
            if (empty($params['schemaId']) || empty($params['consumerId'])) return ['code' => 710002, 'msg' => '参数传入失败'];

            $consumer = (new Weixin())->queryCommon('t_wx_consumer_info', ['id' => $params['consumerId']], '*');
            if ( !$consumer) return ['code' => 710002, 'msg' => '没有找到对应的用户信息'];

            $deliveryId = !empty($params['deliveryId']) ? $params['deliveryId'] : '';
            if ( !is_numeric($deliveryId)) $deliveryId = findConsumerLastDeliveryId($params['consumerId']);

            //用户当前课程视频
            $videoList = (new TeachCustomModel())->getConsumerVideoBySchema($params['schemaId'], $hospitalId, $params['consumerId'], $deliveryId, TRUE);
            //课程默认视频
            if ( !$videoList) $videoList = (new TeachVideoModel())->fetchVideoBySchema($params['schemaId']);

            if ( !$videoList) return ['code' => 710002, 'msg' => '未找到课程对应的视频信息'];

            $content = ['videoList' => $videoList, 'consumerInfo' => $consumer];
            if ( !empty($params['doctorAdvice'])) $content['doctorAdvice'] = $params['doctorAdvice'];
            $printData = [
                'consumer_id' => $params['consumerId'],
                'delivery_id' => $deliveryId,
                'hospital_id' => $hospitalId,
                'doctor_id'   => $doctorId,
                'schema_id'   => $params['schemaId'],
                'content'     => json_encode($content, JSON_UNESCAPED_UNICODE)
            ];
            (new TeachPrintModel())->insertGetId($printData);

            return ['code' => 200, 'msg' => ''];
        } catch (\Exception $e) {
            Log::error('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", ['message:' => $e->getMessage()]);

            return ['code' => $e->getCode(), 'msg' => $e->getMessage()];
        }
    }


    /**
     * 解析 schema 训练计划
     *
     * @param int $periodType 周期类型 - 0：天；1：周
     * @param int $periodVal 周期值
     * @param int $frequency 频次 - 0：每天；1：隔天
     */
    private function execSchema($periodType = 0, $periodVal = 0, $frequency = 0)
    {
        if ( !$periodVal) return [];

        $totalVal = $this->getSchemaPeriodDays($periodType, $periodVal);     //周期天数
        if ( !$totalVal) return [];

        $diffDays = 0;
        switch ($frequency) {
            case 0:
                $diffDays = 1;
                break;
            case 1:
                $diffDays = 2;
                break;
        }
        if ( !$diffDays) return [];

        $gapDays = $diffDays;
        $date    = date('Y-m-d');
        $result  = [$date];
        for ($i = 1; $i < $totalVal; $i++) {
            $result[] = date("Y-m-d", strtotime($gapDays . " day"));
            $gapDays  += $diffDays;
        }

        return $result;
    }

    /**
     * 获取 schema 周期天数（循环次数）
     */
    private function getSchemaPeriodDays($periodType = 0, $periodVal = 0)
    {
        $totalVal = 0;
        switch ($periodType) {
            case 0:
                $totalVal = $periodVal;
                break;
            case 1:
                $totalVal = $periodVal * 7;
                break;
        }

        return $totalVal;
    }


    private function transCategoryTree($list = [], $pid = 0, $level = 0)
    {
        $result = [];

        if ($list) {
            foreach ($list as $key => $row) {
                if ($row['parentId'] == $pid) {
                    $children        = $this->transCategoryTree($list, $row['id'], $level);
                    $row['children'] = $children ? $children : NULL;
                    $result[]        = $row;
                    unset($list[$key]);
                }
            }
        }

        return $result;
    }

    private function setChildrenCode($categoryList, $hospitalId, $redis = NULL)
    {
        if ( !$categoryList || !$hospitalId) return FALSE;
        if ( !$redis) $redis = RedisManager::getRedisConn();

        foreach ($categoryList as $row) {
            $res      = $this->getChildrenId($categoryList, $row['id']);
            $redisKey = sprintf(Constant::PREGNANT_TEACH_CATEGORY_HOSPITAL_CHILDREN, $hospitalId, $row['id']);
            $redis->set($redisKey, implode(',', $res));
        }
    }

    private function getChildrenId($data, $pid = 0, &$result = [])
    {
        if ( !$data) return [];

        foreach ($data as $key => $val) {
            if ($val['parentId'] == $pid) {
                $result[] = $val['id'];
                unset($data[$key]);
                $this->getChildrenId($data, $val['id'], $result);
            }
        }

        return $result;
    }

    private function getParentId($data, $id = 0, &$result = [])
    {
        if ( !$data) return [];

        foreach ($data as $v) {
            if ($v['id'] == $id) {
                $result[] = $v['id'];
                $result   = $this->getParentId($data, $v['parentId'], $result);
            }
        }

        return $result;
    }

    private function getConsumerSchemaProgress($hospitalId = 0, $consumerId = 0, $schemaId = 0, $periodType = 0, $periodVal = 0, $birthId = NULL)
    {
        if ( !$hospitalId || !$consumerId || !$schemaId) return 0;

        if ( !is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);

        $totalDuration = 0;             //视频总时长
        $watchDuration = 0;             //观看总时长

        if ($this->consumerCurrentSchemaId == $schemaId) {          //用户当前课程
            $watchList = (new TeachCustomModel())->getConsumerVideoBySchema($schemaId, $hospitalId, $consumerId, $birthId);
            foreach ($watchList as $row) {
                if ( !$this->schemaCover) $this->schemaCover = $row['cover'];
                $totalDuration += $row['duration'];
                $wd            = $row['isFinish'] == 1 ? $row['duration'] : $row['watchDuration'];
                $watchDuration += $wd;
            }
        } else {                        //默认课程
            if ( !$periodType && !$periodVal) {
                $schema = (new TeachSchemaModel())->findSchema($schemaId, 'period_type, period_val');
                if ( !$schema) return 0;

                $periodType = $schema['period_type'];
                $periodVal  = $schema['period_val'];
            }
            $periodTotal = $this->getSchemaPeriodDays($periodType, $periodVal);          //周期天数（循环次数）

            $videoList = (new TeachVideoModel())->fetchVideoBySchema($schemaId, 'video.id, video.duration, video.cover');
            if ($videoList) {
                $watchWhere = [
                    ['consumer_id', '=', $consumerId],
                    ['delivery_id', '=', $birthId],
                    ['hospital_id', '=', $hospitalId],
                    ['schema_id', '=', $schemaId],
                    ['status', '=', 0]
                ];
                $watchList  = (new TeachCustomModel())->lists($watchWhere, 'video_id, watch_duration');
                foreach ($watchList as $row) {
                    $wd                         = isset($watchArr[$row['video_id']]) ? $watchArr[$row['video_id']] : 0;
                    $watchArr[$row['video_id']] = $row['watch_duration'] + $wd;
                }

                foreach ($videoList as $video) {
                    if ( !$this->schemaCover) $this->schemaCover = $video['cover'];
                    $totalDuration += $video['duration'];
                    $wDuration     = isset($watchArr[$video['id']]) ? $watchArr[$video['id']] : 0;
                    $watchDuration += $wDuration;
                }
                if ($periodTotal) $totalDuration = $totalDuration * $periodTotal;
            }
        }

        return $totalDuration ? strval(round($watchDuration / $totalDuration, 2) * 100) : 0;
    }


    /**
     * 用户端 - 获取用户指定日期的科教数据
     */
    public function getConsumerVideoByDate(array $params)
    {
        try {
            $date       = !empty($params['date']) ? $params['date'] : date('Y-m-d');
            $consumerId = !empty($params['consumerId']) ? $params['consumerId'] : 0;
            $deliveryId = !empty($params['deliveryId']) ? $params['deliveryId'] : '';
            if ( !$consumerId) return [];

            if ( !is_numeric($deliveryId)) $deliveryId = findConsumerLastDeliveryId($consumerId);

            $hospital = (new HospitalModel())->findConsumerHospitalIfo($consumerId, 'hospital.id');
            if ( !$hospital) return [];

            $model          = new TeachCustomModel();
            $totalDuration  = 0;             //视频总时长
            $watchDuration  = 0;             //观看总时长
            $videoList      = [];
            $schema         = [];
            $currenSchemaId = $model->findCurrentSchema($hospital['id'], $consumerId, $deliveryId, $date);        //当前课程id
            if ($currenSchemaId) {
                $schemaWhere = [
                    'id'     => $currenSchemaId,
                    'status' => 1
                ];
                $schemaField = "title, desc, label, period_type periodType, period_val periodVal, frequency, group, count, gap_time gapTime";
                $schema      = (new TeachSchemaModel())->where($schemaWhere)->field($schemaField)->find();
                $videoList   = (new TeachCustomModel())->getConsumerVideoByDate($hospital['id'], $consumerId, $deliveryId, $date);
                foreach ($videoList as &$row) {
                    if ($row['isFinish'] == 1) {
                        $row['watchProgress'] = 100;
                        $watchDuration        += $row['duration'];
                    } else {
                        $row['watchProgress'] = $row['duration'] ? strval(round($row['watchDuration'] / $row['duration'], 2) * 100) : 0;
                        $watchDuration        += $row['watchDuration'];
                    }
                    $totalDuration += $row['duration'];
                }
            }
            $watchProgress = $totalDuration ? strval(round($watchDuration / $totalDuration, 2) * 100) : 0;

            return [
                'schema'             => $schema,
                'videoList'          => $videoList,
                'totalWatchProgress' => $watchProgress,
                'currenSchemaId'     => $currenSchemaId
            ];
        } catch (\Exception $e) {
            Log::error('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", ['message:' => $e->getMessage()]);

            return [];
        }
    }

    /**
     * 获取指定医院前两级菜单
     */
    public function getBaseCategory(array $params)
    {
        try {
            $consumerId = !empty($params['consumerId']) ? $params['consumerId'] : 0;
            if ( !$consumerId) return [];

            $hospital = (new HospitalModel())->findConsumerHospitalIfo($consumerId, 'hospital.id');
            if ( !$hospital) return [];

            $model = new TeachCategoryHospitalModel();

            $baseCateList = $model->getHospitalBaseCate($hospital['id']);
            if ( !$baseCateList) {          //获取默认分类
                $cateModel     = new TeachCategoryModel();
                $field         = "id categoryId, title, short_desc shortDesc, introduce";
                $baseCateList  = $cateModel->fetchCategoryList(['parent_id' => 0], $field);
                $categoryIdArr = array_column($baseCateList, 'categoryId');
                $childWhere    = [
                    ['is_delete', '=', 0],
                    ['parent_id', 'in', $categoryIdArr]
                ];
                $childField    = "id categoryId, title, short_desc shortDesc, introduce, parent_id parentId";
                $childCateList = $cateModel->where($childWhere)->field($childField)->select();
            } else {      //获取医院子分类
                $categoryIdArr = array_column($baseCateList, 'categoryId');
                $childCateList = $model->getHospitalChildCate($hospital['id'], $categoryIdArr);
            }
            $childCateArr = [];
            foreach ($childCateList as $row) {
                $childCateArr[$row['parentId']][] = $row;
            }

            foreach ($baseCateList as $key => &$row) {
                $children = isset($childCateArr[$row['categoryId']]) ? $childCateArr[$row['categoryId']] : [];

                $schemaCount = 0;
                if ($children) {
                    foreach ($children as $ch) {
                        $schemaRes = (new TeachSchemaModel())->fetchSchemaByHospitalCategory($hospital['id'], $ch['categoryId'], 'id');
                        if (count($schemaRes)) {
                            $row['children'][] = $ch;
                            $schemaCount       += count($schemaRes);
                        }
                    }
                    if ($schemaCount == 0) {
                        unset($baseCateList[$key]);
                    } else {
                        $row['schemaCount'] = $schemaCount;
                    }
                } else {
                    unset($baseCateList[$key]);
                }
            }

            return $baseCateList;
        } catch (\Exception $e) {
            Log::error('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", ['message:' => $e->getMessage()]);

            return [];
        }
    }

    /**
     * 获取分类下的课程信息
     */
    public function getSchemaByChildCate(array $params)
    {
        try {
            $consumerId = !empty($params['consumerId']) ? $params['consumerId'] : 0;
            $categoryId = !empty($params['categoryId']) ? $params['categoryId'] : 0;
            if ( !$consumerId || !$categoryId) return [];

            $birthId = (empty($params['deliveryId']) || !is_numeric($params['deliveryId']))
                ? findConsumerLastDeliveryId($consumerId) : $params['deliveryId'];

            $hospital = (new HospitalModel())->findConsumerHospitalIfo($consumerId, 'hospital.id');
            if ( !$hospital) return [];

            $result     = [];
            $hospitalId = $hospital['id'];
            $thModel    = new TeachCategoryHospitalModel();

            //获取分类信息
            $categoryInfo = (new TeachCategoryModel())->findCateInfo($categoryId);
            if ( !$categoryInfo) return [];
            $result['categoryInfo'] = $categoryInfo;

            $checkWhere = [
                'is_delete'   => 0,
                'hospital_id' => $hospitalId
            ];
            //判断医院是否有自定义分类
            $cateField = "c.id categoryId, c.title, c.short_desc shortDesc, c.introduce";
            if ($thModel->where($checkWhere)->field('id')->find()) {
                $cateList = $thModel->getHospitalChildCate($hospitalId, $categoryId, $cateField);
            } else {                    //获取默认分类
                $cateList = (new TeachCategoryModel())->getDefaultChildCate($categoryId, $cateField);
            }

            $tcModel          = new TeachCustomModel();
            $wsWhere          = [
                'hospital_id' => $hospitalId,
                'consumer_id' => $consumerId,
                'delivery_id' => $birthId,
            ];
            $watchSchemaList  = $tcModel->where($wsWhere)->field('schema_id')->group('schema_id')->select()->toArray();
            $watchSchemaIdArr = $watchSchemaList ? array_column($watchSchemaList, 'schema_id') : [];
            if ($cateList) {         //分类下的课程
                $this->consumerCurrentSchemaId = $tcModel->findCurrentSchema($hospital['id'], $consumerId, $birthId);

                foreach ($cateList as $key => &$row) {
                    $schemaList = (new TeachSchemaModel())->fetchSchemaByHospitalCategory($hospitalId, $row['categoryId']);
                    if ( !$schemaList) {
                        unset($cateList[$key]);
                        continue;
                    }
                    foreach ($schemaList as &$schema) {
                        $schema['watchProgress'] = $this->getConsumerSchemaProgress($hospital['id'], $consumerId, $schema['schemaId'], $schema['periodType'], $schema['periodVal'], $birthId);
                        $schema['currentSchema'] = $this->consumerCurrentSchemaId == $schema['schemaId'] ? 1 : 0;
                        $schema['watched']       = in_array($schema['schemaId'], $watchSchemaIdArr) ? 1 : 0;
                        if (empty($schema['cover']) && $this->schemaCover) $schema['cover'] = $this->schemaCover;
                    }
                    $row['schemaList'] = $schemaList;
                }

                $result['categoryList'] = array_values($cateList);
            } else {          //当前分类下的课程
                $schemaList = (new TeachSchemaModel())->fetchSchemaByHospitalCategory($hospitalId, $categoryId);
                foreach ($schemaList as &$schema) {
                    $schema['watchProgress'] = $this->getConsumerSchemaProgress($hospital['id'], $consumerId, $schema['schemaId'], $schema['periodType'], $schema['periodVal'], $birthId);
                    $schema['currentSchema'] = $this->consumerCurrentSchemaId == $schema['schemaId'] ? 1 : 0;
                    $schema['watched']       = in_array($schema['schemaId'], $watchSchemaIdArr) ? 1 : 0;
                    if (empty($schema['cover']) && $this->schemaCover) $schema['cover'] = $this->schemaCover;
                }

                $result['schemaList'] = $schemaList;
            }

            return $result;
        } catch (\Exception $e) {
            Log::error('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", ['message:' => $e->getMessage()]);

            return [];
        }
    }

    /**
     * 记录用户观看科教视频进度
     */
    public function recordWatchProgress(array $params)
    {
        try {
            $consumerId    = !empty($params['consumerId']) ? $params['consumerId'] : 0;
            $schemaId      = !empty($params['schemaId']) ? $params['schemaId'] : 0;
            $videoId       = !empty($params['videoId']) ? $params['videoId'] : 0;
            $watchDuration = !empty($params['watchDuration']) ? round($params['watchDuration']) : 0;
            $date          = !empty($params['date']) ? $params['date'] : date('Y-m-d');
            if ( !$consumerId || !$schemaId || !$videoId) return ['code' => 710001, 'msg' => '参数缺失'];

            $birthId = (empty($params['deliveryId']) || !is_numeric($params['deliveryId']))
                ? findConsumerLastDeliveryId($consumerId) : $params['deliveryId'];

            $hospital = (new HospitalModel())->findConsumerHospitalIfo($consumerId, 'hospital.id');
            if ( !$hospital) return ['code' => 710001, 'msg' => '医院获取失败'];

            $video = (new TeachVideoModel())->where(['id' => $videoId])->field('duration')->find();
            if ( !$video) return ['code' => 710001, 'msg' => '未找到对应的视频信息'];

            $model = new TeachCustomModel();

            $where  = [
                'consumer_id' => $consumerId,
                'delivery_id' => $birthId,
                'hospital_id' => $hospital['id'],
                'date'        => $date,
                'schema_id'   => $schemaId,
                'video_id'    => $videoId,
                'status'      => 0
            ];
            $custom = $model->item($where, 'watch_duration, is_finish');
            if ($custom && $custom['is_finish'] == 0) {
                $set = [];
                if ($custom['watch_duration'] < $watchDuration) $set['watch_duration'] = $watchDuration;
                if ($watchDuration >= $video['duration']) {
                    $set = [
                        'watch_duration' => $video['duration'],
                        'is_finish'      => 1
                    ];
                }
                if ($set) $model->where($where)->update($set);
            }

            return ['code' => 200, 'msg' => ''];
        } catch (\Exception $e) {
            Log::error('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", ['message:' => $e->getMessage()]);

            return ['code' => $e->getCode(), 'msg' => $e->getMessage()];
        }
    }

    /**
     * 获取用户当前课程每日完成度
     */
    public function getVideoDayStatus(array $params)
    {
        try {
            $consumerId = !empty($params['consumerId']) ? $params['consumerId'] : 0;
            if ( !$consumerId) return [];

            $birthId = (empty($params['deliveryId']) || !is_numeric($params['deliveryId']))
                ? findConsumerLastDeliveryId($consumerId) : $params['deliveryId'];

            $hospital = (new HospitalModel())->findConsumerHospitalIfo($consumerId, 'hospital.id');
            if ( !$hospital) return [];

            $model  = new TeachCustomModel();
            $result = [];

            $where     = [
                'consumer_id' => $consumerId,
                'delivery_id' => $birthId,
                'hospital_id' => $hospital['id'],
                'status'      => 0
            ];
            $lists     = $model->lists($where, 'date, watch_duration, is_finish');
            $startDate = $endDate = '';
            foreach ($lists as $key => $row) {
                if ($key == 0) $startDate = $row['date'];
                $endDate = $row['date'];
                if ( !isset($result[$row['date']])) {
                    if ($row['watch_duration'] == 0) $result[$row['date']] = 0;
                    if ($row['watch_duration'] > 0) $result[$row['date']] = 1;
                    if ($row['is_finish'] == 1) $result[$row['date']] = 2;
                } else {
                    $flag = $result[$row['date']];
                    if ($row['watch_duration'] > 0 && $flag == 0) $result[$row['date']] = 1;
                    if ($row['is_finish'] != 1 && $flag == 2) $result[$row['date']] = 1;
                }
            }

            return ['dateArr' => $result, 'startDate' => $startDate, 'endDate' => $endDate];
        } catch (\Exception $e) {
            Log::error('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", ['message:' => $e->getMessage()]);

            return [];
        }
    }

    /**
     * 获取已完成的课程信息
     */
    public function getWatchedSchema(array $params)
    {
        try {
            $consumerId = !empty($params['consumerId']) ? $params['consumerId'] : 0;
            if ( !$consumerId) return [];

            $birthId = (empty($params['deliveryId']) || !is_numeric($params['deliveryId']))
                ? findConsumerLastDeliveryId($consumerId) : $params['deliveryId'];

            $hospital = (new HospitalModel())->findConsumerHospitalIfo($consumerId, 'hospital.id');
            if ( !$hospital) return [];

            $watchedList = (new TeachCustomModel())->getWatchedSchema($hospital['id'], $consumerId, $birthId);

            $result = [];
            foreach ($watchedList as $row) {
                if (empty($result[$row['batch']])) {
                    $result[$row['batch']]              = $row;
                    $result[$row['batch']]['startDate'] = $row['date'];
                    $result[$row['batch']]['endDate']   = $row['date'];
                    if ($row['isFinish'] == 1) $result[$row['batch']]['watchDuration'] = $row['duration'];
                } else {
                    $result[$row['batch']]['duration'] += $row['duration'];
                    if ($row['isFinish'] == 1) {
                        $result[$row['batch']]['watchDuration'] += $row['duration'];
                    } else {
                        $result[$row['batch']]['watchDuration'] += $row['watchDuration'];
                    }
                    if ($row['date'] < $result[$row['batch']]['startDate']) $result[$row['batch']]['startDate'] = $row['date'];
                    if ($row['date'] > $result[$row['batch']]['endDate']) $result[$row['batch']]['endDate'] = $row['date'];
                }
            }
            foreach ($result as &$s) {
                $s['watchProgress'] = $s['duration'] ? strval(round($s['watchDuration'] / $s['duration'], 2) * 100) : 0;
                $s['startDate']     = date('Y.m.d', strtotime($s['startDate']));
                $s['endDate']       = date('Y.m.d', strtotime($s['endDate']));
                unset($s['watchDuration']);
                unset($s['duration']);
                unset($s['date']);
                unset($s['videoId']);
                unset($s['isFinish']);
            }

            return array_values($result);
        } catch (\Exception $e) {
            Log::error('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", ['message:' => $e->getMessage()]);

            return [];
        }
    }

    /**
     * 获取已完成课程的视频信息
     */
    public function getWatchedSchemaVideo(array $params)
    {
        try {
            $consumerId = !empty($params['consumerId']) ? $params['consumerId'] : 0;
            $schemaId   = !empty($params['schemaId']) ? $params['schemaId'] : 0;
            $batch      = !empty($params['batch']) ? $params['batch'] : 0;
            $date       = !empty($params['date']) ? $params['date'] : date('Y-m-d');
            if ( !$consumerId || !$schemaId) return [];

            $birthId = (empty($params['deliveryId']) || !is_numeric($params['deliveryId']))
                ? findConsumerLastDeliveryId($consumerId) : $params['deliveryId'];

            $schemaWhere = [
                'id'     => $schemaId,
                'status' => 1
            ];
            $schemaField = "title, desc, label, period_type periodType, period_val periodVal, frequency, group, count, gap_time gapTime, category_id";
            $schema      = (new TeachSchemaModel())->where($schemaWhere)->field($schemaField)->find();
            if ( !$schema) return [];

            $tcModel  = new TeachCustomModel();
            $hospital = (new HospitalModel())->findConsumerHospitalIfo($consumerId, 'hospital.id');
            if ( !$hospital) return [];

            $currentSchemaId = $tcModel->findCurrentSchema($hospital['id'], $consumerId, $birthId);

            //所属菜单分类
            $cateField    = "title, short_desc shortDesc, introduce";
            $categoryInfo = (new TeachCategoryModel())->where(['id' => $schema['category_id']])->field($cateField)->find();
            unset($schema['category_id']);

            $videoList     = $tcModel->getVideoBySchemaBatch($schemaId, $consumerId, $batch, $birthId);
            $isTrainingDay = 0;
            foreach ($videoList as &$v) {
                if (in_array($date, explode(',', $v['customDate']))) $isTrainingDay = 1;
                $v['watchProgress'] = $v['duration'] ? strval(round($v['watchDuration'] / $v['duration'], 2) * 100) : 0;
            }

            return [
                'categoryInfo'    => $categoryInfo,
                'schema'          => $schema,
                'videoList'       => $videoList,
                'isCurrentSchema' => $currentSchemaId == $schemaId ? 1 : 0,
                'currentSchemaId' => $currentSchemaId,
                'isTrainingDay'   => $isTrainingDay,
            ];
        } catch (\Exception $e) {
            Log::error('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", ['message:' => $e->getMessage()]);

            return [];
        }
    }


    /**
     * 设置医院科教菜单
     */
    public function setHospitalCategory(array $params)
    {
        Db::startTrans();
        try {
            $hospitalId = !empty($params['hospitalId']) ? $params['hospitalId'] : 0;
            if ( !$hospitalId) return ['code' => 710001, 'msg' => '医院ID传入失败'];

            $categoryIdArr    = !empty($params['categoryIdArr']) ? $params['categoryIdArr'] : [];
            $remCategoryIdArr = !empty($params['remCategoryIdArr']) ? $params['remCategoryIdArr'] : [];

            $model = new TeachCategoryHospitalModel();

            //移除
            $remWhere = [
                ['hospital_id', '=', $hospitalId],
                ['category_id', 'in', $remCategoryIdArr]
            ];
            $model->where($remWhere)->update(['is_delete' => 1]);

            //现有菜单
            $allWhere          = ['hospital_id' => $hospitalId, 'is_delete' => 0];
            $allCategoryIdList = $model->where($allWhere)->field('category_id')->select()->toArray();
            $allCategoryIdArr  = array_column($allCategoryIdList, 'category_id');

            $data         = [];
            $categoryList = (new TeachCategoryModel())->fetchCategoryList([], 'id, parent_id parentId');
            foreach ($categoryIdArr as $row) {
                $cidArr = $this->getParentId($categoryList, $row);
                foreach ($cidArr as $cid) {
                    if ( !in_array($cid, $allCategoryIdArr)) {
                        $data[] = [
                            'category_id' => $cid,
                            'hospital_id' => $hospitalId
                        ];
                    }
                }
            }
            if ($data) $model->insertAll($data);

            Db::commit();
        } catch (\Exception $e) {
            Db::rollback();
            Log::error('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", ['message:' => $e->getMessage()]);

            return ['code' => $e->getCode(), 'msg' => $e->getMessage()];
        }

        return ['code' => 200, 'msg' => ''];
    }

    /**
     * 设置医院课程
     */
    public function setHospitalSchema(array $params)
    {
        Db::startTrans();
        try {
            $hospitalId = !empty($params['hospitalId']) ? $params['hospitalId'] : 0;
            $categoryId = !empty($params['categoryId']) ? $params['categoryId'] : 0;
            $title      = !empty($params['title']) ? $params['title'] : '';
            if ( !$hospitalId || !$categoryId || !$title) return ['code' => 710001, 'msg' => '参数传入失败'];

            $videoIdArr  = !empty($params['videoIdArr']) ? $params['videoIdArr'] : [];
            $remSchemaId = !empty($params['remSchemaId']) ? $params['remSchemaId'] : 0;

            $schemaModel = new TeachSchemaModel();
            if ($remSchemaId) {
                $schemaModel->where(['id' => $remSchemaId, 'hospital_id' => $hospitalId])->update(['status' => 0]);
            }

            if ($videoIdArr) {
                $data = [
                    'hospital_id' => $hospitalId,
                    'category_id' => $categoryId,
                    'title'       => $title
                ];
                if ( !empty($params['cover'])) $data['cover'] = $params['cover'];
                if ( !empty($params['desc'])) $data['desc'] = $params['desc'];
                if ( !empty($params['label'])) $data['label'] = $params['label'];
                if ( !empty($params['periodType'])) $data['period_type'] = $params['periodType'];
                if ( !empty($params['periodVal'])) $data['period_val'] = $params['periodVal'];
                if ( !empty($params['frequency'])) $data['frequency'] = $params['frequency'];
                if ( !empty($params['group'])) $data['group'] = $params['group'];
                if ( !empty($params['count'])) $data['count'] = $params['count'];
                if ( !empty($params['gapTime'])) $data['gap_time'] = $params['gapTime'];
                if ( !empty($params['sort'])) $data['sort'] = $params['sort'];

                $schemaId = $schemaModel->insertGetId($data);
                if ( !$schemaId) return ['code' => 710002, 'msg' => '课程添加失败'];

                $videoData = [];
                foreach ($videoIdArr as $vid) {
                    $videoData[] = [
                        'video_id'  => $vid,
                        'schema_id' => $schemaId,
                    ];
                }
                if ($videoData) (new TeachSchemaVideoModel())->insertGetId($videoData);
            }

            Db::commit();
        } catch (\Exception $e) {
            Db::rollback();
            Log::error('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", ['message:' => $e->getMessage()]);

            return ['code' => $e->getCode(), 'msg' => $e->getMessage()];
        }

        return ['code' => 200, 'msg' => ''];
    }

}