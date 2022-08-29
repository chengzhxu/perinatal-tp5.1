<?php

namespace app\doctor\model;

use think\Model;

class MedicalCommunityModel extends Model
{
    /**
     * 医共体基础设置
    */
    protected $table = 't_hospital_medical_community';

    //医共体状态
    const MEDICAL_COMMUNITY_STATUS_CLOSE = 0;           //关闭
    const MEDICAL_COMMUNITY_STATUS_OPEN = 0;            //开启


}