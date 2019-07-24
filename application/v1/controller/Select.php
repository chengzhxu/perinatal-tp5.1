<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2019/7/13 11:40
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\v1\controller;


use app\utils\Send;
use think\Validate;

class Select
{

    use Send;

    /**
     * 方法描述
     *
     * @author   zhd
     * @date     2019-07-13 12::07:30
     * @param
     * @name time
     * @return \think\response\Json
     */
    public function selectHospital()
    {
        if (request()->isPost()){
            $data = [
                'page' => input('page'),
                'pageSize' => input('pageSize'),
                'hospitalName' => input('hospitalName')
            ];
            if ($data['page'] == null){
                $data['page'] = 1;
            }
            if ($data['pageSize'] == null){
                $data['pageSize'] = 15;
            }
            if (!isset($data['hospitalName']) && $data['hospitalName'] != null){
                $search = [
                    'name' => ['like','%'.$data['hospitalName'].'%']
                ];
            } else {
                $search = '';
            }

            $res = model('Weixin')->selectCommon('t_hospital',$search,'id,name',$data['page'],$data['pageSize']);

            return self::returnMsg(200,$res);
        } elseif (request()->isOptions()){

            return self::returnMsg(200);
        } else {

            return self::returnMsg(405);
        }
    }

    public function selectDictItem(){
        if (request()->isPost()){
            $data = [
                'subType' => input('subType'),
                'page' => input('page'),
                'pageSize' => input('pageSize')
            ];
            $validate = new Validate([
                'subType'      => 'require'
            ]);
            if ($data['page'] == null){
                $data['page'] = 1;
            }
            if ($data['pageSize'] == null){
                $data['pageSize'] = 15;
            }
            if (!$validate->check($data)){

                return self::returnMsg(4400);
            }

            $res = model('Weixin')->queryDataDict($data['subType']);

            return self::returnMsg(200,$res);
        } elseif (request()->isOptions()){

            return self::returnMsg();
        } else {

            return self::returnMsg(405);
        }
    }

}