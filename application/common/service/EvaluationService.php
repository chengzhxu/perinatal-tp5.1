<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    EvaluationService.php
 * @author      Dylan.Zhou <Dylan.Zhou@doctopia.com.cn>
 * @datetime    2019-08-14 14:20
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\common\service;

use app\common\model\AnswerModel;
use app\common\model\LogGroupModel;
use app\common\model\PregnancyScreeningResultModel;
use app\common\model\RiskScreeningAnswerModel;
use app\common\model\Weixin;
use app\common\model\WxConsumerInfoModel;
use app\common\model\WxUserInfoModel;
use app\common\repo\ConsumerEvaluationResultRepo;
use app\common\repo\ConsumerIllnessRepo;
use app\common\repo\LogGroupRepo;
use app\utils\Constant;
use think\facade\Cache;

class EvaluationService
{

    private $userType = NULL;

    public static function getConstants()
    {
        $groupLabels = WxConsumerInfoModel::GROUP_LABELS;

        $illnessLabels = [];
        foreach ($groupLabels as $groupLabel => $groupLabelName) {
            switch ($groupLabel) {
                case WxConsumerInfoModel::LOW_RISK_GROUP:
                    $illnessLabels[$groupLabel] = [];
                    break;
                case WxConsumerInfoModel::OTHER_DISEASE_GROUP:
                    $illnessLabels[$groupLabel] = [
                        'high_blood_pressure' => '高血压',
                        'hyperlipidemia'      => '高脂血症',
                    ];
                    break;
                case WxConsumerInfoModel::HIGH_RISK_GROUP:
                    $illnessLabels[$groupLabel] = [
                        'fat'                       => 'BMI>=28(属于肥胖)',
                        'advanced_age'              => '年龄>=35岁',
                        'less_age'                  => '年龄<=18岁',
                        'polycystic_ovary_syndrome' => '多囊卵巢综合症PCOS',
                        'hyperuricemia'             => '高尿酸血症',
                        'hepatitis_b'               => '乙肝表面抗原阳性HBsAg(+)',
                        'over_hemoglobin'           => '血红蛋白大于130g/L',
                        'vvc'                       => '反复外阴阴道假丝酵母念菌病(VVC)(两次及以上)',
                        'history_gdm'               => '妊娠糖尿病史',
                        'giant_birth_history'       => '巨大儿分娩史',
                        'multiplets'                => '本次怀孕多胎',
                    ];
                    break;
                case WxConsumerInfoModel::DISEASE_GROUP:
                    $illnessLabels[$groupLabel] = [
                        'diabetes' => '糖尿病',
                    ];
                    break;
                default:
                    $illnessLabels = [];
            }
        }

        return $illnessLabels;

    }

    public function init($userType)
    {
        $this->userType = $userType;

        return $this;
    }


    /**
     * 获取高危筛查问题信息
     */
    public function getRiskQuestionList(array $params)
    {
        try {
            $where = ['is_delete' => 0];
            if ( !empty($params['questionGroup'])) $where['question_group'] = $params['questionGroup'];
            $field       = 'question_code questionCode, question_name questionName, parent_code parentCode, 
            question_type questionType, question_group questionGroup, sort, extension, is_must isMust';
            $questionRes = (new Weixin())->queryCommonsOrder('t_question', $where, $field, 'sort');

            $result = $this->questionToTree($questionRes);

            return ['code' => 200, 'msg' => '', 'data' => ['questionList' => $result]];
        } catch (\Exception $e) {
            return ['code' => $e->getCode(), 'msg' => $e->getMessage()];
        }
    }


    public function questionToTree($result, $parentCode = 0)
    {
        $tree = [];
        foreach ($result as $key => $value) {
            $questionGroup = $this->tranceQuestionGroup($value['questionGroup']);

            if ($questionGroup) {
                if ($value['parentCode'] == $parentCode) {
                    $child = $this->questionToTree($result, $value['questionCode']);
                    //过滤掉空的数组
                    if ($child) $value['options'] = $child;

                    if ($parentCode == 0) {
                        $tree[$questionGroup][] = $value;
                    } else {
                        $tree[] = $value;
                    }
                }
            }

        }

        return $tree;
    }

