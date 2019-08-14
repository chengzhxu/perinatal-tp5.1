<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    EvaluationController.php
 * @author      rule.huang <rule.huang@doctopia.com.cn>
 * @datetime    2019/7/24 17:05
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\doctor\controller\v1;

use app\common\model\WxConsumerInfoModel;
use app\common\repo\ConsumerPregnancyWeightRepo;
use app\common\service\WeightService;
use app\doctor\model\WxDoctorInfoModel;
use app\doctor\repo\AnswerRepo;
use app\doctor\repo\WxConsumerInfoRepo;
use app\doctor\service\EvaluationService;
use app\doctor\validate\ConsumerInfoValidate;
use app\utils\CalculatUtil;
use app\utils\Constant;
use app\utils\Error;
use app\utils\Send;
use think\exception\DbException;
use think\facade\Config;
use think\Request;

/**
 * Class EvaluationController
 *
 * @datetime    2019/7/24 17:05
 * @description : 测评记录
 * @package     app\v1\controller
 */
class EvaluationController extends UserInfoController
{

    use Send;

    /**
     * 测评
     *
     * @author   Dylan
     * @datetime 2019-08-14 14:46
     *
     * @param $consumerId
     * @throws DbException
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     */
    public function index($consumerId)
    {

        // 1.获取孕妇基本信息
        $consumer = WxConsumerInfoRepo::getConsumerBy($consumerId);
        if (empty($consumer) || empty($consumer->is_evaluation)) {
            self::returnMsg(5601);
        }

        $baseInfo = [
            'height' => $consumer['height'],
            'pregnancyWeight' => $consumer['pregnancy_weight'],
            'nowWeight' => $consumer['now_weight'],
            'lastMenstrual' => $consumer['last_menstrual'],
            'registrationNumber' => $consumer['registration_number'],
            'profession' => $consumer['profession'],
            'birthDate' => $consumer['birth_date'],
            'educationalLevel' => $consumer['educational_level'],
            'bmi' => $consumer['bmi'],
        ];

        // 2.获取答案列表
        $questions = AnswerRepo::getConsumerAnswers($consumerId);

        $data = [
            'baseInfo' => $baseInfo,
            'questionList' => $questions
        ];

        self::returnMsg(200, $data);
    }


    /**
     * 方法描述
     *
     * @author   Dylan
     * @datetime 2019-08-14 15:37
     *
     * @param  Request  $request
     * @param  EvaluationService  $evaluationService
     * @param $consumerId
     * @throws DbException
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     */
    public function form(Request $request, EvaluationService $evaluationService, $consumerId)
    {
        // 1.获取孕妇基本信息
        $consumer = WxConsumerInfoRepo::getConsumerBy($consumerId);
        if (empty($consumer) || empty($consumer->is_evaluation)) {
            self::returnMsg(5601);
        }

        $params = $request->param();

        $baseInfo = $params['baseInfo'];
        $questions = $params['questionList'];

        // 1.参数校验
        $validate = new ConsumerInfoValidate();
        if (!$validate->scene('evaluation')->check($baseInfo)) {
            self::returnMsg(4400, [], $validate->getError());
        }

        // 2.更新孕妇端
        $baseInfo['registration_number'] = $params['registrationNumber'];
        $baseInfo['birth_date'] = $params['birthDate'];
        $baseInfo['gestational_week'] = $params['gestationalWeek'];
        $baseInfo['last_menstrual'] = $params['lastMenstrual'];
        $baseInfo['educational_level'] = $params['educationalLevel'];
        $baseInfo['household_income'] = $params['householdIncome'];
        $baseInfo['height'] = $params['height'];
        $baseInfo['pregnancy_weight'] = $params['pregnancyWeight'];
        $baseInfo['now_weight'] = $params['nowWeight'];

        WxConsumerInfoRepo::updateBaseInfo($consumer, $baseInfo);

        // 3.更新下孕妇基本信息BMI, 体重曲线（孕周）

        // 4.更新答案\更新答案日志
        $evaluationService->updateAnswers($consumer, $this->userInfo['id'], $questions);

        // 5.更新疾病组


        self::returnMsg(200);
    }

