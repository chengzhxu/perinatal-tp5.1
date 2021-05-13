<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2021/5/12 16:37
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\doctor\controller\v1;


use app\common\model\Weixin;
use app\common\model\WxConsumerInfoModel;
use app\common\repo\WxConsumerInfoRepo;
use app\common\service\EvaluationService;
use app\common\service\WeightService;
use app\consumer\validate\ConsumerInfoValidate;
use app\doctor\model\PregnancyModel;
use app\utils\CalculatUtil;
use app\utils\RemarkUtil;
use think\Request;

class PregnancyController extends UserInfoController
{

    /**
     * 方法描述 孕前孕妇列表
     *
     * @author   zhd
     * @date 2021-05-12 16:38:30
     * @name time
     * @param Request $request
     */
    public function pregnancyList(Request $request)
    {

        /** 校验签名 */
        self::checkSign(
            $this->userInfo['unionid'],
            $this->userInfo['openid'],
            __METHOD__,
            0,
            RemarkUtil::remark(__FUNCTION__)
        );

        $startTime = $request->get("startTime", "");
        $endTime = $request->get("endTime", "");
        $page = $request->get("page", 1);
        $pageSize = $request->get("pageSize", 15);
        $search = $request->get("search", "");

        $str = '1 = 1';
        if ($search != '') {
            $str = 'consumerInfo.real_name like "%' . $search . '%" or consumerInfo.registration_number like "%' . $search . '%"';
        }

        $where = [];
        if ($startTime != '') {
            $where[] = ['consumerInfo.perfect_time', '>=', $startTime];
        }

        if ($endTime != '') {
            $where[] = ['consumerInfo.perfect_time', '<=', $endTime];
        }

        $weiXin = new Weixin();
        $pregnancyModel = new PregnancyModel();
        $result = $pregnancyModel->pregnancyList($where, $str, $this->userInfo['relOutpatientId'], $page, $pageSize);
        $total = $pregnancyModel->countPregnancyList($where, $str, $this->userInfo['relOutpatientId']);
        $resArray = $result->toArray();
        $data = $resArray['data'];
        if (!empty($data)) {
            foreach ($data as $item => $value) {

                $weight = $weiXin->queryCommonOrder('t_consumer_weight', ['consumer_id' => $value['consumerId'], 'is_delete' => 0], 'weight', 'record_date desc');
                $bmi = round(CalculatUtil::bmi($value['height']  / 100, $weight['weight']), 2);

                $data[$item]['bmi'] = $bmi;
                $data[$item]['age'] = birthday($value['birthDate']);
            }
        }

        self::returnMsg(200, ['page' => getPage($page, $pageSize, $total[0]['total']), 'data' => $data]);
    }

    /**
     * 方法描述 保存孕前测评信息
     *
     * @author   zhd
     * @date 2021-05-11 15:56:30
     * @param EvaluationService $evaluationService
     * @param WeightService $weightService
     * @name time
     * @param Request $request
     */
    public function savePregnancyScreening(Request $request, EvaluationService $evaluationService, WeightService $weightService)
    {
        $data = $request->param();

        $baseInfo = isset($data['baseInfo']) ? $data['baseInfo'] : [];

        $questions = isset($data['questionList']) ? $data['questionList'] : [];

        if (empty($baseInfo)) {
            self::returnMsg(6130, [], '请输入测评信息');
        }

        // 1.参数验证
        $validate = new ConsumerInfoValidate();
        if (!$validate->scene('evaluation')->check($baseInfo)) {
            self::returnMsg(6131, [], $validate->getError());
        }

        $consumerId = $data['consumerId'];

        // 1.获取孕妇基本信息
        /* @var WxConsumerInfoModel $model */
        $consumer = WxConsumerInfoRepo::getConsumerBy($consumerId);

        /** 校验签名 */
        self::checkSign(
            $this->userInfo['unionid'],
            $this->userInfo['openid'],
            __METHOD__,
            0,
            RemarkUtil::remark(__FUNCTION__)
        );

        // 3.更新数据
        $consumerInfo = [
            'birth_date' => $baseInfo['birthDate'],
            'height' => $baseInfo['height'],
            'now_weight' => $baseInfo['nowWeight'],
            'born_weight' => $baseInfo['bornWeight'],
            'profession' => $baseInfo['profession'],
            'educational_level' => $baseInfo['educationalLevel'],
            'registration_number' => $baseInfo['registrationNumber'],
            'husband_birthday' => $baseInfo['husbandBirthday'],
            'husband_height' => $baseInfo['husbandHeight'],
            'husband_weight' => $baseInfo['husbandWeight'],
            'attending_group' => $baseInfo['attendingGroup']
        ];

        $weiXin = new Weixin();
        $weiXin->updateCommon('t_wx_consumer_info', ['id' => $consumerId], $consumerInfo);

        // 插入测评答案数据
        $answerCount = $weiXin->countCommon('t_pregnancy_screening_result', ['consumer_id' => $consumerId, 'is_delete' => 0]);
        if ($answerCount == 0) {
            $evaluationService->answer($consumerId, $questions, 2);
        } else {
            $weiXin->updateCommon('t_pregnancy_screening_result', ['consumer_id' => $consumerId, 'is_delete' => 0], ['is_delete' => 1]);
            $evaluationService->answer($consumerId, $questions, 2);
        }

        // 问卷中的当前体重当作当天记体重的值
        $weightService->day($consumer, date('Y-m-d'), $baseInfo['nowWeight']);

        self::returnMsg(200, [], '测评成功');
    }
}