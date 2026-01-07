<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    HospitalValidate.php
 * @author      rule.huang <rule.huang@doctopia.com.cn>
 * @datetime    2019/8/27 21:54
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\admin\validate;

use think\Validate;

/**
 * Class HospitalValidate
 *
 * @datetime    2019/8/27 21:54
 * @description : 医院校验器
 * @package     app\admin\validate
 */
class HospitalValidate extends Validate
{

    protected $rule = [
        'name'       => 'require',
        'province'   => 'require',
        'city'       => 'require',
        'area'       => 'require',
        'hospitalId' => 'require',
        'roleId'     => 'require',
    ];

    protected $message = [
        'name.require'       => '请输入医院名称',
        'province.require'   => '请输入省份',
        'city.require'       => '请选择城市',
        'area.require'       => '请输入区域',
        'hospitalId.require' => '请选择医院',
        'roleId.require'     => '请选择角色',
    ];

    protected $scene = [
        //新增字典
        'add'  => [
            'name',
            'province',
            'city',
            'outpatientId',
            'roleId'
        ],
        //新增字典明细
        'edit' => [
            'id',
            'name',
            'province',
            'city',
        ],

        'setHospitalRole' => [
            'hospitalId',
            'roleId'
        ]
    ];

}