    /**
     * 方法描述 : 查询测评问卷
     *
     *
     * @param $consumerId : 妈妈id
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws DbException
     * @author   rule
     * @datetime 2019/7/31 14:32
     */
    public function question1($consumerId)
    {
        $map = [];
        // 判断请求的方式
        if (request()->isGet()) {
            $wxConsumerInfoModel = new WxConsumerInfoModel();
            // 基础信息
            $result = $wxConsumerInfoModel->question($consumerId);
            //妈妈问卷信息
            $question = $wxConsumerInfoModel->questionByConsumerId($consumerId);

            $map['baseInfo'] = $result;
            $map['questionlist'] = $question;

            self::returnMsg(200, $map);
        } else {

            self::returnMsg(400);
        }
    }

    /**
     *  方法描述 : 测评信息测试
     *  根据体重/身高计算曲线数据
     *  并生成测试报告案例
     *
     * @param Request $request : 请求参数
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws DbException
     * @throws \think\Exception
     * @author   rule
     * @datetime 2019/7/31 14:34
     */
    public function edit(Request $request)
    {
        //更新数后检查 孕前体重和身高是否变化，相同 不处理 曲线数据 , 不同原有的数据
        if ($request->isPost() || $request->isPut()) {
            if ($request->contentType() !== 'application/json') {
                self::returnMsg(406, ' The Content-Type is not app/json');
            }
            // 获取json数据转数组
            $input = json_decode($request->getContent(), true);
            $validate = new ConsumerInfoValidate();
            // 校验 不合法添加信息
            if (!$validate->scene('editPregnancyWeightCurve')->check($input)) {

                self::returnMsg(4400, [], $validate->getError());
            } else {

                $param['registration_number'] = $input['registrationNumber'];
//                $param['birth_date'] = $input['birthDate'];
//                $param['gestational_week'] = $input['gestationalWeek'];
//                $param['last_menstrual'] = $input['lastMenstrual'];
//                $param['educational_level'] = $input['educationalLevel'];
//                $param['household_income'] = $input['householdIncome'];
//                $param['height'] = $input['height'];
//                $param['pregnancy_weight'] = $input['pregnancyWeight'];
//                $param['now_weight'] = $input['nowWeight'];
//                $param['rel_doctor_id'] = $input['doctorId'];

                $consumerId = $input['consumerId'];

                $result = model('WxConsumerInfoModel')->updateConsumer($param, $consumerId);
                if ($result == 1) {
                    // 查询妈妈信息
                    $result = db('t_wx_consumer_info')
                        ->where('id', $consumerId)
                        ->where('is_delete = 0')
                        ->find();

                    //更新曲线数 新增曲线数据
                    if ($result['height'] != $input['height'] || $result['height'] != $input['pregnancyWeight']) {
                        $wxConsumerInfoModel = new WxConsumerInfoModel();
                        $wxConsumerInfoModel->updatePregnancyWeightCurve($consumerId);

                        $wxConsumerInfoModel->insertAllPregnancyWeightCurve(
                            self::dealPregnancyWeightCurve(
                                $consumerId,
                                $input['height'],
                                $input['pregnancyWeight'],
                                $input['doctorId']
                            )
                        );
                    }

                    self::returnMsg(200, [], '更新测评问卷成功');
                } else {

                    self::returnMsg(999, [], "更新测评问卷失败");
                }
            }

        } else {

            self::returnMsg(405, Error::message(405));
        }
    }

    /**
     * 方法描述
     *
     * @param $bmi : 测试
     * @author   rule
     * @datetime 2019/7/31 16:13
     *
     */
    public function getBmi($bmi)
    {

        $resut = CalculatUtil::curve($bmi);

        self::returnMsg(200, $resut);
    }