    private function tranceQuestionGroup($questionGroup)
    {
        switch ($questionGroup) {
            case 1:
                return 'pastMedical';                   //既往史
            case 2:
                return 'familyDisease';                 //家族病史
            case 3:
                return 'previousBirth';                 //既往分娩时
            case 4:
                return 'pregnancy';                     //本次妊娠
            case 5:
                return 'higherRisk';                    //高危风险
        }

        return '';
    }


    /**
     * 插入答案
     *
     * @param int $consumerId
     * @param array $data
     * @return bool
     * @author   Dylan
     * @datetime 2019-08-03 18:05
     */
    public function answer($consumerId, $data, $flag = 0, $birthId = '')
    {
        if (empty($consumerId)) return FALSE;

        if (empty($data)) return FALSE;
        if ( !is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumerId);

        $list = [];
        foreach ($data as $item) {
            $list[] = [
                'consumer_id'   => $consumerId,
                'question_code' => $item['questionCode'],
                'answer'        => $item['answer'],
                'delivery_id'   => $birthId
            ];
        }

        if ($flag == 1) {
            $model = new RiskScreeningAnswerModel();
        } else if ($flag == 2) {
            $model = new PregnancyScreeningResultModel();
        } else {
            $model = new AnswerModel;
        }

        try {
            $model->saveAll($list);
        } catch (\Exception $e) {
            return FALSE;
        }

        return TRUE;

    }


