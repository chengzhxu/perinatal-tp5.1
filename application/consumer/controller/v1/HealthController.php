<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    HealthController.php
 * @author      Dylan.Zhou <Dylan.Zhou@doctopia.com.cn>
 * @datetime    2019-08-06 20:31
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\consumer\controller\v1;


use app\common\model\ConsumerVisitModel;
use app\common\model\HospitalModel;
use app\common\model\LogGroupModel;
use app\common\model\WxConsumerInfoModel;
use app\common\model\WxDoctorInfoModel;
use app\common\repo\LogGroupRepo;
use app\consumer\repo\ConsumerWeightRepo;
use app\consumer\repo\WxConsumerInfoRepo;
use app\consumer\repo\WxUserInfoRepo;
use think\Controller;
use think\exception\DbException;
use think\Request;
use think\response\Json;

class HealthController extends Controller
{

    /**
     * 健康中心首页
     *
     * @author   Dylan
     * @datetime 2019-08-06 20:34
     *
     * @param  Request  $request
     * @return Json
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws DbException
     */
    public function index(Request $request)
    {
        $userInfo = $request->userInfo;
        $consumerId = $userInfo['id'];

        /* 1.基础信息 */
        $wxUser = WxUserInfoRepo::getWxUserByConsumerId($consumerId);
        $avatar = $wxUser['head_img_url'];

        $consumer = WxConsumerInfoRepo::getConsumerBy($consumerId);
        $realName = $consumer['real_name'];
        $groupLabel = WxConsumerInfoModel::GROUP_LABELS[$consumer['group_label']];
        $gestationalWeek = $consumer['last_menstrual'] ? gestationalWeek($consumer['last_menstrual']) : '';
        list($gestationalWeek, ) = explode('周', $gestationalWeek);


        /* @var LogGroupModel $logGroup */
        $logGroup = LogGroupRepo::getLogGroup($consumerId);

        if (empty($logGroup)) {
            $isGroupChange = 0;
        } else {
            $isGroupChange = ($logGroup->group_label === $logGroup->original_group_label) ? 0 : 1;
        }

        // 2.健康指导
//        $evaluation =

        /* 3.随访记录 */
        $visit = [];
        $visit['list'] = [];
        $visit['hospital'] = '';

        $consumerVisits = ConsumerVisitModel::where('consumer_id', $consumerId)
            ->where('is_delete', 0)
            ->where('op_status', 0)
            ->order('id', 'DESC')
            ->limit(3)
            ->select();

        if (!$consumerVisits->isEmpty()) {
            /* @var ConsumerVisitModel $consumerVisit  */
            foreach ($consumerVisits as $consumerVisit) {
                $visit['list'][] = '您预约的' . $consumerVisit->appointment_date . '到医院随访听课';
            }

            //获取最新的随访记录的所在医院
            if (!$doctorId = $consumerVisits[0]['create_by']) {
                /* @var WxDoctorInfoModel $doctor */
                $doctor = WxDoctorInfoModel::where('id', '=', $doctorId)
                    ->where('is_delete', '=', 0)
                    ->find();

                if(!is_null($doctor) && $doctor->hospital_id) {
                    $visit['hospital'] = HospitalModel::find($doctor->hospital_id);
                }
            }
        }


        /* 4.体重信息 */
        $weights = ConsumerWeightRepo::get7DayWeight($consumerId);
        $weight = isset($weights[0]) ? $weights[0] : '';

        $data = [
            'baseInfo' => [
                'avatar' => $avatar,
                'real_name' => $realName,
                'gestational_week' => $gestationalWeek,
                'group_label' => $groupLabel,
                'is_group_change' => $isGroupChange
            ],

            'evaluation' => [
                'txt' => '亲爱的孕妈妈，恭喜您，根据测评结果，您属于妊娠糖尿病的低危人群<br /> 妊娠糖尿病对孕妈妈和宝宝可能造成多种近、远期的不良影响：<br />孕妈妈：增加早产、先兆子痫、剖宫产和肩难产等高危妊娠的风险，以及远期患II型糖尿病的风险；<br />宝宝：增加发生新生儿低血糖的风险，同时未来成年期发生超重/肥胖，与患II型糖尿病的风险也增加<br />保持良好的孕期血糖有助于胎儿的良好生长发育，减少发育缺陷，降低各类感染风险<br />请您继续保持良好饮食习惯，适当运动，祝宝宝茁壮成长',
            ],
            'visit'   => $visit,
            'weights' => [
                'weight' => $weight,
                'list'   => $weights
            ]
        ];

        return json(['code' => 200, 'msg' => '', 'content' => $data]);
    }


}