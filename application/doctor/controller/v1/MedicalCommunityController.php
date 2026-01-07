<?php

namespace app\doctor\controller\v1;

use app\doctor\service\MedicalCommunityService;
use app\utils\Checkout;
use app\utils\Send;
use think\Request;
use think\Validate;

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
        parent::__construct();
    }


    /**
     * 医共体列表
     */
    public function listing()
    {
        $params               = $this->request->param();
        $params['hospitalId'] = $this->userInfo['hospital_id'];

        $result = $this->service->getCommunityList($params);
        $data   = !empty($result['data']) ? $result['data'] : [];

        self::returnMsg($result['code'], $data, $result['msg']);
    }

    /**
     * 医共体引流数据统计（今日&合计）
     */
    public function summary()
    {
        $params               = $this->request->param();
        $params['hospitalId'] = $this->userInfo['hospital_id'];

        $result = $this->service->communitySummary($params);
        $data   = !empty($result['data']) ? $result['data'] : [];

        self::returnMsg($result['code'], $data, $result['msg']);
    }

    /**
     * 新增 医院医共体
     */
    public function addCommunity()
    {
        $params   = $this->request->post();
        $validate = new Validate(
            [
                'name'     => 'require',
                'province' => 'require',
                'city'     => 'require',
                'area'     => 'require',
                'account'  => 'require'
            ]
        );
        if ( !$validate->check($params)) self::returnMsg(4400);

        $params['hospitalId']      = $this->userInfo['hospital_id'];
        $params['relOutpatientId'] = $this->userInfo['relOutpatientId'];
        $params['outpatientId']    = $this->userInfo['outpatientId'];

        $result = $this->service->addCommunity($params);
        $data   = !empty($result['data']) ? $result['data'] : [];

        self::returnMsg($result['code'], $data, $result['msg']);
    }

    /**
     * 更新 医院医共体
     */
    public function updateCommunity()
    {
        $params   = $this->request->post();
        $validate = new Validate(
            [
                'id'       => 'require',
                'name'     => 'require',
                'province' => 'require',
                'city'     => 'require',
                'area'     => 'require',
            ]
        );
        if ( !$validate->check($params)) self::returnMsg(4400);

        $params['hospitalId'] = $this->userInfo['hospital_id'];

        $result = $this->service->updateCommunity($params);
        $data   = !empty($result['data']) ? $result['data'] : [];

        self::returnMsg($result['code'], $data, $result['msg']);
    }

    /**
     * 医共体详情
     */
    public function info()
    {
        $id = $this->request->param('id');

        $result = $this->service->findMedicalCommunity($id, $this->userInfo['hospital_id']);
        $data   = !empty($result['data']) ? $result['data'] : [];

        self::returnMsg($result['code'], $data, $result['msg']);
    }

    /**
     * 停用/启用 医院医共体
     */
    public function changeStatus()
    {
        $params = $this->request->post();

        $validate = new Validate(
            [
                'id'     => 'require',
                'status' => 'require|max:1|min:0',
            ]
        );
        if ( !$validate->check($params)) self::returnMsg(4400);

        $params['hospitalId'] = $this->userInfo['hospital_id'];

        $result = $this->service->updateCommunityStatus($params);
        $data   = !empty($result['data']) ? $result['data'] : [];

        self::returnMsg($result['code'], $data, $result['msg']);
    }


    /**
     * 指定医共体引流数据统计
     */
    public function getCommunityReport()
    {
        $params = $this->request->param();

        $result = $this->service->getCommunityReport($params);
        $data   = !empty($result['data']) ? $result['data'] : [];

        self::returnMsg($result['code'], $data, $result['msg']);
    }

    /**
     * 查询/下载医共体引流数据
     */
    public function reporting()
    {
        $params = $this->request->param();
    }

    /**
     * 医院下属医共体分组统计
     */
    public function getHospitalReportByCommunity()
    {
        $params               = $this->request->param();
        $params['hospitalId'] = $this->userInfo['hospital_id'];

        $result = $this->service->getHospitalReportByCommunity($params);
        $data   = !empty($result['data']) ? $result['data'] : [];

        self::returnMsg($result['code'], $data, $result['msg']);
    }

}