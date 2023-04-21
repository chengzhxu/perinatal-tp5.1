<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2019/7/13 11:27
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\doctor\controller\v1;

use app\admin\model\DocInfoModel;
use app\utils\Checkout;
use app\utils\RemarkUtil;
use app\utils\Send;
use think\Validate;

class ApprovesController extends UserInfoController
{
    use Checkout;

    /**
     * 方法描述 医生认证
     *
     * @param
     * @name time
     * @return \think\response\Json
     * @author   zhd
     * @date     2019-07-13 11:34:30
     */
    public function approve()
    {
        if ($this->userInfo['verify_status'] == DocInfoModel::DOCTOR_STATUS_ING) {
            self::returnMsg(4409, [], '认证审核中，请耐心等待!');
        }
        $statusArr = [
            DocInfoModel::DOCTOR_STATUS_NO,
            DocInfoModel::DOCTOR_STATUS_FAIL
        ];
        if ( !in_array($this->userInfo['verify_status'], $statusArr)) self::returnMsg(4409);

        $data = [
            'real_name'     => input('realName'),
            'hospital_id'   => input('hospitalId'),
            'department_id' => input('departmentId'),
            'positional_id' => input('positionalId'),
            'sex'           => input('sex'),
        ];

        $validate = new Validate(
            [
                'real_name'     => 'require',
                'hospital_id'   => 'require',
                'positional_id' => 'require',
                'sex'           => 'require',
                'department_id' => 'require'
            ]
        );
        if ( !$validate->check($data)) {
            self::returnMsg(4400);
        }

        $data['verify_status'] = DocInfoModel::DOCTOR_STATUS_ING;
        /** 更改用户信息 */
        model("Weixin")->updateCommon('t_wx_doctor_info', ['id' => $this->userInfo['id']], $data);

        /** 更改用户认证时间 */
        model("Weixin")->updateCommon(
            't_doctor_verify_record',
            ['doctor_id' => $this->userInfo['id']],
            ['submit_verify_time' => date('Y-m-d H-i-s', time())]
        );

        $txtParams  = [
            'wechat_code' => 1, // 微信事件类型，1=关注
            'push_type'   => 3,
        ];
        $contentStr = querySendMsg($this->userInfo['openid'], $txtParams);
        trace($contentStr);
        /** 发送模板消息 */
        subSendCustomMsg($this->userInfo['openid'], $contentStr);

        self::returnMsg(200);
    }
}