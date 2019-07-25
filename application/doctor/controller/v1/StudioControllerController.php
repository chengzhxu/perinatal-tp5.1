<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * 工作室相关
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2019/7/22 20:36
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\doctor\controller\v1;


use function Sodium\increment;
use think\Validate;

class StudioController extends UserInfoController
{
    /**
     * 方法描述 => 查询工作室妈妈列表
     *
     * @author   zhd
     * @date     2019-07-22 20:48:30
     * @param
     */
    public function motherList(){

        if (request()->isPost()){
            $data = [
                'page' => input('page'),
                'pageSize' => input('pageSize'),
                'search' => input('search'),
                'myConsumer' => input('myConsumer'),
                'newConsumer' => input('newConsumer'),
                'itemId' => input('itemId'),
                'dictId' => input('dictId'),
            ];
            $data['page'] = $data['page'] == null ?  1 : $data['page'];
            $data['pageSize'] = $data['pageSize'] == null ?  15 : $data['pageSize'];
            /** 默认attention_source 为医生id */
            $base = [
                'attention.attention_source' => $this->userInfo['id'],
                'attention.source_type' => 2,
                'attention.user_type' => 2,
                'item.is_delete' => 0
            ];

            /** 组标签 */
            if ($data['dictId'] != null) {
                $base['consumerInfo.group_label'] = $data['dictId'];
            }
            /** 疾病标签 */
            if ($data['itemId'] != null) {
                $base['consumerInfo.illness_label'] = $data['itemId'];
            }

            /** 是否搜索框搜索 */
            $where = '';
            if ($data['search'] != null) {

                $where = 'consumerInfo.real_name = '.$data['search'] . ' or consumerInfo.mobile = '.$data['search'] . ' or consumerInfo.registration_number = '.$data['search'];
            }
            /** 若查看新的病例则 attention_source = 医院id */
            if ($data['myConsumer'] == null && $data['newConsumer'] != null) {
                $base['attention.attention_source'] = $this->userInfo['hospital_id'];
                $base['attention.source_type'] = 1;
                //查询t_attention 查看所有扫过本医院的妈妈id
                return self::returnMsg(200,model('Weixin')->selectMotherListForHospital($base,$where,$data['page'],$data['pageSize']));
            }

            //查询t_attention 查看所有扫过本医生的妈妈id
            return self::returnMsg(200,model('Weixin')->selectMotherListForDoctor($base,$where,1,15));
        } elseif (request()->isOptions()) {

            return self::returnMsg(200);
        }

    }

    /**
     * 方法描述 count组人数
     *
     * @author   zhd
     * @date     2019-07-23 20:19:30
     * @param
     * @name time
     */
    public function countGroupNum(){

        $hospital = model('Studio')->countGroupNum($this->userInfo['id'],1);
        $myDoctor = model('Studio')->countGroupNum($this->userInfo['id'],2);

        return self::returnMsg(200,['hospital' => $hospital,'doctor' => $myDoctor]);
    }

    public function selectConsumerInfo(){
        if (request()->isPost()){
            $data = [
                'consumerId' => input('consumerId')
            ];
            $validate = new Validate([
                'consumerId'   => 'require',
            ]);
            if ( !$validate->check($data)) {
                return self::returnMsg(4400);
            }
            $res = model('Studio')->selectConsumerInfo($data['consumerId']);
            if (empty($res)){
                return self::returnMsg(4411);
            } else {
                $userInfo = $res[0];
                //TODO 根据出生日期算出年龄
                $age = birthday('-',$userInfo['birth_date']);
                $userInfo['age'] = $age;
                //TODO 根据末次生理期算出孕周，预产期
                $gestationalWeek = gestationalWeek($userInfo['lastMenstrual']);
                $userInfo['gestationalWeek'] = $gestationalWeek;
                //TODO 取医生的医院信息，科室信息返回数据
            }


        }
    }

}