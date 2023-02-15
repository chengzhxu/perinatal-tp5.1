<?php

namespace app\common\service;

use app\common\logic\redis\RedisManager;
use app\common\model\TeachCategoryModel;
use app\common\model\TeachVideoModel;
use app\common\model\Weixin;
use app\utils\Constant;
use think\facade\Log;

class PregnantTeachService
{

    /**
     * 获取菜单 Tree
     */
    public function getCategoryTree()
    {
        $field        = 'id, title, parent_id parentId';
        $categoryList = (new TeachCategoryModel())->fetchCategoryList([], $field);

        $result = $this->transCategoryTree($categoryList);

        $redis = RedisManager::getRedisConn();

        $cateMenu    = $redis->get(Constant::PREGNANT_TEACH_CATEGORY_MENU);
        $newCateMenu = json_encode($result, JSON_UNESCAPED_UNICODE);
        if ( !$cateMenu || $cateMenu != $newCateMenu) {
            $redis->set(Constant::PREGNANT_TEACH_CATEGORY_MENU, $newCateMenu);
            $this->setChildrenCode($categoryList, $redis);
        }

        return $result;
    }

    /**
     * 根据分类id获取 schema
     */
    public function getSchemaByCategory($categoryId = 0, $hospitalId = 0)
    {
        try {
            if ( !$categoryId || !$hospitalId) return [];

            $redis       = RedisManager::getRedisConn();
            $redisKey    = sprintf(Constant::PREGNANT_TEACH_CATEGORY_CHILDREN, $categoryId);
            $childrenIds = $redis->get($redisKey);

            $field = "id, title, `desc`, label, period_type periodType, period_val periodVal, frequency, `group`, 
                       `count`, gap_time gapTime";
            $sql   = "select " . $field . " from t_pregnant_teach_schema where is_delete = 0 and status = 1 
                    and (hospital_id = 0 or hospital_id = $hospitalId)";
            if ($childrenIds) {
                $childrenIds .= ",{$categoryId}";
                $sql         .= " and category_id in (" . $childrenIds . ")";
            } else {
                $sql .= " and category_id = {$categoryId}";
            }
            $sql .= " order by sort desc, id desc";

            return (new Weixin())->queryBySql($sql);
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
            $field = 'id, title, desc, taboo, muscle_group muscleGroup, equipment, guide, video_count videoCount,
                       action_count actionCount, action_time actionTime, video_url videoUrl, duration, cover, attribute';

            $result = $model->fetchVideoList(['schema_id' => $schemaId], $field);
            foreach ($result as &$row) {
                if ($row['videoUrl'] && !$row['duration'] && empty($row['attribute'])) {
                    $attribute = getAssetInfo($row['videoUrl']);
                    if ($attribute) {
                        $set = ['attribute' => json_encode($attribute, JSON_UNESCAPED_UNICODE)];
                        if ( !empty($attribute['duration'])) $set['duration'] = $attribute['duration'];

                        $model->where(['id' => $row['id']])->update($set);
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


    private function transCategoryTree($list = [], $pid = 0, $level = 0)
    {
        $result = [];

        if ($list) {
//            $level++;

            foreach ($list as $key => $row) {
                if ($row['parentId'] == $pid) {
//                    $row['level']      = $level;
                    $children = $this->transCategoryTree($list, $row['id'], $level);

                    $row['children'] = $children;

//                    if ( !empty($row['children'])) {
////                        $redisKey      = sprintf(Constant::PREGNANT_TEACH_CATEGORY_CHILDREN, $row['id']);
//                        $childrenIdArr = array_column($row['children'], 'id');
////                        $this->redis->set($redisKey, implode(',', $childrenIdArr));
//                        $this->childrenArr[$row['id']] = $childrenIdArr;
//                    }
                    $result[] = $row;
                    unset($list[$key]);
                }
            }
        }

        return $result;
    }

    private function setChildrenCode($categoryList, $redis = NULL)
    {
        if ( !$categoryList) return FALSE;
        if ( !$redis) $redis = RedisManager::getRedisConn();

        foreach ($categoryList as $row) {
            $res      = $this->getChildrenId($categoryList, $row['id']);
            $redisKey = sprintf(Constant::PREGNANT_TEACH_CATEGORY_CHILDREN, $row['id']);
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
}