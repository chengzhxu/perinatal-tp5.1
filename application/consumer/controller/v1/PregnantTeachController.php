<?php

namespace app\consumer\controller\v1;

use app\common\service\PregnantTeachService;
use app\utils\Checkout;
use app\utils\Send;
use think\Request;

class PregnantTeachController
{
    use Send;
    use Checkout;

    /**
     * 获取用户指定日期的观看信息
     */
    public function getVideoByDate(Request $request)
    {
        $userInfo = $request->userInfo;
        $params   = $request->param();

        $params['consumerId'] = $userInfo['id'];
        if (empty($params['deliveryId'])) $params['deliveryId'] = $userInfo['birthId'];

        $result = (new PregnantTeachService())->getConsumerVideoByDate($params);

        self::returnMsg(200, $result);
    }

    /**
     * 获取基础菜单
     */
    public function getBaseCategory(Request $request)
    {
        $userInfo = $request->userInfo;
        $params   = $request->param();

        $params['consumerId'] = $userInfo['id'];
        if (empty($params['deliveryId'])) $params['deliveryId'] = $userInfo['birthId'];

        $result = (new PregnantTeachService())->getBaseCategory($params);

        self::returnMsg(200, $result);
    }

    /**
     * 获取分类下的课程信息
     */
    public function getSchemaByCategory(Request $request)
    {
        $userInfo = $request->userInfo;
        $params   = $request->param();

        $params['consumerId'] = $userInfo['id'];
        if (empty($params['deliveryId'])) $params['deliveryId'] = $userInfo['birthId'];

        $result = (new PregnantTeachService())->getSchemaByChildCate($params);

        self::returnMsg(200, $result);
    }

    /**
     * 获取课程下的视频信息
     */
    public function getVideoBySchema(Request $request)
    {
        $userInfo = $request->userInfo;
        $params   = $request->param();

        $params['consumerId'] = $userInfo['id'];
        if (empty($params['deliveryId'])) $params['deliveryId'] = $userInfo['birthId'];

        $result = (new PregnantTeachService())->getVideoBySchema($params);

        self::returnMsg(200, $result);
    }

    /**
     * 获取课程每日完成情况
     */
    public function getVideoDayStatus(Request $request)
    {
        $userInfo = $request->userInfo;
        $params   = $request->param();

        $params['consumerId'] = $userInfo['id'];
        if (empty($params['deliveryId'])) $params['deliveryId'] = $userInfo['birthId'];

        $result = (new PregnantTeachService())->getVideoDayStatus($params);

        self::returnMsg(200, $result);
    }

    /**
     * 替换课程信息
     */
    public function replaceSchema(Request $request)
    {
        $userInfo = $request->userInfo;
        $params   = $request->param();

        $params['consumerId'] = $userInfo['id'];
        if (empty($params['deliveryId'])) $params['deliveryId'] = $userInfo['birthId'];

        $result = (new PregnantTeachService())->sendSchemaToConsumer($params);

        self::returnMsg($result['code'], [], $result['msg']);
    }

    /**
     * 记录用户视频观看进度
     */
    public function watchVideo(Request $request)
    {
        $userInfo = $request->userInfo;
        $params   = $request->param();

        $params['consumerId'] = $userInfo['id'];
        if (empty($params['deliveryId'])) $params['deliveryId'] = $userInfo['birthId'];

        $result = (new PregnantTeachService())->recordWatchProgress($params);

        self::returnMsg($result['code'], [], $result['msg']);
    }

    /**
     * 获取已完成的课程信息（非当前）
     */
    public function getFinishedSchema(Request $request)
    {
        $userInfo = $request->userInfo;
        $params   = $request->param();

        $params['consumerId'] = $userInfo['id'];
        if (empty($params['deliveryId'])) $params['deliveryId'] = $userInfo['birthId'];

        $result = (new PregnantTeachService())->getFinishedSchema($params);

        self::returnMsg(200, $result);
    }

    /**
     * 获取已完成课程的视频信息
     */
    public function getFinishedSchemaVideo(Request $request)
    {
        $userInfo = $request->userInfo;
        $params   = $request->param();

        $params['consumerId'] = $userInfo['id'];
        if (empty($params['deliveryId'])) $params['deliveryId'] = $userInfo['birthId'];

        $result = (new PregnantTeachService())->getFinishedSchemaVideo($params);

        self::returnMsg(200, $result);
    }
}