    /**
     * 获得孕妇端疾病标签
     *
     * @param WxConsumerInfoModel $consumer
     * @param $questionList
     * @param $bmi
     * @param $age
     * @return array
     * @author   Dylan
     * @datetime 2019-08-16 17:08
     *
     */
    public function getGroupLabel(WxConsumerInfoModel $consumer, $questionList, $bmi, $age)
    {
// 11 糖尿病

// $bmi >= 28
// $age >= 35
// 19 多囊卵巢综合症PCOS 1
// 31 妊娠糖尿病  1
// 28 是否有巨大儿分娩（大于4kg或8斤） 1
// 41 请选择此次妊娠胎数 >1

// 12 高血压
// 13 高血脂症

        $bmi = intval($bmi);

        $groupItem = WxConsumerInfoModel::LOW_RISK_GROUP;

        $questions = [];
        foreach ($questionList as $question) {
            $questions[$question['questionCode']] = $question['answer'];
        }

        $illnesses = [];
        $feature   = [];
        if (isset($questions[11]) && $questions[11] == 1) {

            $groupItem = WxConsumerInfoModel::DISEASE_GROUP;

        } else if ($bmi >= 28 || $age >= 35
            || (isset($questions[19]) && $questions[19] == 1)
            || (isset($questions[31]) && $questions[31] == 1)
            || (isset($questions[28]) && $questions[28] == 1)
            || (isset($questions[4102]) && $questions[4102] == 1)
            || (isset($questions[4103]) && $questions[4103] == 1)) {

            $groupItem = WxConsumerInfoModel::HIGH_RISK_GROUP;

        } else if ((isset($questions[12]) && $questions[12] == 1)
            || (isset($questions[13]) && $questions[13] == 1)) {

            $groupItem = WxConsumerInfoModel::OTHER_DISEASE_GROUP;

        }

        if ((isset($questions[11]) && $questions[11] == 1)) {
            $illnesses[] = 'diabetes';
            if ($groupItem == WxConsumerInfoModel::DISEASE_GROUP) {
                array_push($feature, 'diabetes');
            }
        }

        if ($bmi >= 28) {
            $illnesses[] = 'fat';
            if ($groupItem == WxConsumerInfoModel::HIGH_RISK_GROUP) {
                array_push($feature, 'fat');
            }
        }
        if ($age >= 35) {
            $illnesses[] = 'advanced_age';
            if ($groupItem == WxConsumerInfoModel::HIGH_RISK_GROUP) {
                array_push($feature, 'advanced_age');
            }
        }
        if ($age <= 18) {
            $illnesses[] = 'less_age';
            if ($groupItem == WxConsumerInfoModel::HIGH_RISK_GROUP) {
                array_push($feature, 'less_age');
            }
        }
        if (isset($questions[19]) && $questions[19] == 1) {
            $illnesses[] = 'polycystic_ovary_syndrome';
            if ($groupItem == WxConsumerInfoModel::HIGH_RISK_GROUP) {
                array_push($feature, 'polycystic_ovary_syndrome');
            }
        }
        if (isset($questions[53]) && $questions[53] == 1) {
            $illnesses[] = 'hyperuricemia';
            if ($groupItem == WxConsumerInfoModel::HIGH_RISK_GROUP) {
                array_push($feature, 'hyperuricemia');
            }
        }
        if (isset($questions[17]) && $questions[17] == 1) {
            $illnesses[] = 'hepatitis_b';
            if ($groupItem == WxConsumerInfoModel::HIGH_RISK_GROUP) {
                array_push($feature, 'hepatitis_b');
            }
        }
        if (isset($questions[50]) && $questions[50] == 1) {
            $illnesses[] = 'over_hemoglobin';
            if ($groupItem == WxConsumerInfoModel::HIGH_RISK_GROUP) {
                array_push($feature, 'over_hemoglobin');
            }
        }
        if (isset($questions[16]) && $questions[16] == 1) {
            $illnesses[] = 'vvc';
            if ($groupItem == WxConsumerInfoModel::HIGH_RISK_GROUP) {
                array_push($feature, 'vvc');
            }
        }
        if (isset($questions[31]) && $questions[31] == 1) {
            $illnesses[] = 'history_gdm';
            if ($groupItem == WxConsumerInfoModel::HIGH_RISK_GROUP) {
                array_push($feature, 'history_gdm');
            }
        }
        if (isset($questions[28]) && $questions[28] == 1) {
            $illnesses[] = 'giant_birth_history';
            if ($groupItem == WxConsumerInfoModel::HIGH_RISK_GROUP) {
                array_push($feature, 'giant_birth_history');
            }
        }
        if ((isset($questions[4102]) && $questions[4102] == 1)
            || (isset($questions[4103]) && $questions[4103] == 1)) {
            $illnesses[] = 'multiplets';
            if ($groupItem == WxConsumerInfoModel::HIGH_RISK_GROUP) {
                array_push($feature, 'multiplets');
            }
        }

        if (isset($questions[12]) && $questions[12] == 1) {
            $illnesses[] = 'high_blood_pressure';
            if ($groupItem = WxConsumerInfoModel::OTHER_DISEASE_GROUP) {
                array_push($feature, 'high_blood_pressure');
            }
        }
        if (isset($questions[13]) && $questions[13] == 1) {
            $illnesses[] = 'hyperlipidemia';
            if ($groupItem = WxConsumerInfoModel::OTHER_DISEASE_GROUP) {
                array_push($feature, 'hyperlipidemia');
            }
        }

        $births = 0;
        // 更改本次妊娠胎数
        if (isset($questions[41])) {
            //(new Weixin())->updateCommon('t_wx_consumer_info', ['id' => $consumer->id], ['births' => $questions[41]]);
            $births = $consumer->births = $questions[41];
        }
        if (isset($questions[4101]) && $questions[4101] == 1) {
            $births = 1;
        } else if (isset($questions[4102]) && $questions[4102] == 1) {
            $births = 2;
        } else if (isset($questions[4103]) && $questions[4103] == 1) {
            $births = 3;
        }

        return [$groupItem, $illnesses, $feature, $births];
    }

