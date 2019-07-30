<?php

namespace app\doctor\controller\v1;

/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2019/7/10 14:54
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */
use app\utils\Error;
use app\utils\Send;
use think\Validate;
use think\Request;

class TokenController
{
    use Send;

    /**
     * 方法描述 生成 Token
     *
     * @author   zhd
     * @date     2019-07-11 11:52:30
     * @param
     * @name time
     */
    public function getToken()
    {

        $validate = new Validate(
            [
                ['yoyAppid', 'require', '参数有误'],
                ['digest', 'require|length:32', ['参数有误', '参数有误']],
                ['timeSign', 'require|length:14', ['参数有误', '参数有误']],
            ]
        );
        if (request()->isPost()) {
            $data = [
                'yoyAppid' => input('yoyAppid'),
                'digest'   => input('digest'),
                'timeSign' => input('timeSign'),
            ];
            // 记录日志
            $paramsData['params'] = $data;
        } else {
            self::returnMsg(407);
        }

        if (!$validate->check($data)) {
            self::returnMsg(999, $validate->getError());
        }

        $appidConfig = model('Token')->getConfigByAppid($data['yoyAppid']);
        if (empty($appidConfig['appsecret'])) {
            self::returnMsg(407);
        } else {
            $digest = strtoupper(MD5($data['yoyAppid'].$appidConfig['appsecret'].$data['timeSign']));
            if ($digest !== $data['digest']) {
                self::returnMsg(999, [], '验证不通过');
            } else {
                /*先判断访问者 token 是否过期，如果不过期，取出 token 返回即可*/
                $tokenInfo = model('Token')->getTokenInfo($data['yoyAppid']);
                if ($tokenInfo) {
                    if (time() < ($tokenInfo['expiredtime'])) {
                        $tokenExpiredTime = model('Token')->getExpiredTime();
                        $updateData = [
                            'expiredtime' => time() + $tokenExpiredTime * 3600,
                            'updatetime'  => time(),
                        ];
                        \think\Db::name('t_token')->where(['token' => $tokenInfo['token']])->data($updateData)->update(
                        );
                        self::returnMsg(200, ['token' => $tokenInfo['token'], null]);
                    }
                }
            }
        }
        // 生成 token
        $token = model('Token')->generateToken();

        $insertData = [
            'token'       => $token,
            'appid'       => $data['yoyAppid'],
            'expiredtime' => time() + (model('Token')->getExpiredTime() * 3600),
            'createtime'  => time(),
            'updatetime'  => time(),
        ];
        $saveRes = model('Token')->createToken($insertData);

        if (empty($saveRes)) {
            self::returnMsg(500);
        }

        self::returnMsg(200, ['token' => $token], null);
    }

    /**
     * 方法描述 获取系统时间
     *
     * @author   zhd
     * @date     2019-07-30 10:22:30
     * @param
     * @name time
     */
    public function getSystemTime(){

        self::returnMsg(200,['time' => date('YmdHis',time())]);
    }

}