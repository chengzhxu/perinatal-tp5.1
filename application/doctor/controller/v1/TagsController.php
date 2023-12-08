<?php

namespace app\doctor\controller\v1;

use app\common\service\TagsService;
use think\facade\Log;
use think\Request;
use think\Validate;

class TagsController extends UserInfoController
{
    /**
     * 获取标签列表
     */
    public function getTagList(Request $request)
    {
        $result = (new TagsService())->getTagList();

        self::returnMsg(200, $result, '');
    }

    /**
     * 获取标签分类及对应的标签
     */
    public function getTagCategoryList(Request $request)
    {
        $result = (new TagsService())->getTagCategoryListAndTags();

        self::returnMsg(200, $result, '');
    }

    /**
     * 操作用户标签
     */
    public function makeConsumerTag(Request $request)
    {
        $data = [
            'consumerId' => input('consumerId'),
            'tagId' => input('tagId'),
            'type' => input('type')
        ];
        $validate = new Validate(
            [
                'consumerId' => 'require',
                'tagId' => 'require'
            ]
        );
        if (!$validate->check($data)) self::returnMsg(4400);

        $data['hospitalId'] = $this->userInfo['hospital_id'];

        $result = (new TagsService())->makeConsumerTag($data);

        self::returnMsg($result['code'], [], $result['msg']);
    }

    /**
     * 批量操作用户标签
     */
    public function makeConsumerTags(Request $request)
    {
        $data = [
            'consumerId' => input('consumerId'),
            'tagIds' => input('tagIds')
        ];
        $validate = new Validate(
            [
                'consumerId' => 'require',
            ]
        );
        if (!$validate->check($data)) self::returnMsg(4400);

        $data['hospitalId'] = $this->userInfo['hospital_id'];

        $result = (new TagsService())->makeConsumerTags($data);

        self::returnMsg($result['code'], [], $result['msg']);
    }


    /**
     * 获取用户标签
     */
    public function findTagsByConsumer(Request $request)
    {
        $data = [
            'consumerId' => input('consumerId')
        ];
        $validate = new Validate(
            [
                'consumerId' => 'require'
            ]
        );
        if (!$validate->check($data)) self::returnMsg(4400);

        $result = (new TagsService())->findTagsByConsumer($data['consumerId'], $this->userInfo['hospital_id']);

        self::returnMsg(200, $result, '');
    }

}