    public function getRiskScreeningIllness(WxConsumerInfoModel $consumer, $questionList, $bmi, $age)
    {

        $groupItem = WxConsumerInfoModel::LOW_RISK_GROUP;

        $questions = [];
        foreach ($questionList as $question) {
            $questions[$question['questionCode']] = $question['answer'];
        }

        $illnesses = [];

        $feature = [];
        ($bmi >= 24) && ($illnesses['bmi'][] = '≥ 24') && (array_push($feature, 'bmigt'));
        ($bmi < 18.5) && ($illnesses['bmi'][] = '< 18.5') && (array_push($feature, 'ltbmi'));
        ($age >= 35) && ($illnesses['age'][] = '≥ 35') && (array_push($feature, 'advanced_age'));
        ($age <= 18) && ($illnesses['age'][] = '≤ 18') && (array_push($feature, 'less_age'));
        if (isset($questions[11]) && $questions[11] == 1) {
            $diabetesStr = '糖尿病';
            if (isset($questions[1101])) {
                switch ($questions[1101]) {
                    case 1:
                        $diabetesStr .= '(1型)';
                        break;
                    case 2:
                        $diabetesStr .= '(2型)';
                        break;
                    case 3:
                        $diabetesStr .= '(其他)';
                        break;
                }
            }
            $illnesses['medical_history'][] = $diabetesStr;
            array_push($feature, 'diabetes');
        }

//        (isset($questions[11]) && $questions[11] == 1) && ($illnesses['medical_history'][] = '糖尿病') && (array_push($feature, 'diabetes'));
        (isset($questions[12]) && $questions[12] == 1) && ($illnesses['medical_history'][] = '高血压') && (array_push($feature, 'high_blood_pressure'));
        (isset($questions[13]) && $questions[13] == 1) && ($illnesses['medical_history'][] = '高脂血症') && (array_push($feature, 'hyperlipidemia'));
        (isset($questions[18]) && $questions[18] == 1) && ($illnesses['medical_history'][] = '贫血') && (array_push($feature, 'anemia'));
        (isset($questions[14]) && $questions[14] == 1) && ($illnesses['medical_history'][] = '甲亢') && (array_push($feature, 'hyperthyroidism'));
        (isset($questions[15]) && $questions[15] == 1) && ($illnesses['medical_history'][] = '甲减') && (array_push($feature, 'hypothyroidism'));
        (isset($questions[19]) && $questions[19] == 1) && ($illnesses['medical_history'][] = 'PCOS') && (array_push($feature, 'polycystic_ovary_syndrome'));
        (isset($questions[53]) && $questions[53] == 1) && ($illnesses['medical_history'][] = '高尿酸血症') && (array_push($feature, 'hyperuricemia'));
        (isset($questions[16]) && $questions[16] == 1) && ($illnesses['medical_history'][] = '反复外阴阴道假丝酵母念菌病(VVC)(两次及以上)') && (array_push($feature, 'vvc'));
        (isset($questions[17]) && $questions[17] == 1) && ($illnesses['medical_history'][] = '乙肝表面抗原阳性HBsAg(+)') && (array_push($feature, 'hepatitis_b'));
        (isset($questions[50]) && $questions[50] == 1) && ($illnesses['medical_history'][] = '血红蛋白大于130g/L') && (array_push($feature, 'over_hemoglobin'));
        (isset($questions[2001]) && !empty($questions[2001])) && ($illnesses['medical_history'][] = $questions[2001]);

        if (isset($questions[21]) && $questions[21] == 1) {
//            (isset($questions[2101]) && $questions[2101] == 1) && $illnesses['pastFamilyHistory'][] = '父亲患有糖尿病';
//            (isset($questions[2102]) && $questions[2102] == 1) && $illnesses['pastFamilyHistory'][] = '母亲患有糖尿病';
//            (isset($questions[2103]) && $questions[2103] == 1) && $illnesses['pastFamilyHistory'][] = '兄弟姐妹糖尿病';
            $illnesses['pastFamilyHistory'][] = '糖尿病家族史';

//            if ((isset($questions[2101]) && $questions[2101] == 1) || (isset($questions[2102]) && $questions[2102] == 1) || (isset($questions[2103]) && $questions[2103] == 1)) {
//                array_push($feature, 'familial_diabetes');
//            }
            array_push($feature, 'familial_diabetes');
        }

        if (isset($questions[22]) && $questions[22] == 1) {
//            (isset($questions[2201]) && $questions[2201] == 1) && $illnesses['pastFamilyHistory'][] = '父亲患有高血压';
//            (isset($questions[2202]) && $questions[2202] == 1) && $illnesses['pastFamilyHistory'][] = '母亲患有高血压';
//            (isset($questions[2203]) && $questions[2203] == 1) && $illnesses['pastFamilyHistory'][] = '兄弟姐妹高血压';
            $illnesses['pastFamilyHistory'][] = '高血压家族史';
        }

        if (isset($questions[42]) && $questions[42] == 0) {           //非初次怀孕
            (isset($questions[31]) && $questions[31] == 1) && ($illnesses['previousBirthHistory'][] = 'GDM史') && (array_push($feature, 'history_gdm'));
            (isset($questions[33]) && $questions[33] == 1) && ($illnesses['previousBirthHistory'][] = '早产') && (array_push($feature, 'premature_delivery'));
            (isset($questions[32]) && $questions[32] == 1) && ($illnesses['previousBirthHistory'][] = '高血压史') && (array_push($feature, 'gestational_hypertension'));
            (isset($questions[28]) && $questions[28] == 1) && ($illnesses['previousBirthHistory'][] = '巨大儿分娩史') && (array_push($feature, 'giant_birth_history'));
            (isset($questions[29]) && $questions[29] == 1) && ($illnesses['previousBirthHistory'][] = '低出生体重儿分娩史') && (array_push($feature, 'low_weight_birth_history'));
            (isset($questions[30]) && $questions[30] == 1) && ($illnesses['previousBirthHistory'][] = '胎儿畸形分娩史');

            $abortionCount = 0;     //流产次数
            if (isset($questions[46])) $abortionCount += $questions[46];     //人工流产
            if (isset($questions[25])) $abortionCount += $questions[25];     //自然流产
            if ($abortionCount >= 3) $illnesses['previousBirthHistory'][] = '流产≥3次';
            (isset($questions[51]) && $questions[51] >= 1) && ($illnesses['previousBirthHistory'][] = '早产') && (array_push($feature, 'premature_delivery'));
            (isset($questions[56]) && $questions[56] == 1) && ($illnesses['previousBirthHistory'][] = '既往妊娠并发症');
            if (isset($questions[57])) {
//                if (isset($questions[5701]) && $questions[5701] == 1) {
//                    $illnesses['previousBirthHistory'][] = '剖宫产＜24个月';
//                } else if ($questions[57] == 1) {
//                    $illnesses['previousBirthHistory'][] = '剖宫产史';
//                }
                (isset($questions[5702]) && $questions[5702] == 1) && ($illnesses['previousBirthHistory'][] = '顺产＜6个月');
            }
            (isset($questions[5202]) && $questions[5202] == 2) && ($illnesses['previousBirthHistory'][] = '产钳助产史');
        }

        if (isset($questions[4102]) && $questions[4102] == 1) {
            $illnesses['pregnancy'][] = '双胎妊娠';
            array_push($feature, 'gemellary_pregnancy');
        }

        if (isset($questions[4103]) && $questions[4103] == 1) {
            $illnesses['pregnancy'][] = '三胎及以上';
            array_push($feature, 'triplet_pregnancy');
        }

        if (isset($questions[4104]) && $questions[4104] == 1) {
            $illnesses['pregnancy'][] = 'IVF';
            array_push($feature, 'ivf');
        }

        if (isset($questions[4105]) && $questions[4105] == 1) {
            $illnesses['pregnancy'][] = '孕早期保胎';
            array_push($feature, 'early_pregnancy_preservation');
        }

        if (isset($questions[4106]) && $questions[4106] == 1) {
            $illnesses['pregnancy'][] = '贫血';
            array_push($feature, 'anemia_pregnancy');
        }

        if ( !empty($illnesses)) {
            $groupItem = Constant::HIGH_RISK_GROUP;
        }

        return [$groupItem, $illnesses, $feature];
    }

