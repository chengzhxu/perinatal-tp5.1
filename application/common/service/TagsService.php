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
            $field = 'id, name';

            return (new TagsModel())->getTagList($where, $field);
        } catch (\Exception $e) {
            Log::record('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]" . $e->getMessage(), 'log');

            return [];
        }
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

            $model = new Weixin();
            $where = [
                'id'           => $params['tagId'],
                'is_effective' => 1
            ];
            $tag   = $model->queryCommon('t_common_tags', $where, '*');
            if ( !$tag) return ['code' => 710002, 'smg' => '未找到对应的标签信息'];

            $ctWhere = [
                'tag_id'      => $params['tagId'],
                'consumer_id' => $params['consumerId']
            ];
            if ($type == 0) {         //添加
                if ( !$model->queryCommon('t_consumer_tags', $ctWhere, 'id')) {
                    $model->insertCommon('t_consumer_tags', $ctWhere);
                }
            } else {                  //移除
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
            if (empty($params['tagIds'])) return ['code' => 710001, 'msg' => '标签传入失败'];

            $tagIdArr = explode(',', $params['tagIds']);

            $model = new Weixin();
            $ctModel = new ConsumerTagsModel();
            //获取用户原有标签
            $hadTagList = $ctModel->fetchRows(['consumer_id' => $params['consumerId']]);
            foreach ($hadTagList as $tag) {
                $key = array_search($tag['tag_id'], $tagIdArr);
                if ($key === FALSE) {             //移除 & 记录log
                    $item = [
                        'consumer_id' => $params['consumerId'],
                        'tag_id'      => $tag['tag_id'],
                        'type'        => 1
                    ];
                    $ctModel->del(['id' => $tag['id']]);
                    $model->insertCommon('t_consumer_tags_logs', $item);
                } else {              //已存在
                    unset($tagIdArr[$key]);
                }
            }

            //添加标签 & 记录log
            foreach ($tagIdArr as $tagId) {
                $item = [
                    'tag_id'      => $tagId,
                    'consumer_id' => $params['consumerId']
                ];
                $model->insertCommon('t_consumer_tags', $item);
                $model->insertCommon('t_consumer_tags_logs', $item);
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
    public function findTagsByConsumer($consumerId)
    {
        try {
            if ( !$consumerId) return [];

            return (new TagsModel())->findTagsByConsumer($consumerId);
        } catch (\Exception $e) {
            Log::record('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]" . $e->getMessage(), 'log');

            return [];
        }
    }
}