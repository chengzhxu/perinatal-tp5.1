<?php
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

namespace app\utils;


class Error
{
    public static function message($code)
    {

        $msg = '';
        switch ($code) {
            case 200:
                $msg = '请求成功';
                break;
            case 405:
                $msg = '请求方式错误';
                break;
            case 500:
                $msg = '系统异常';
                break;
            case 111:
                $msg = '添加失败';
                break;
            case 222:
                $msg = '更新失败';
                break;
            case 333:
                $msg = '删除失败';
                break;
            case 999:
                $msg = '信息异常';
                break;
            case 3301:
                $msg = '信息已删除！';
                break;
            case 444:
                $msg = '信息不存在';
                break;
            case 4400:
                $msg = '请求参数异常';
                break;
            case 4401:
                $msg = '手机号校验不合法';
                break;
            case 4402:
                $msg = '手机验证码失效,请重新发送验证码';
                break;
            case 4403:
                $msg = '验证码不正确,请重新输入';
                break;
            case 4404:
                $msg = '不合法的签名';
                break;
            case 4405:
                $msg = '签名已过期';
                break;
            case 4406:
                $msg = '验证码发送频繁，该ip已被限制';
                break;
            case 4407:
                $msg = '非法请求';
                break;
            case 4408:
                $msg = 'Token 无效或者已经失效';
                break;
            case 4409:
                $msg = '状态不合法';
                break;
            case 4410:
                $msg = '未关注公众号，请先关注公众号';
                break;
            case 4411:
                $msg = '用户信息为空';
                break;
            case 4412:
                $msg = '手机号已存在';
                break;

            case 5001:
                $msg = '用户未注册';
                break;
            case 5002:
                $msg = '用户未认证';
                break;
            case 5003:
                $msg = '用户认证审核中';
                break;
            case 5004:
                $msg = '用户已认证成功';
                break;
            case 5005:
                $msg = '未知gi类型';
                break;
            case 5006:
                $msg = '您的分组暂无干预指导';
                break;
            case 9999:
                $msg = '接口校验失败';
                break;

           //  孕妇端
           case 6131:
                $msg = '已经测评过，不能重复测评';
                break;

            case 6601:
                $msg = '用户信息已删除';
                break;
            case 6004:
                $msg = '请先完成问卷测评';
                break;
        }
        return $msg;
    }
}