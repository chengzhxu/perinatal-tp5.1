<?php

namespace app\doctor\controller\v1;

use app\doctor\service\MedicalCommunityService;
use app\utils\Checkout;
use app\utils\Send;
use think\Request;

class MedicalCommunityController extends UserInfoController
{
    use Send;
    use Checkout;

    private $request;
    private $service;

    function __construct(Request $request)
    {
        $this->request = $request;
        $this->service = new MedicalCommunityService();
    }


    /**
     * 医共体列表
    */
    public function listing(){
        $params = $this->request->param();
        $params['hospitalId'] = $this->userInfo['hospital_id'];

        $result = $this->service->getCommunityList($params);
        $data = !empty($result['data']) ? $result['data'] : [];

        self::returnMsg($result['code'], $data, $result['msg']);
    }

    /**
     * 医共体引流数据统计（今日&合计）
    */
    public function summary(){
        $result = $this->service->communitySummary($this->userInfo['hospital_id']);
        $data = !empty($result['data']) ? $result['data'] : [];

        self::returnMsg($result['code'], $data, $result['msg']);
    }

    /**
     * 新增 医院医共体
    */
    public function addCommunity(){
        $params   = $this->request->get();
        $rule     = [
            'name' => 'require',
            'province' => 'require',
            'city' => 'require',
            'area' => 'require',
            'account' => 'require'
        ];
        $validate = $this->validate($params, $rule);

        if ($validate !== TRUE) {
            self::returnMsg(71001, [], $validate);
        }

        $params['hospitalId'] = $this->userInfo['hospital_id'];

    }

    /**
     * 更新 医院医共体
     */
    public function updateCommunity(){
        $params   = $this->request->get();
        $rule     = [
            'id' => 'require',
            'name' => 'require',
            'province' => 'require',
            'city' => 'require',
            'area' => 'require',
        ];
        $validate = $this->validate($params, $rule);

        if ($validate !== TRUE) {
            self::returnMsg(71001, [], $validate);
        }
    }

    /**
     * 停用/启用 医院医共体
     */
    public function changeStatus(){
        $params = $this->request->param();
    }

    /**
     * 查询/下载医共体引流数据
    */
    public function reporting(){
        $params = $this->request->param();
    }

    /**
     * 医院下属医共体分组统计
    */
    public function hospitalSummary(){
        $params = $this->request->param();
    }

}