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
use app\common\model\Weixin;
use app\common\model\WxConsumerInfoModel;
use app\common\model\WxUserInfoModel;
use app\common\repo\ConsumerEvaluationResultRepo;
use app\common\repo\ConsumerIllnessRepo;
use app\common\repo\LogGroupRepo;

class EvaluationService
{

    private $userType = null;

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
                        'polycystic_ovary_syndrome' => '多囊卵巢综合症PCOS',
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
     * 插入答案
     *
     * @author   Dylan
     * @datetime 2019-08-03 18:05
     * @param  int  $consumerId
     * @param  array  $data
     * @return bool
     */
    public function answer($consumerId, $data)
    {
        if (empty($consumerId)) return false;

        if (empty($data)) return false;

        $list = [];
        foreach ($data as $item) {
            $list[] = [
                'consumer_id'   => $consumerId,
                'question_code' => $item['questionCode'],
                'answer'        => $item['answer'],
            ];
        }

        $model = new AnswerModel;

        try {
            $model->saveAll($list);
        } catch (\Exception $e) {
            return false;
        }

        return true;

    }


    /**
     * 获得孕妇端疾病标签
     *
     * @author   Dylan
     * @datetime 2019-08-16 17:08
     *
     * @param  WxConsumerInfoModel  $consumer
     * @param $questionList
     * @param $bmi
     * @param $age
     * @return array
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
        if (isset($questions[11]) && $questions[11] == 1) {

            $groupItem = WxConsumerInfoModel::DISEASE_GROUP;

        } else if ($bmi >= 28 || $age >= 35
            || (isset($questions[19]) && $questions[19] == 1)
            || (isset($questions[31]) && $questions[31] == 1)
            || (isset($questions[28]) && $questions[28] == 1)
            || (isset($questions[41]) && $questions[41] >  1) ) {

            $groupItem = WxConsumerInfoModel::HIGH_RISK_GROUP;

        } else if ((isset($questions[12]) && $questions[12] == 1)
            || (isset($questions[13]) && $questions[13] == 1)) {

            $groupItem = WxConsumerInfoModel::OTHER_DISEASE_GROUP;

        }

        (isset($questions[11]) && $questions[11] == 1) && $illnesses[] = 'diabetes';

        ($bmi >= 28) && $illnesses[] = 'fat';
        ($age >= 35) && $illnesses[] = 'advanced_age';
        (isset($questions[19]) && $questions[19] == 1) && $illnesses[] = 'polycystic_ovary_syndrome';
        (isset($questions[31]) && $questions[31] == 1) && $illnesses[] = 'history_gdm';
        (isset($questions[28]) && $questions[28] == 1) && $illnesses[] = 'giant_birth_history';
        (isset($questions[41]) && $questions[41] >  1) && $illnesses[] = 'multiplets';

        (isset($questions[12]) && $questions[12] == 1) && $illnesses[] = 'high_blood_pressure';
        (isset($questions[13]) && $questions[13] == 1) && $illnesses[] = 'hyperlipidemia';

        // 更改本次妊娠胎数
        if (isset($questions[41])) {
            (new Weixin())->updateCommon('t_wx_consumer_info', ['id' => $consumer->id], ['births' => $questions[41]]);
        }

        return [$groupItem, $illnesses];
    }

    /**
     * 获得用户疾病标签
     *
     * @author   Dylan
     * @datetime 2019/9/19 20:40
     *
     * @param  WxConsumerInfoModel  $consumer
     * @param  bool  $withGroupLabel
     * @return array
     */
    public function getIllnessLabels(WxConsumerInfoModel $consumer, $withGroupLabel = true)
    {
        $illnessLabels = ConsumerIllnessRepo::getIllnessLabel($consumer->id);

        $constants = self::getConstants();

        $groupLabels = $constants[$consumer->group_label];
        foreach ($groupLabels as $key => $value) {
            if (!in_array($key, $illnessLabels)) {
                unset($groupLabels[$key]);
            }
        }

        return $groupLabels;
    }

