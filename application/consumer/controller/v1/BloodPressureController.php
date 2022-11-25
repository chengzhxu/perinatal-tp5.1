<?php

namespace app\consumer\controller\v1;

use app\consumer\service\BloodPressureService;
use app\utils\Send;
use think\Controller;
use think\Request;

/**
 * 用户血压记录工具
 */
class BloodPressureController extends Controller
{
    use Send;

    public function __construct(Request $request)
    {
        $this->request = $request;
    }

    /**
     * 获取最近一次血压记录
     */
    public function getLastItem()
    {
        $userInfo = $this->request->userInfo;
        $params   = $this->request->get();

        $params['consumer_id'] = $userInfo['id'];
        $params['delivery_id'] = $userInfo['birthId'];

        $result = (new BloodPressureService())->getLastItem($params);
        $data   = !empty($result['data']) ? $result['data'] : [];

        self::returnMsg($result['code'], $data, $result['msg']);
    }

    /**
     * 新增血压记录
     */
    public function addItem()
    {
        $userInfo = $this->request->userInfo;
        $params   = $this->request->post();

        $params['consumer_id'] = $userInfo['id'];
        $params['delivery_id'] = $userInfo['birthId'];

        $result = (new BloodPressureService())->addItem($params);
        $data   = !empty($result['data']) ? $result['data'] : [];

        self::returnMsg($result['code'], $data, $result['msg']);
    }

    /**
     * 获取指定血压记录
     */
    public function findItemById()
    {
        $userInfo = $this->request->userInfo;
        $params   = $this->request->get();

        $params['consumer_id'] = $userInfo['id'];
        $params['delivery_id'] = $userInfo['birthId'];

        $result = (new BloodPressureService())->findItemById($params);
        $data   = !empty($result['data']) ? $result['data'] : [];

        self::returnMsg($result['code'], $data, $result['msg']);
    }

    /**
     * 更新血压记录
     */
    public function editItem()
    {
        $userInfo = $this->request->userInfo;
        $params   = $this->request->post();

        $params['consumer_id'] = $userInfo['id'];
        $params['delivery_id'] = $userInfo['birthId'];

        $result = (new BloodPressureService())->editItem($params);
        $data   = !empty($result['data']) ? $result['data'] : [];

        self::returnMsg($result['code'], $data, $result['msg']);
    }

    /**
     * 删除指定血压记录
     */
    public function delItem()
    {
        $userInfo = $this->request->userInfo;
        $params   = $this->request->post();

        $params['consumer_id'] = $userInfo['id'];

        $result = (new BloodPressureService())->delItem($params);
        $data   = !empty($result['data']) ? $result['data'] : [];

        self::returnMsg($result['code'], $data, $result['msg']);
    }

    /**
     * 获取指定日期血压记录次数
     */
    public function getCountByDate()
    {
        $userInfo = $this->request->userInfo;
        $params   = $this->request->get();

        $params['consumer_id'] = $userInfo['id'];
        $params['delivery_id'] = $userInfo['birthId'];

        $result = (new BloodPressureService())->getCountByDate($params);
        $data   = !empty($result['data']) ? $result['data'] : [];

        self::returnMsg($result['code'], $data, $result['msg']);
    }

    /**
     * 获取指定周期血压记录折线图数据
     */
    public function getChartsData()
    {
        $userInfo = $this->request->userInfo;
        $params   = $this->request->get();

        $params['consumer_id'] = $userInfo['id'];
        $params['delivery_id'] = $userInfo['birthId'];

        $result = (new BloodPressureService())->getChartsData($params);
        $data   = !empty($result['data']) ? $result['data'] : [];

        self::returnMsg($result['code'], $data, $result['msg']);
    }

    /**
     * 获取指定周期血压记录日志
     */
    public function getRecords()
    {
        $userInfo = $this->request->userInfo;
        $params   = $this->request->get();

        $params['consumer_id']    = $userInfo['id'];
        $params['last_menstrual'] = $userInfo['last_menstrual'];
        $params['delivery_id'] = $userInfo['birthId'];

        $result = (new BloodPressureService())->getRecords($params);
        $data   = !empty($result['data']) ? $result['data'] : [];

        self::returnMsg($result['code'], $data, $result['msg']);
    }
}