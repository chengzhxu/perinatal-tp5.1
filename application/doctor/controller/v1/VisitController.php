<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    ConsumerVisitController.php
 * @author      rule.huang <rule.huang@doctopia.com.cn>
 * @datetime    2019/7/29 16:48
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\doctor\controller\v1;


use app\doctor\model\ConsumerVisitModel;
use app\doctor\validate\ConsumerVisitValidate;
use app\utils\Send;
use think\db\Where;
use think\Request;

/**
 * Class ConsumerVisitController
 *
 * @datetime    2019/7/29 16:49
 * @description : 随访记录
 * @package     app\doctor\controller\v1
 */
class VisitController //extends UserInfoController
{

    use Send;
    /**
     * 方法描述 : 随访历史记录表
     *
     * @author   rule
     * @datetime 2019/7/29 17:05
     *
     */
    public function getVisitCalendar($consumerId) {
        if(!isset($consumerId)) {

            return self::returnMsg(200,"患者信息不存在");
        }

        $consumerId = 1;
        $date = date('Y-m-d',time());
        $result = model('ConsumerVisitModel') -> getVisitCalendar($consumerId, $date);

        return self::returnMsg(200, $result);
    }

    /**
     * 方法描述 : 随访历史记录
     *
     * @param $consumerId
     * @return \think\response\Json
     * @author   rule
     * @datetime 2019/7/30 13:34
     *
     */
    public function getVisitHistory($consumerId) {
        //$docid = $this -> userInfo['id'];
        if(!isset($consumerId)) {

            return self::returnMsg(200,"患者信息不存在");
        }

        $date = date('Y-m-d',time());
        $result = model('ConsumerVisitModel') -> getVisitHistory($consumerId,1);

        return self::returnMsg(200, $result);
    }

    /**
     * 方法描述 : 医生添加随访记录
     *
     * @param Request $request
     * @return \think\response\Json
     * @author   rule
     * @datetime 2019/7/30 13:35
     *
     */
    public function addVisit(Request $request) {
        if ($request->contentType()!=='application/json') {
            self::errorDie(406, ' The Content-Type is not app/json');
        }
        $input = json_decode($request->getContent(), true);

        $validate =  new ConsumerVisitValidate();
        // 校验 不合法添加信息
        if(!$validate -> scene('addVisit') -> check($input)) {

            self::errorDie(4400,  $validate->getError());
        } else {
            $param['consumer_id'] = $input['consumerId'];
            $param['date'] = $input['date'];
            $param['remark'] = $input['remark'];
            $param['create_by'] = $input['doctorId'];
            $param['operate_remark'] = '添加随访记录';

            $result = model('ConsumerVisitModel') -> save($param);
            if($result == 1) {
                return self::returnOk(0, '添加随访记录成功');
            } else {
                self::errorDie(111,  $validate->getError());
            }
        }
    }

    /**
     * 方法描述 : 删除随访
     *
     * @param $id : 请求参数
     * @return \think\response\Json
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     * @author   rule
     * @datetime 2019/7/30 15:10
     */
    public function delete($id) {
         if(empty($id)) {

             self::returnMsg(4400);
         }

         $map['id'] = $id;

        /* $model = new ConsumerVisitModel();
         $model -> where('id', $id)
                ->find();*/
         $result =  db('t_consumer_visit')
            -> where('id', $id)
            -> where('is_delete = 1')
            -> find();
         //$result =  model('ConsumerVisitModel') -> getVisit($map);

         return self::returnMsg(200, $result);
    }
}