    /**
     * 获取疾病标签string
     *
     * @author   Dylan
     * @datetime 2019/11/15 17:14
     *
     * @param  WxConsumerInfoModel  $consumer
     * @param  bool                 $withGroupLabel
     * @return string
     */
    public function getIllnessLabelString(WxConsumerInfoModel $consumer, $withGroupLabel = true)
    {
        $illnessLabels = $this->getIllnessLabels($consumer, $withGroupLabel);

        $groupLabel = $consumer->group_label;
        switch ($groupLabel) {
            case WxConsumerInfoModel::LOW_RISK_GROUP:
                $illnessLabelString = '无糖尿病史，无妊娠糖尿病的高危因素';
                break;
            case WxConsumerInfoModel::OTHER_DISEASE_GROUP:
                $illnessLabelString = empty($illnessLabels) ? '手动转组' : '患有<br />' .join('和', $illnessLabels);
                break;
            case WxConsumerInfoModel::HIGH_RISK_GROUP:
                $illnessLabelString = empty($illnessLabels) ? '手动转组' : '存在以下因素<br />• ' .join('<br />• ', $illnessLabels);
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
     * @author   Dylan
     * @datetime 2019-08-17 17:13
     *
     * @param  WxConsumerInfoModel  $consumer
     * @param  array  $illnesses
     * @return bool|\think\Collection
     * @throws \think\Exception
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     * @throws \think\exception\PDOException
     */
    public function doIllness(WxConsumerInfoModel $consumer, $illnesses = [])
    {
        ConsumerIllnessRepo::deleteIllness($consumer->id);

        $data = [];
        foreach ($illnesses as $illness) {
            $data[] = [
                'consumer_id' => $consumer->id,
                'illness_label' => $illness,
            ];
        }

        return ConsumerIllnessRepo::addIllness($consumer->id, $data);
    }


    /**
     * 获得测评结果总结语
     *
     * @author   Dylan
     * @datetime 2019-08-19 20:42
     *
     * @param  WxConsumerInfoModel  $consumer
     * @param  bool  $isAlter
     * @param  bool  $originalGroupLabel
     * @return array|string
     */
    public function getSuggestion(WxConsumerInfoModel $consumer, $isAlter = false, $originalGroupLabel = false)
    {
        $consumerId = $consumer->id;

        $txt = '';
        $keyword = [];
        if ($originalGroupLabel) {
            if ($consumer->group_label === WxConsumerInfoModel::DISEASE_GROUP) {
                $keyword = ['疾病组'];
                $txt = '亲爱的孕妈妈，由于您的血糖超过诊断标准，您被转入疾病组
            
            
妊娠糖尿病对孕妈妈和宝宝可能造成多种近、远期的不良影响：
• 孕妈妈：增加早产、子痫前期、剖宫产和肩难产等高危妊娠的风险，以及远期患2型糖尿病的风险；
• 宝宝：增加发生新生儿低血糖的风险，同时未来成年期发生超重/肥胖，与患2型糖尿病的风险也增加

因此，请您及时到营养门诊就诊，按医生指导管理饮食、体重，监测孕期血糖情况，并定期复诊。';

            } else if ($consumer->group_label === WxConsumerInfoModel::HIGH_RISK_GROUP && in_array($originalGroupLabel, [WxConsumerInfoModel::LOW_RISK_GROUP, WxConsumerInfoModel::OTHER_DISEASE_GROUP])) {
                // 低危组、其他疾病组转高危组
                $keyword = ['妊娠糖尿病', '高危人群'];
                $txt = '亲爱的孕妈妈，基于您近期体重增长不适宜等原因，您已是妊娠糖尿病的高危人群。
            
妊娠糖尿病对孕妈妈和宝宝可能造成多种近、远期的不良影响：
• 孕妈妈：增加早产、子痫前期、剖宫产和肩难产等高危妊娠的风险，以及远期患2型糖尿病的风险；
• 宝宝：增加发生新生儿低血糖的风险，同时未来成年期发生超重/肥胖，与患2型糖尿病的风险也增加

不过您无需过于担心，只要在医生的指导下，建立良好的饮食和运动习惯，即可降低发生妊娠糖尿病的风险。因此，要关注日常的饮食与运动管理，并记得定期复诊。';
            }
        }

        $txt = str_replace("\n", "<br />", $txt);

        if (!empty($txt)) return [$txt, $keyword];

        // 获取疾病标签
        $consumerIllnesses = [];
        if (!$isAlter) {
            if (in_array($consumer->group_label, [WxConsumerInfoModel::HIGH_RISK_GROUP,  WxConsumerInfoModel::OTHER_DISEASE_GROUP])) {
                $consumerIllnesses = ConsumerIllnessRepo::getIllnessLabel($consumerId);
            }
        }

        if ($consumer->group_label === WxConsumerInfoModel::DISEASE_GROUP) {
            $keyword = ['糖尿病'];
            $txt = '亲爱的孕妈妈，您已患有糖尿病，需要引起重视


妊娠糖尿病对孕妈妈和宝宝可能造成多种近、远期的不良影响：
• 孕妈妈：增加早产、先兆子痫、剖宫产和肩难产等高危妊娠的风险，以及远期患2型糖尿病的风险；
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
                    case 'polycystic_ovary_syndrome':
                        $msg[] = '多囊卵巢综合症PCOS';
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
• 孕妈妈：增加早产、先兆子痫、剖宫产和肩难产等高危妊娠的风险，以及远期患2型糖尿病的风险；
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
                $txt = '亲爱的孕妈妈，您患有高血压和高脂血症，亟需引起重视

孕期高血压可增加孕妇日后心血管疾病和慢性肾脏疾病的风险，
孕期高血脂与妊娠期糖尿病（GDM）存在关联
二者都会对对胎儿造成不良影响

因此，建议孕妈妈及时向医生咨询，同时在生活中注意以下几点

保持合理的孕期体重增长
控制食盐的摄入（不超过6g/天，大约一啤酒瓶盖），减少隐形盐的摄入，比如咸菜、鸡精和酱油等
减少高胆固醇食物的摄入，如动物内脏，蛋黄，鱼子等
油脂摄入不超过总能量的30%，且尽量以不饱和脂肪酸替代，如鱼油，植物油等
多摄入膳食纤维
根据自身情况，适当运动，并保持心情愉悦
持续监测自己的血压状况';

            } else if (in_array('high_blood_pressure', $consumerIllnesses)) {
                $keyword = ['高血压'];
                $txt = '亲爱的孕妈妈，您患有高血压，亟需引起重视

孕期高血压可增加孕妇日后心血管疾病和慢性肾脏疾病的风险。对胎儿生长发育也会造成影响

因此建议孕妈妈及时向医生咨询，同时在生活中注意以下几点

保持合理的孕期体重增长
控制食盐的摄入（不超过6g/天，大约一啤酒瓶盖）；减少隐形盐的摄入，比如咸菜、鸡精和酱油等
适当的运动，每天进行不少于30分钟的中等强度运动，例如快走、游泳、孕妇瑜伽和家务活动等
减轻精神压力，保持心情愉悦 
持续监测自己的血压状况';

            } else if (in_array('hyperlipidemia', $consumerIllnesses)) {
                $keyword = ['高脂血症'];
                $txt = '亲爱的孕妈妈，您患有高脂血症，亟需引起重视

孕期高脂血症，可增加母亲本身心血管疾病的风险，还与妊娠期糖尿病（GDM）存在关联，甚至会对胎儿造成不良影响

因此，建议孕妈妈及时向医生咨询，同时在生活中注意以下几点

保持合理的孕期体重增长
减少高胆固醇食物的摄入，如动物内脏，蛋黄，鱼子等
油脂摄入不超过总能量的30%，且尽量以不饱和脂肪酸替代，如鱼油，橄榄油等
多摄入膳食纤维
';
            }

        }

        $txt = str_replace("\n", "<br />", $txt);

        return [$txt, $keyword];
    }

    /**
     * 新增测评结果记录
     *
     * @author   Dylan
     * @datetime 2019-08-19 16:16
     *
     * @param  WxConsumerInfoModel  $consumer
     * @param $txt
     * @param  array  $keyword
     * @return bool
     */
    public function addResult(WxConsumerInfoModel $consumer, $txt, $keyword = [])
    {
        return ConsumerEvaluationResultRepo::add($consumer->id, $txt, $keyword);
    }


    /**
     * 获得测评结果记录
     *
     * @author   Dylan
     * @datetime 2019-08-19 16:17
     *
     * @param  WxConsumerInfoModel  $consumer
     * @return \app\common\model\ConsumerEvaluationResultModel|array|\PDOStatement|string|\think\Model
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     */
    public function getResult(WxConsumerInfoModel $consumer)
    {
        return ConsumerEvaluationResultRepo::get($consumer->id);
    }

}
