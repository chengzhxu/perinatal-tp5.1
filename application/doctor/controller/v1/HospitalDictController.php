<?php

namespace app\doctor\controller\v1;

use app\doctor\service\HospitalControlDictItemService;
use think\Validate;

class HospitalDictController extends UserInfoController
{
    /**
     * 医院筛查/工具模块权限列表
     */
    public function getControlItemList()
    {
        $result = (new HospitalControlDictItemService())->getControlDictItemList($this->userInfo['hospitalId']);
        $data   = isset($result['data']) ? $result['data'] : [];

        self::returnMsg($result['code'], $data, $result['msg']);
    }

    /**
     * 医院筛查/工具模块权限变更
     */
    public function makeControlItem()
    {
        $data               = [
            'itemValueArr' => input('itemValueArr'),
            'remindArr'  => input('remindArr')
        ];
        $data['hospitalId'] = $this->userInfo['hospital_id'];

        $result = (new HospitalControlDictItemService())->makeControlDictItem($data);
        $data   = isset($result['data']) ? $result['data'] : [];

        self::returnMsg($result['code'], $data, $result['msg']);
    }
}