    /**
     * 方法描述 : 孕妈曲线数据
     *
     * @param $consumerId : 消费者id
     * @param $height     : 身高
     * @param $weight     : 高度
     * @param $docId      : 医生id
     * @return array : 返回数组
     * @author   rule
     * @datetime 2019/7/31 17:47
     *
     */
    private function dealPregnancyWeightCurve($consumerId, $height, $weight, $docId)
    {
        $bmi = CalculatUtil::bmi($height, $weight);
        $data = CalculatUtil::curve($bmi);
        foreach ($data as $key => $value) {
            $result[] = [
                'gestation_age'      => $value['week'],
                'weight_low_limit'   => $value['lowestweight'],
                'weight_upper_limit' => $value['highestweight'],
                'consumer_id'        => $consumerId,
                'doc_id'             => $docId,
            ];
        }

        return $result;
    }


    /**
     * 方法描述 : 读取json 测试
     *
     * @return mixed
     * @author   rule
     * @datetime 2019/8/2 12:00
     *
     */
    public function json()
    {
        $json_string = file_get_contents(config('view_replace_str')['__STATIC__'].'/json/evaluation.json');

        self::returnMsg(200, [], $json_string);
    }


    /**
     * 方法描述 : 修改问卷
     * bmi后台计算  孕周后台计算
     * 身高体重变化 曲线重新生成
     *
     * @param Request $request : 请求参数
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws DbException
     * @author   rule
     * @datetime 2019/8/5 13:47
     */
    public function editQuestion(Request $request)
    {
        // 入参信息
        $data = $request->param();
        // 问题列表
        $questionList = $data['questionList'];
        // 基础信息
        $baseInfo = $data['baseInfo'];

        $validate = new ConsumerInfoValidate();
        // 校验信息
        if (!$validate->scene("editPregnancyWeightCurve")->check($baseInfo)) {

            self::returnMsg(4400, [], $validate->getError());
        }

        // 数据库model
        $dataWxConsumerInfo = WxConsumerInfoModel::where(
            [
                "id"        => $baseInfo["consumerId"],
                "is_delete" => 0,
            ]
        )->find();

        //孕前身高，孕前体重 是否不同
        $bmi = CalculatUtil::bmi($baseInfo['nowWeight'], $baseInfo['height']);
        $gestationalWeek = CalculatUtil::gestationalWeek($baseInfo['lastMenstrual']);

        $baseInfo['gestational_week'] = $gestationalWeek;
        $baseInfo['bmi'] = $bmi;

        $wxConsumerInfoModel = new WxConsumerInfoModel();

        //更新基础信息
        $wxConsumerInfoModel->updateQuestion($baseInfo);
        //妈妈问卷信息
        $question = $wxConsumerInfoModel->questionByConsumerId($baseInfo['consumerId']);

        //问题列表信息
        $answerList = self::checkAnswerChange($question, $questionList);
        if (empty($answerList)) {

            //插入新数据
            $wxConsumerInfoModel->insertAllAnswerLog($answerList);
        }

        // 曲线是否重新生成
        if ($dataWxConsumerInfo['pregnancy_weight'] != $baseInfo['pregnancyWeight'
            || $dataWxConsumerInfo['pregnancy_weight'] != $baseInfo['height']]
        ) {
            // 更新原始曲线数据为1
            WxConsumerInfoModel::update(['op_status' => 1])->where(
                [
                    "consumer_id" => $baseInfo["consumerId"],
                    "is_delete"   => 0,
                ]
            );
            //新增新的曲线数据更新至库里
            $wxConsumerInfoModel->insertAllPregnancyWeightCurve(
                self::dealPregnancyWeightCurve(
                    $baseInfo["consumerId"],
                    $baseInfo['height'],
                    $baseInfo['pregnancyWeight'],
                    $baseInfo['doctorId']
                )
            );
        }

        // 分组信息  暂缺分组标签，更新基础用户信息
        // TODO 测评完提示用户信息


        self::returnMsg(200, [], $gestationalWeek);

    }

