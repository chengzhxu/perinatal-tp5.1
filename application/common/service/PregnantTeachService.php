<?php

namespace app\common\service;

use app\common\logic\redis\RedisManager;
use app\common\model\TeachCategoryHospitalModel;
use app\common\model\TeachCategoryModel;
use app\common\model\TeachCustomModel;
use app\common\model\TeachSchemaModel;
use app\common\model\TeachSchemaVideoModel;
use app\common\model\TeachVideoModel;
use app\common\model\Weixin;
use app\utils\Constant;
use think\Db;
use think\facade\Log;

class PregnantTeachService
{

    /**
     * 获取菜单 Tree
     */
    public function getCategoryTree($hospitalId = 0)
    {
        if ( !$hospitalId) return [];

        $model = new TeachCategoryModel();

        //获取医院自定义菜单
        $categoryList = $model->fetchCategoryByHospital($hospitalId);
        if ( !$categoryList) {          //没有设置自定义菜单 - 获取默认菜单
            $field        = 'id, title, parent_id parentId';
            $categoryList = $model->fetchCategoryList([], $field);
        }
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

    /**
     * 更新医院科教菜单
     */
    public function updateCategory(array $params, $hospitalId = 0)
    {
        Db::startTrans();
        try {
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

            $currentSchemaId = (new TeachCustomModel())->findCurrentSchema($hospitalId, $consumerId, $birthId);
            $result          = (new TeachSchemaModel())->fetchSchemaByHospitalCategory($hospitalId, $categoryId);
            foreach ($result as &$row) {
                $row['watchProgress'] = $this->getConsumerSchemaProgress($hospitalId, $consumerId, $row['schemaId'], $row['periodType'], $row['periodVal'], $birthId);
                $row['currentSchema'] = $currentSchemaId == $row['schemaId'] ? 1 : 0;
            }

            return $result;
        } catch (\Exception $e) {
            Log::error('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", ['message:' => $e->getMessage()]);

            return [];
        }
    }

    /**
     * 根据 schema 获取视频
     */
    public function getVideoBySchema($schemaId = 0)
    {
        try {
            if ( !$schemaId) return [];

            $model = new TeachVideoModel();

            $result = $model->fetchVideoBySchema($schemaId);
            foreach ($result as &$row) {
                if ($row['videoUrl'] && !$row['duration'] && empty($row['attribute'])) {
                    $attribute = getAssetInfo($row['videoUrl']);
                    if ($attribute) {
                        $set = ['attribute' => json_encode($attribute, JSON_UNESCAPED_UNICODE)];
                        if ( !empty($attribute['duration'])) $set['duration'] = $attribute['duration'];

                        $model->where(['id' => $row['videoId']])->update($set);
                    }
                }
                if ( !empty($row['attribute'])) $row['attribute'] = json_decode($row['attribute'], TRUE);
            }

            return $result;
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
            if ( !$hospitalId || !$doctorId) return ['code' => 710001, 'msg' => '医生信息获取失败'];
            if (empty($params['consumerId'])) return ['code' => 710001, 'msg' => '用户ID传入失败'];
            if (empty($params['schemaId'])) return ['code' => 710001, 'msg' => '方案传入失败'];
            $birthId = (empty($params['deliveryId']) || !is_numeric($params['deliveryId']))
                ? findConsumerLastDeliveryId($params['consumerId']) : $params['deliveryId'];
            $cover   = !empty($params['cover']) ? $params['cover'] : 0;       //是否覆盖相同方案 - 1:是

            $schemaField = 'period_type, period_val, frequency';
            $schema      = (new TeachSchemaModel())->findSchema($params['schemaId'], $schemaField);
            if ( !$schema) return ['code' => 710002, 'msg' => '未找到对应的训练方案信息'];

            $dateList = $this->execSchema($schema['period_type'], $schema['period_val'], $schema['frequency']);
            if ( !$dateList) return ['code' => 710002, 'msg' => '训练方案解析失败'];

            $customModel = new TeachCustomModel();
            if ($cover == 0) {
                $customWhere = [
                    ['consumer_id', '=', $params['consumerId']],
                    ['delivery_id', '=', $birthId],
                    ['hospital_id', '=', $hospitalId],
                    ['date', '>=', $dateList[0]],
                    ['date', '<=', end($dateList)],
                    ['schema_id', '=', $params['schemaId']],
                    ['status', '=', 0]
                ];
                $custom      = $customModel->item($customWhere, 'id');
                if ($custom) return ['code' => 710011, 'msg' => '该用户已有当前课程，请选择是否覆盖'];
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
                        'status'      => 0
                    ];
                }
            }
            if ( !$customData || !$customModel->insertAll($customData)) {
                return ['code' => 710004, 'msg' => '课程方案发送失败'];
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
                    $row['children'] = $children;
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

    private function getChildrenId($data, $pid = 0)
    {
        static $result = [];
        if (empty($data)) {
            return [];
        }
        foreach ($data as $key => $val) {
            if ($val['parentId'] == $pid) {
                $result[] = $val['id'];
                unset($data[$key]);
                $this->getChildrenId($data, $val['id']);
            }
        }

        return $result;
    }

    private function getConsumerSchemaProgress($hospitalId = 0, $consumerId = 0, $schemaId = 0, $periodType = 0, $periodVal = 0, $birthId = NULL)
    {
        if ( !$hospitalId || !$consumerId || !$schemaId) return 0;

        if ( !is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);
        if ( !$periodType && !$periodVal) {
            $schema = (new TeachSchemaModel())->findSchema($schemaId, 'period_type, period_val');
            if ( !$schema) return 0;

            $periodType = $schema['period_type'];
            $periodVal  = $schema['period_val'];
        }
        $periodTotal = $this->getSchemaPeriodDays($periodType, $periodVal);          //周期天数（循环次数）

        $videoList  = (new TeachVideoModel())->fetchVideoBySchema($schemaId, 'video.id, video.duration');
        $watchWhere = [
            ['consumer_id', '=', $consumerId],
            ['delivery_id', '=', $birthId],
            ['hospital_id', '=', $hospitalId],
            ['schema_id', '=', $schemaId],
            ['watch_duration', '>', 0],
            ['status', '=', 0]
        ];
        $watchList  = (new TeachCustomModel())->lists($watchWhere, 'video_id, watch_duration, is_finish');
        $watchArr   = [];
        foreach ($watchList as $row) {
            $watchArr[$row['video_id']] = $row['is_finish'] == 1 ? -1 : $row['watch_duration'];
        }

        $totalDuration = 0;             //视频总时长
        $watchDuration = 0;             //观看总时长
        foreach ($videoList as $video) {
            $totalDuration += $video['duration'];
            $wDuration     = isset($watchArr[$video['id']]) ? $watchArr[$video['id']] : 0;
            if ($wDuration == -1) $wDuration = $video['duration'];
            $watchDuration += $wDuration;
        }
        if ($periodTotal) $totalDuration = $totalDuration * $periodTotal;

        return $totalDuration ? strval(round($watchDuration / $totalDuration, 4) * 100) : 0;
    }
}