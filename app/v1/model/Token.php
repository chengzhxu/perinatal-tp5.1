<?php
namespace app\v1\model;
// Token 验证模型
use think\Db;
use think\Model;

class Token extends Model
{
    /**
     * 随机生成 Token
     */
    public function generateToken()
    {
        return base64_encode(md5(time().mt_rand(1, 999999)));
    }

    /**
     * 验证 appid 是否存在
     */
    public function getConfigByAppid($appid)
    {
        return Db::name('t_token_config')
            ->where(['type'=>'appid', 'itemvalue'=>$appid])
            ->find();
    }

    /**
     * 依据 appid 获取访问者过期时间
     */
    public function getTokenInfo($appid)
    {
        //$info = Db::query('select * from t_token where appid = "'.$appid.'" order by updatetime desc limit 1');
        $info = Db::name('config')
                ->name('t_token')
                ->where('appid',$appid)
                ->order('updatetime desc')
                ->limit(1)
                ->find();
        if (!empty($info)) {
            return $info;
        } else {
            return false;
        }
    }

    public function getAppidByToken($token)
    {
        return Db::name('t_token')->where(['token'=>$token])->value('appid');
    }

    /**
     * 验证 token 是否有效
     */
    public function validateToken($token)
    {
        $tokenExpiredTime = Db::name('t_token')
            ->where(['token'=>$token])
            ->find();
        if (!empty($tokenExpiredTime['expiredtime'])) {
            if (time() < $tokenExpiredTime['expiredtime']) {
                // 更新 Token 过期时间，先要查询最新配置的 token 过期时长
                $expiredTime = Db::name('t_token_config')->where(['type'=>'token', 'itemcode'=>'token.expiredtime'])->value('itemvalue');
                Db::name('t_token')
                    ->where(['token'=>$token])
                    ->update(['expiredtime'=>time()+($expiredTime*3600), 'updatetime'=>time()]);
                return true;
            } else {
                return false;
            }
        } else {
            return false;
        }
    }

    /**
     * 查询 token 过期时间
     */
    public function getExpiredTime()
    {
        $res = Db::name('t_token_config')
            ->field('itemvalue')
            ->where(['type' => 'token', 'itemcode'=>'token.expiredtime'])
            ->find();
        return $res['itemvalue'];
    }

    /**
     * 新客访问创建 token
     */
    public function createToken($data)
    {
        return Db::name('t_token')
            ->data($data)
            ->insert();
    }
}