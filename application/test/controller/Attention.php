<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    Attention.php
 * @author      rule.huang <rule.huang@doctopia.com.cn>
 * @datetime    2019/7/23 23:59
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\test\v1\controller;


class Attention extends Controller
{

    /**
     * 保存
     *
     * @return \think\Response
     */
    public function save(Request $request)
    {
        //参数验证
        $validate = new \app\test\validate\Attention();
        if(!$validate->check(input(''))){

            return self::returnMsg(401,$validate->getError());
        }
        self::checkParams(input(''));  //参数校验
        $data['attention_source'] =input('attention_source');
        $data['create_time'] = time();
        $data['operation_type'] = input('operation_type');
        // 获取id信息
        $id = Db::table('log_attention')->insertGetId($data);
        $userinfo = [
            'appid'  => $data['appid'],//访问令牌
            'mobile'  =>$data['mobile'],
            'appsercet'  =>input('appsercet')
        ];
        return self::returnMsg(200,'success',$userinfo);
    }

}