    /**
     * 获得用户疾病标签
     *
     * @param WxConsumerInfoModel $consumer
     * @param bool $withGroupLabel
     * @return array
     * @author   Dylan
     * @datetime 2019/9/19 20:40
     *
     */
    public function getIllnessLabels($consumerId, $groupLabel, $birthId = '')
    {
        $illnessLabels = ConsumerIllnessRepo::getIllnessLabel($consumerId, $birthId);

        $constants = self::getConstants();

        $groupLabels = !empty($constants[$groupLabel]) ? $constants[$groupLabel] : [];
        foreach ($groupLabels as $key => $value) {
            if ( !in_array($key, $illnessLabels)) {
                unset($groupLabels[$key]);
            }
        }

        return $groupLabels;
    }

    /**
     * 获取疾病标签string
     *
     * @param WxConsumerInfoModel $consumer
     * @param bool $withGroupLabel
     * @return string
     * @author   Dylan
     * @datetime 2019/11/15 17:14
     *
     */
    public function getIllnessLabelString(WxConsumerInfoModel $consumer, $withGroupLabel = TRUE, $birthId = '')
    {
        $groupLabel    = $consumer->group_label;
        $illnessLabels = $this->getIllnessLabels($consumer->id, $groupLabel, $birthId);

        switch ($groupLabel) {
            case WxConsumerInfoModel::LOW_RISK_GROUP:
                $illnessLabelString = '无糖尿病史，无妊娠糖尿病的高危因素';
                break;
            case WxConsumerInfoModel::OTHER_DISEASE_GROUP:
                $illnessLabelString = empty($illnessLabels) ? '手动转组' : '患有<br />' . join('和', $illnessLabels);
                break;
            case WxConsumerInfoModel::HIGH_RISK_GROUP:
                $illnessLabelString = empty($illnessLabels) ? '手动转组' : '存在以下因素<br />• ' . join('<br />• ', $illnessLabels);
                break;
            case WxConsumerInfoModel::DISEASE_GROUP:
                $illnessLabelString = '有糖尿病史';
                break;
            default:
                $illnessLabelString = '';
        }

        return $illnessLabelString;
    }


