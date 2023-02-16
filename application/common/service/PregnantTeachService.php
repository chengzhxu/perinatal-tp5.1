<?php

namespace app\common\service;

use app\common\logic\redis\RedisManager;
use app\common\model\TeachCategoryModel;
use app\common\model\TeachSchemaModel;
use app\common\model\TeachVideoModel;
use app\common\model\Weixin;
use app\utils\Constant;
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
            $this->setChildrenCode($categoryList, $hospitalId, $redis);
        }

        return $result;
    }

    /**
     * 根据分类id获取 schema
     */
    public function getSchemaByCategory($categoryId = 0, $hospitalId = 0)
    {
        try {
            return (new TeachSchemaModel())->fetchSchemaByHospitalCategory($hospitalId, $categoryId);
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
}