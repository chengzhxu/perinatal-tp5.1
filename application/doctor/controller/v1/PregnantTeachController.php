<?php

namespace app\doctor\controller\v1;

use app\common\service\PregnantTeachService;
use think\Request;

class PregnantTeachController extends UserInfoController
{
    /**
     * 获取科教菜单
     */
    public function getTeachCategory(Request $request)
    {
        $result = (new PregnantTeachService())->getCategoryTree($this->userInfo['hospitalId']);

        self::returnMsg(200, $result);
    }

    /**
     * 获取菜单分类下的 schema
     */
    public function getTeachSchema(Request $request)
    {
        $params = $request->param();
        $result = (new PregnantTeachService())->getSchemaByCategory($params, $this->userInfo['hospitalId']);

        self::returnMsg(200, $result);
    }

    /**
     * 获取 schema 下的视频
     */
    public function getVideoBySchema(Request $request)
    {
        $result = (new PregnantTeachService())->getVideoBySchema($request->param(), $this->userInfo['hospitalId']);

        self::returnMsg(200, $result);
    }

    /**
     * 发送方案（schema）给用户
     */
    public function sendSchema(Request $request)
    {
        $params     = $request->param();
        $hospitalId = $this->userInfo['hospitalId'];
        $doctorId   = $this->userInfo['id'];

        $params['outpatientName'] = $this->userInfo['outpatientName'];
        $params['hospitalName']   = $this->userInfo['hospitalName'];

        $result = (new PregnantTeachService())->sendSchemaToConsumer($params, $hospitalId, $doctorId);

        self::returnMsg($result['code'], [], $result['msg']);
    }

    /**
     * 打印课程
     */
    public function printSchema(Request $request)
    {
        $result = (new PregnantTeachService())->printSchema($request->param(), $this->userInfo['hospitalId'], $this->userInfo['id']);

        self::returnMsg($result['code'], [], $result['msg']);
    }
}