    /**
     * 疾病标签
     *
     * @param WxConsumerInfoModel $consumer
     * @param array $illnesses
     * @return bool|\think\Collection
     * @throws \think\Exception
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     * @throws \think\exception\PDOException
     * @author   Dylan
     * @datetime 2019-08-17 17:13
     *
     */
    public function doIllness(WxConsumerInfoModel $consumer, $illnesses = [], $birthId = '')
    {
        ConsumerIllnessRepo::deleteIllness($consumer->id);

        if ( !is_numeric($birthId)) $birthId = findConsumerLastDeliveryId($consumer->id);
        $data = [];
        foreach ($illnesses as $illness) {
            $data[] = [
                'consumer_id'   => $consumer->id,
                'illness_label' => $illness,
                'delivery_id'   => $birthId
            ];
        }

        return ConsumerIllnessRepo::addIllness($consumer->id, $data);
    }


    /**
     * 获得测评结果总结语
     *
     * @param WxConsumerInfoModel $consumer
     * @param bool $isAlter
     * @param bool $originalGroupLabel
     * @return array|string
     * @author   Dylan
     * @datetime 2019-08-19 20:42
     *
     */
    public function getSuggestion(WxConsumerInfoModel $consumer, $isAlter = FALSE, $originalGroupLabel = FALSE)
    {
        $consumerId = $consumer->id;

        $txt     = '';
        $keyword = [];
        if ($originalGroupLabel) {
            if ($consumer->group_label === WxConsumerInfoModel::DISEASE_GROUP) {
                $keyword = ['疾病组'];
                $txt     = '亲爱的孕妈妈，由于您的血糖超过诊断标准，您被转入疾病组。
妊娠糖尿病对孕妈妈和宝宝可能造成多种近、远期的不良影响：
• 孕妈妈：增加早产、子痫前期、剖宫产和肩难产等高危妊娠的风险，以及远期患2型糖尿病的风险；
• 宝宝：增加发生新生儿低血糖的风险，同时未来成年期发生超重/肥胖，与患2型糖尿病的风险也增加。
因此，请您及时到营养门诊就诊，按医生指导管理饮食、体重，监测孕期血糖情况，并定期复诊。
';

            } else if ($consumer->group_label === WxConsumerInfoModel::HIGH_RISK_GROUP && in_array($originalGroupLabel, [WxConsumerInfoModel::LOW_RISK_GROUP, WxConsumerInfoModel::OTHER_DISEASE_GROUP])) {
                // 低危组、其他疾病组转高危组
                $keyword = ['妊娠糖尿病', '高危人群'];
                $txt     = '亲爱的孕妈妈，基于您近期体重增长不适宜等原因，您已是妊娠糖尿病的高危人群。
妊娠糖尿病对孕妈妈和宝宝可能造成多种近、远期的不良影响：
• 孕妈妈：增加早产、子痫前期、剖宫产和肩难产等高危妊娠的风险，以及远期患2型糖尿病的风险；
• 宝宝：增加发生新生儿低血糖的风险，同时未来成年期发生超重/肥胖，与患2型糖尿病的风险也增加。
不过您无需过于担心，只要在医生的指导下，建立良好的饮食和运动习惯，即可降低发生妊娠糖尿病的风险。因此，要关注日常的饮食与运动管理，并记得定期复诊。';
            } else if ($consumer->group_label === WxConsumerInfoModel::OTHER_DISEASE_GROUP && in_array($originalGroupLabel, [WxConsumerInfoModel::LOW_RISK_GROUP])) {
                $txt     = sprintf(Constant::EXCHANGE_GROUP, WxConsumerInfoModel::GROUP_LABELS[$consumer->group_label]);
                $keyword = [''];
            }
        }

        $txt = str_replace("\n", "<br />", $txt);

        if ( !empty($txt)) return [$txt, $keyword];

        // 获取疾病标签
        $consumerIllnesses = [];
        if ( !$isAlter) {
            $consumerIllnesses = ConsumerIllnessRepo::getIllnessLabel($consumerId);
        }

        if ($consumer->group_label === WxConsumerInfoModel::DISEASE_GROUP) {
            $keyword = ['糖尿病'];
            $txt     = '亲爱的孕妈妈，您已患有糖尿病，需要引起重视


妊娠糖尿病对孕妈妈和宝宝可能造成多种近、远期的不良影响：
• 孕妈妈：增加早产、子痫前期、剖宫产和肩难产等高危妊娠的风险，以及远期患2型糖尿病的风险；
• 宝宝：增加发生新生儿低血糖的风险，同时未来成年期发生超重/肥胖，与患2型糖尿病的风险也增加


因此，建议孕妈妈及时向医生咨询，并注意监测孕期血糖情况，定期复诊
';

        } else if ($consumer->group_label === WxConsumerInfoModel::HIGH_RISK_GROUP) {
            $msg = [];
            foreach ($consumerIllnesses as $value) {
                switch ($value) {
                    case 'fat':
                        $msg[] = 'BMI>=28(属于肥胖)';
                        break;
                    case 'advanced_age':
                        $msg[] = '年龄>=35岁';
                        break;
                    case 'less_age':
                        $msg[] = '年龄<=18岁';
                        break;
                    case 'polycystic_ovary_syndrome':
                        $msg[] = '多囊卵巢综合症PCOS';
                        break;
                    case 'hyperuricemia':
                        $msg[] = '高尿酸血症';
                        break;
                    case 'hepatitis_b':
                        $msg[] = '乙肝表面抗原阳性HBsAg(+)';
                        break;
                    case 'over_hemoglobin':
                        $msg[] = '血红蛋白大于130g/L';
                        break;
                    case 'vvc':
                        $msg[] = '反复外阴阴道假丝酵母念菌病(VVC)(两次及以上)';
                        break;
                    case 'history_gdm':
                        $msg[] = '妊娠糖尿病史';
                        break;
                    case 'giant_birth_history':
                        $msg[] = '巨大儿分娩史';
                        break;
                    case 'multiplets':
                        $msg[] = '本次怀孕多胎';
                        break;
                }
            }

            $keyword = $msg;

            $msgStr = !empty($msg) ? "因为您存在以下高危因素：<br />" . join('<br />', $msg) : '';

            $txt = "亲爱的孕妈妈，根据测评结果，您是妊娠糖尿病的高危人群，亟需引起重视：
{$msgStr}

妊娠糖尿病对孕妈妈和宝宝可能造成多种近、远期的不良影响：
• 孕妈妈：增加早产、子痫前期、剖宫产和肩难产等高危妊娠的风险，以及远期患2型糖尿病的风险；
• 宝宝：增加发生新生儿低血糖的风险，同时未来成年期发生超重/肥胖，与患2型糖尿病的风险也增加

不过您无需过于担心，只要在医生的指导下，建立良好的饮食和运动习惯，即可降低发生妊娠糖尿病的风险。因此，要关注日常的饮食与运动管理，并记得定期复诊
";

        } else if ($consumer->group_label === WxConsumerInfoModel::LOW_RISK_GROUP) {
            $txt = '亲爱的孕妈妈，
恭喜您步入准妈妈的行列，您的宝宝进入了生命早期1000天的历程。

生命早期1000天是指从怀孕开始到儿童2岁这一时期（妊娠270天+出生后2年的730天），这是决定人一生健康的关键时期。这一时期的合理营养是胚胎和婴幼儿体格生长和脑发育的基础，影响终生体能和神经心理潜能的发挥；可降低成年后患肥胖、高血压、冠心病和糖尿病等慢性疾病的风险。

请您保持良好饮食习惯，适当运动，祝宝宝茁壮成长';

        } else if ($consumer->group_label === WxConsumerInfoModel::OTHER_DISEASE_GROUP) {
            $keyword = ['高血压', '高脂血症'];
            if (count($consumerIllnesses) === 2 || count($consumerIllnesses) === 0) {
                $txt = '亲爱的孕妈妈，您患有高血压和高脂血症，亟需引起重视。
妊娠期高血压疾病严重威胁母婴健康，可出现抽搐、水肿、心肾功能衰竭、胎儿生长受限、胎盘早剥等情况。
而妊娠期高脂血症可增加母体发生妊娠期糖尿病、子痫前期、妊娠期高脂性胰腺炎的危险，且产后发生心血管疾病的危险亦显著增高。同时也会增加了早产、巨大儿及小于胎龄儿等风险。
因此，建议孕妈妈及时向医生咨询，并关注日常的饮食与运动管理，定期复诊。
';

            } else if (in_array('high_blood_pressure', $consumerIllnesses)) {
                $keyword = ['高血压'];
                $txt     = '亲爱的孕妈妈，您患有高血压，亟需引起重视。
妊娠期高血压疾病严重威胁母婴健康，可出现抽搐、水肿、心肾功能衰竭、胎儿生长受限、胎盘早剥等情况。妊娠期高血压与膳食有着密不可分的联系。
因此建议孕妈妈及时向医生咨询，并关注日常的饮食，定期复诊
';

            } else if (in_array('hyperlipidemia', $consumerIllnesses)) {
                $keyword = ['高脂血症'];
                $txt     = '亲爱的孕妈妈，您患有高脂血症，亟需引起重视，妊娠期高脂血症可增加母体发生妊娠期糖尿病、子痫前期、妊娠期高脂性胰腺炎的危险，且产后发生心血管疾病的危险亦显著增高。同时也会增加了早产、巨大儿及小于胎龄儿等风险。
因此，建议孕妈妈及时向医生咨询，并关注日常的饮食与运动管理，定期复诊。
';
            }

        }

        $txt = str_replace("\n", "<br />", $txt);

        return [$txt, $keyword];
    }

    /**
     * 新增测评结果记录
     *
     * @param WxConsumerInfoModel $consumer
     * @param $txt
     * @param array $keyword
     * @return bool
     * @author   Dylan
     * @datetime 2019-08-19 16:16
     *
     */
    public function addResult(WxConsumerInfoModel $consumer, $txt, $keyword = [])
    {
        return ConsumerEvaluationResultRepo::add($consumer->id, $txt, $keyword);
    }


    /**
     * 获得测评结果记录
     *
     * @param WxConsumerInfoModel $consumer
     * @return \app\common\model\ConsumerEvaluationResultModel|array|\PDOStatement|string|\think\Model
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     * @author   Dylan
     * @datetime 2019-08-19 16:17
     *
     */
    public function getResult(WxConsumerInfoModel $consumer)
    {
        return ConsumerEvaluationResultRepo::get($consumer->id);
    }

}
