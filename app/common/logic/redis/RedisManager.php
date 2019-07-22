<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @author      KevinJiao <kevin.jiao@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2019/5/6 14:10
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 * @desc        单例模式对redis实例的操作的进一步封装
 */
namespace app\common\logic\redis;

use think\Config;
class RedisManager
{
    private static $redisInstance;

    /**
     * 私有化构造函数
     * 原因：防止外界调用构造新的对象
     */
    private function __construct(){}

    /**
     * 获取redis连接的唯一出口
     */
    static public function getRedisConn(){
        if(!self::$redisInstance instanceof self){
            self::$redisInstance = new self;
        }


        // 获取当前单例
        $temp = self::$redisInstance;
        // 调用私有化方法
        return $temp->connRedis();
    }

    /**
     * 连接ocean 上的redis的私有化方法
     * @return Redis
     */
    static private function connRedis(){
        try {
            $redis_ocean = new \Redis();
            $redis_ocean->connect(Config::get('yly_redis.hostname'), Config::get('yly_redis.port'));
            $redis_ocean->auth(Config::get('yly_redis.password'));

        }catch (Exception $e){
            echo  $e->getMessage().'<br/>';
        }

        return $redis_ocean;
    }

    public function __destruct(){
        //self::$redisInstance->close();
    }

}