    /**
     * 方法描述 : 检查问题答案变更结果
     *
     * @param $questionlist     : 页面数据
     * @param $dataquestionlist : 数据库已有数据
     * @param $consumerId       ： 妈妈id
     * @param $doctorId         : 医生id
     * @return array : 返回结果数组
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws DbException
     * @author   rule
     * @datetime 2019/8/5 18:54
     */
    private function checkAnswerChange($questionlist, $dataquestionlist, $consumerId, $doctorId)
    {
        // 医生名称
        $doctorInfo = WxDoctorInfoModel::where(
            [
                'consumer_id'   => $consumerId,
                'is_delete'     => 0,
                'verify_status' => 3,
                'use_status'    => 0,
            ]
        )->find();

        $operateRemark = sprintf('医生%s修改测评信息，医生id:%s', $doctorInfo['real_name'], $doctorId);
        $result[] = [];
        // 比较
        for ($i = 0; $i < count($questionlist); $i++) {
            for ($j = 0; $j < count($dataquestionlist); $j++) {
                if (($questionlist[$i]['questionCode'] == $dataquestionlist[$j]['questionCode'])
                    && $questionlist[$i]['answer'] != $dataquestionlist[$j]['answer']
                ) {
                    $result[] = [
                        'consumer_id'    => $consumerId,
                        'doctor_id'      => $doctorId,
                        'question_code'  => $questionlist[$i]['questionCode'],
                        'answer'         => $questionlist[$i]['answer'],
                        'answer_old'     => $questionlist[$i]['answer_old'],
                        'operate_remark' => $operateRemark,
                    ];
                }
            }
        }

        return $result;
    }

    /**
     * 方法描述 检查分组
     * -- 高危险组
     * 肥胖        bmi > 28
     * 多囊卵巢综合症    19
     * 前次GDM史         31
     * 高脂血症          13
     * 高血压            12
     * 多胎              39
     * 妊娠 糖尿病       31
     * -- 疾病组
     * 糖尿病            11   如果含有11 疾病组

     *  [19, 31,13,12,39]
     *  [11] 疾病组
     * @author   rule
     * @datetime 2019/8/6 11:48
     *
     */
    private function checkGroup() {

    }

    /**
     * 方法描述 : 妈妈体重曲线
     *
     * @author   rule
     * @datetime 2019/8/2 17:19
     * @param $consumerId  : 妈妈id
     * @param  WeightService  $weightService
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws DbException
     */
    public function weightCurve(WeightService $weightService, $consumerId)
    {
        $map = [];

        $result = ConsumerPregnancyWeightRepo::weightCurve($consumerId);
        if (empty($result)) {

            self::returnMsg(444);
        }
        $couveweight = ConsumerPregnancyWeightRepo::lastCurveWight($consumerId);
        $resultarray = $weightService->dealweightcurve($couveweight['bmi'], $couveweight['gestationAge'], $couveweight['weightChange']);

        $map['message'] = $resultarray;
        $map['weightCurve'] = $result;

        self::returnMsg(200, $map);
    }



