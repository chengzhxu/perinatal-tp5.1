<?php

namespace app\common\service;

use app\common\model\Weixin;
use app\doctor\model\ConsumerTagsModel;
use app\doctor\model\TagsModel;
use think\Db;
use think\facade\Log;

class TagsService
{
    /**
     * 获取标签列表
     */
    public function getTagList()
    {
        try {
            $where = ['is_effective' => 1];
            $field = 'id, name, is_private isPrivate';

            return (new TagsModel())->getTagList($where, $field);
        } catch (\Exception $e) {
            Log::record('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]" . $e->getMessage(), 'log');

            return [];
        }
    }

    public function getTagCategoryListAndTags()
    {
        $list = (new TagsModel())->getTagCategoryList();
        $result = [];
        if (!empty($list)) {
            foreach ($list as $item) {
                if (empty($result) || end($result)['categoryId'] != $item['categoryId']) {
                    $result[] = ['categoryId' => $item['categoryId'], 'categoryName' => $item['categoryName'], 'list' => [['tagId' => $item['tagId'], 'tagName' => $item['tagName'], 'tagIsPrivate' => $item['tagIsPrivate']]]];
                } else {
                    $result[count($result) - 1]['list'][] = ['tagId' => $item['tagId'], 'tagName' => $item['tagName'], 'tagIsPrivate' => $item['tagIsPrivate']];
                }
            }
        }

        return $result;
    }

    /**
     * 添加/取消 用户标签
     */
    public function makeConsumerTag(array $params)
    {
        Db::startTrans();
        try {
            if (empty($params['consumerId'])) return ['code' => 710001, 'msg' => '用户ID传入失败'];
            if (empty($params['tagId'])) return ['code' => 710001, 'msg' => '标签ID传入失败'];
            $type = !empty($params['type']) ? $params['type'] : 0;      //0：添加； 1：取消
            $isAll = !empty($params['isAll']) ? 1 : 0; // 是否移除该用户该id的全部记录 不区分医院

            $model = new Weixin();
            $where = [
                'id' => $params['tagId'],
                'is_effective' => 1
            ];
            $tag = $model->queryCommon('t_common_tags', $where, '*');
            if (!$tag) return ['code' => 710002, 'smg' => '未找到对应的标签信息'];

            $ctWhere = [
                'tag_id' => $params['tagId'],
                'consumer_id' => $params['consumerId']
            ];
            if ($tag['is_private'] == 1) $ctWhere['hospital_id'] = $params['hospitalId'];
            if ($type == 0) {         //添加
                if (!$model->queryCommon('t_consumer_tags', $ctWhere, 'id')) {
                    $model->insertCommon('t_consumer_tags', $ctWhere);
                }
            } else {                  //移除
                if ($isAll && isset($ctWhere['hospital_id'])) unset($ctWhere['hospital_id']);
                (new ConsumerTagsModel())->del($ctWhere);
            }

            //记录 log
            $ctWhere['type'] = $type;
            $model->insertCommon('t_consumer_tags_logs', $ctWhere);

            Db::commit();
        } catch (\Exception $e) {
            Log::record('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]" . $e->getMessage(), 'log');
            Db::rollback();

            return ['code' => $e->getCode(), 'msg' => $e->getMessage()];
        }

        return ['code' => 200, 'msg' => ''];
    }


    /**
     * 批量操作用户标签
     */
    public function makeConsumerTags(array $params)
    {
        Db::startTrans();
        try {
            if (empty($params['consumerId'])) return ['code' => 710001, 'msg' => '用户ID传入失败'];
            $tagIdArr = !empty($params['tagIds']) ? explode(',', $params['tagIds']) : [];

            $model = new Weixin();
            $ctModel = new ConsumerTagsModel();
            //获取用户原有标签
            $hadSql = "select id, tag_id from t_consumer_tags 
                    where consumer_id = {$params['consumerId']} 
                    and (hospital_id = 0 or hospital_id = {$params['hospitalId']})";
            $hadTagList = $model->queryBySql($hadSql);
            foreach ($hadTagList as $tag) {
                $key = array_search($tag['tag_id'], $tagIdArr);
                if ($key === FALSE) {             //移除 & 记录log
                    $item = [
                        'consumer_id' => $params['consumerId'],
                        'tag_id' => $tag['tag_id'],
                        'type' => 1,
                    ];
                    $ctModel->del(['id' => $tag['id']]);
                    $model->insertCommon('t_consumer_tags_logs', $item);
                } else {              //已存在
                    unset($tagIdArr[$key]);
                }
            }

            $tagRes = [];
            if ($tagIdArr) {
                $tagIds = implode(',', $tagIdArr);
                $sql = "select id, is_private from t_common_tags where is_effective = 1 and id in ({$tagIds})";
                $tagArr = $model->queryBySql($sql);
                foreach ($tagArr as $_t) {
                    $tagRes[$_t['id']] = $_t;
                }
            }

            //添加标签 & 记录log
            foreach ($tagIdArr as $tagId) {
                $tag = !empty($tagRes[$tagId]) ? $tagRes[$tagId] : [];
                if ($tag) {
                    $item = [
                        'tag_id' => $tagId,
                        'consumer_id' => $params['consumerId']
                    ];
                    if ($tag['is_private'] == 1) $item['hospital_id'] = $params['hospitalId'];
                    $model->insertCommon('t_consumer_tags', $item);
                    $model->insertCommon('t_consumer_tags_logs', $item);
                }
            }

            Db::commit();
        } catch (\Exception $e) {
            Log::record('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]" . $e->getMessage(), 'log');
            Db::rollback();

            return ['code' => $e->getCode(), 'msg' => $e->getMessage()];
        }

        return ['code' => 200, 'msg' => ''];
    }


    /**
     * 获取指定用户标签
     */
    public function findTagsByConsumer($consumerId, $hospitalId = 0)
    {
        try {
            if (!$consumerId) return [];

            $sql = "select t.id, t.name, t.is_private isPrivate from t_common_tags t 
                    inner join t_consumer_tags ct on ct.tag_id = t.id 
                    where t.is_effective = 1 and ct.consumer_id = {$consumerId} 
                    and (ct.hospital_id = 0 or ct.hospital_id = {$hospitalId})";

            return (new Weixin())->queryBySql($sql);
        } catch (\Exception $e) {
            Log::record('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]" . $e->getMessage(), 'log');

            return [];
        }
    }
}