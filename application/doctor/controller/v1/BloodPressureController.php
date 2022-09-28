<?php

namespace app\doctor\controller\v1;

use app\doctor\service\BloodPressureService;
use app\utils\Checkout;
use app\utils\Send;
use think\Request;

/**
 * 血压记录工具
 */
class BloodPressureController extends UserInfoController
{
    use Send;
    use Checkout;

    private $request;

    function __construct(Request $request)
    {
        $this->request = $request;
        parent::__construct();
    }

    /**
     * 更新患者血压记录
     */
    public function editItem()
    {
        $params = $this->request->post();

        $result = (new BloodPressureService())->editItem($params);
        $data   = !empty($result['data']) ? $result['data'] : [];

        self::returnMsg($result['code'], $data, $result['msg']);
    }

    /**
     * 获取患者血压折线图数据
     */
    public function getChartsData()
    {
        $params = $this->request->param();

        $result = (new BloodPressureService())->getChartsData($params);
        $data   = !empty($result['data']) ? $result['data'] : [];

        self::returnMsg($result['code'], $data, $result['msg']);
    }

    /**
     * 获取患者血压记录数据
     */
    public function getRecords()
    {
        $params = $this->request->param();

        $result = (new BloodPressureService())->getRecords($params);
        $data   = !empty($result['data']) ? $result['data'] : [];

        self::returnMsg($result['code'], $data, $result['msg']);
    }

    /**
     * 删除患者血压记录
     */
    public function delItem()
    {
        $params = $this->request->post();

        $result = (new BloodPressureService())->delItem($params);
        $data   = !empty($result['data']) ? $result['data'] : [];

        self::returnMsg($result['code'], $data, $result['msg']);
    }
}