    /**
     * 方法描述 : 当前其中提示语信息
     *  不同BMI对应的增重显示
     *   孕前BMI（kg/m2）        孕中晚期的体重增长率(kg/周）        总体体重增长范围（kg）
     *   体重不足   <18.5                 0.44-0.58                       12.5-18
     *    标准体重  18.5-24.9             0.35-0.50                       11.5-16
     *    超重    25.0-29.9               0.23-0.33                       7-11.5
     *    肥胖    ≥30.0                  0.17-0.27                        5-9
     *
     * @param $bmi : 身体质量指数
     * @param $gestationAge : 孕周
     * @param $weightChange : 改变值
     * @return array
     * @author   rule
     * @datetime 2019/8/3 12:41
     *
     */
    private function dealweightcurve($bmi, $gestationAge, $weightChange)
    {
        $resultArray = array();
        // 孕早期
        if ($gestationAge < Constant::EARLY_PREGNANCY) {
            //非肥胖
            if ($bmi < Constant::MAX_BIM) {
                //增长过多
                if ($weightChange > Constant::WEIGHT_UPPER) {
                    $resultArray[0] = Config::get('corveweight.early.non_obese.overweight.key1');
                    $resultArray[1] = Config::get('corveweight.early.non_obese.overweight.key2');
                    $resultArray[2] = Config::get('corveweight.early.non_obese.overweight.key3');
                } elseif ($weightChange < Constant::WEIGHT_LIMIT) {
                    $resultArray[0] = Config::get('corveweight.early.non_obese.little.key1');
                    $resultArray[1] = Config::get('corveweight.early.non_obese.little.key2');
                    $resultArray[2] = Config::get('corveweight.early.non_obese.little.key3');
                } else {
                    $resultArray[0] = Config::get('corveweight.early.non_obese.reasonable.key1');
                    $resultArray[1] = Config::get('corveweight.early.non_obese.reasonable.key2');
                    $resultArray[2] = Config::get('corveweight.early.non_obese.reasonable.key3');
                }
            } else {
                if ($weightChange > Constant::WEIGHT_UPPER) {
                    $resultArray[0] = Config::get('corveweight.early.obese.overweight.key1');
                    $resultArray[1] = Config::get('corveweight.early.obese.overweight.key2');
                    $resultArray[2] = Config::get('corveweight.early.obese.overweight.key3');
                } else {
                    $resultArray[0] = Config::get('corveweight.early.obese.reasonable.key1');
                }
            }
        } else {
            if ($gestationAge >= Constant::EARLY_PREGNANCY && $gestationAge < 29) {
                $str = "中";
            } else {
                $str = "晚";
            }
            // 0.44-0.58
            if ($bmi < Constant::LIMIT_BIM) {
                if ($weightChange > 0.58) {
                    $resultArray[0] = str_replace('midnight', $str, Config::get('corveweight.late.conmmon.overweight.key1'));
                    $resultArray[1] = str_replace(['midnight', 'interval', 'increase'], [$str, '0.44-0.58', '12.5-18'], Config::get('corveweight.late.conmmon.overweight.key2'));
                    $resultArray[2] = Config::get('corveweight.late.conmmon.overweight.key3');
                } else {
                    if ($weightChange < 0.44) {
                        $resultArray[0] = str_replace('midnight', $str, Config::get('corveweight.late.conmmon.little.key1'));
                        $resultArray[1] = str_replace(['midnight', 'interval', 'increase'], [$str, '0.44-0.58', '12.5-18'], Config::get('corveweight.late.conmmon.little.key2'));
                        $resultArray[2] = Config::get('corveweight.late.conmmon.little.key3');
                    } else {
                        $resultArray[0] = str_replace('midnight', $str, Config::get('corveweight.late.conmmon.reasonable.key1'));
                        $resultArray[1] = str_replace(['midnight', 'interval', 'increase'], [$str, '0.44-0.58', '12.5-18'], Config::get('corveweight.late.conmmon.reasonable.key2'));
                        $resultArray[2] = Config::get('corveweight.late.conmmon.reasonable.key3');
                    }
                }
                //0.17-0.27
            } else {
                if ($bmi > Constant::MAX_BIM) {
                    if ($weightChange > 0.27) {
                        $resultArray[0] = str_replace('midnight', $str, Config::get('corveweight.late.conmmon.overweight.key1'));
                        $resultArray[1] = str_replace(['midnight', 'interval', 'increase'], [$str, '0.17-0.27', '5-9'], Config::get('corveweight.late.conmmon.overweight.key2'));
                        $resultArray[2] = Config::get('corveweight.late.conmmon.overweight.key3');
                    } else {
                        if ($weightChange < 0.17) {
                            $resultArray[0] = str_replace('midnight', $str, Config::get('corveweight.late.conmmon.little.key1'));
                            $resultArray[1] = str_replace(['midnight', 'interval', 'increase'], [$str, '0.17-0.27', '5-9'], Config::get('corveweight.late.conmmon.little.key2'));
                            $resultArray[2] = Config::get('corveweight.late.conmmon.little.key3');
                        } else {
                            $resultArray[0] = str_replace('midnight', $str, Config::get('corveweight.late.conmmon.reasonable.key1'));
                            $resultArray[1] = str_replace(['midnight', 'interval', 'increase'], [$str, '0.17-0.27', '5-9'], Config::get('corveweight.late.conmmon.reasonable.key2'));
                            $resultArray[2] = Config::get('corveweight.late.conmmon.reasonable.key3');
                        }
                    }
                    //0.35-0.50
                } else {
                    if ($bmi <= Constant::LIMIT_BIM && $bmi <= 24.9) {
                        if ($weightChange > 0.50) {
                            $resultArray[0] = str_replace('midnight', $str, Config::get('corveweight.late.conmmon.overweight.key1'));
                            $resultArray[1] = str_replace(['midnight', 'interval', 'increase'], [$str, '0.35-0.50', '11.5-16'], Config::get('corveweight.late.conmmon.overweight.key2'));
                            $resultArray[2] = Config::get('corveweight.late.conmmon.overweight.key3');
                        } else {
                            if ($weightChange < 0.35) {
                                $resultArray[0] = str_replace('midnight', $str, Config::get('corveweight.late.conmmon.little.key1'));
                                $resultArray[1] = str_replace(['midnight', 'interval', 'increase'], [$str, '0.35-0.50', '11.5-16'], Config::get('corveweight.late.conmmon.little.key2'));
                                $resultArray[2] = Config::get('corveweight.late.conmmon.little.key3');
                            } else {
                                $resultArray[0] = str_replace('midnight', $str, Config::get('corveweight.late.conmmon.reasonable.key1'));
                                $resultArray[1] = str_replace(['midnight', 'interval', 'increase'], [$str, '0.35-0.50', '11.5-16'], Config::get('corveweight.late.conmmon.reasonable.key2'));
                                $resultArray[2] = Config::get('corveweight.late.conmmon.reasonable.key3');
                            }
                        }
                        //0.23-0.33
                    } else {
                        if (25 <= $bmi && $bmi <= 29.9) {
                            if ($weightChange > 0.50) {
                                $resultArray[0] = str_replace('midnight', $str, Config::get('corveweight.late.conmmon.overweight.key1'));
                                $resultArray[1] = str_replace(['midnight', 'interval', 'increase'], [$str, '0.23-0.33', '7-11.5'], Config::get('corveweight.late.conmmon.overweight.key2'));
                                $resultArray[2] = Config::get('corveweight.late.conmmon.overweight.key3');
                            } else {
                                if ($weightChange < 0.35) {
                                    $resultArray[0] = str_replace('midnight', $str, Config::get('corveweight.late.conmmon.little.key1'));
                                    $resultArray[1] = str_replace(['midnight', 'interval', 'increase'], [$str, '0.23-0.33', '7-11.5'], Config::get('corveweight.late.conmmon.little.key2'));
                                    $resultArray[2] = Config::get('corveweight.late.conmmon.little.key3');
                                } else {
                                    $resultArray[0] = str_replace('midnight', $str, Config::get('corveweight.late.conmmon.reasonable.key1'));
                                    $resultArray[1] = str_replace(['midnight', 'interval', 'increase'], [$str, '0.23-0.33', '7-11.5'], Config::get('corveweight.late.conmmon.reasonable.key2'));
                                    $resultArray[2] = Config::get('corveweight.late.conmmon.reasonable.key3');
                                }
                            }
                        }
                    }
                }
            }
        }

        return $resultArray;
    }

}