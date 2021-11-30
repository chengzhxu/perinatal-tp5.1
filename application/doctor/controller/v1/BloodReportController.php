<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2021/11/22 17:45
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\doctor\controller\v1;


use think\Request;

class BloodReportController extends UserInfoController
{

    /**
     * 方法描述 血糖报告列表
     *
     * @author   zhd
     * @date 2021-11-23 13:45:30
     * @param * @param Request $request
     * @name time
     * @param Request $request
     */
    public function bloodReportList(Request $request)
    {

    }

    /**
     * 方法描述 血糖报告
     *
     * @author   zhd
     * @date 2021-11-23 13:45:30
     * @param * @param Request $request
     * @name time
     * @param Request $request
     */
    public function bloodReportDetail(Request $request)
    {

        $return = [
            'userInfo' => [
                'consumerId' => 272,
                'recordDate' => '2021-11-26',
                'lastMenstrual' => '2021-09-07',
                'duringPregnancy' => 'early',
                'pregnancyState' => 'pregnant',
                'registrationNumber' => '124141',
                'realName' => '张国荣',
                'age' => 28,
                'currentGestationalWeek' => '11周4天',
                'height' => 165,
                'pregnancyWeight' => 50,
                'currentBmi' => 18.37,
                'currentWeight' => 51,
                'increaseWeight' => 1,
                'births' => 1,
                'hospitalName' => 'xxx',
                'outpatientName' => 'xxx',
                'bmi' => '12.1'
            ],
            'currentDistributionList' => [
                "valley_potato" => [
                    "breakfast" => "2",
                    "early_plus" => "1",
                    "lunch" => "3",
                    "middle_plus" => "1",
                    "dinner" => "3",
                    "evening_plus" => "1",
                    "total" => "11"
                ],
                "milk_class" => [
                    "breakfast" => "1.5",
                    "early_plus" => "",
                    "lunch" => "",
                    "middle_plus" => "",
                    "dinner" => "",
                    "evening_plus" => "1.5",
                    "total" => "3"
                ],
                "meat_egg_class" => [
                    "breakfast" => "",
                    "early_plus" => "",
                    "lunch" => "1.5",
                    "middle_plus" => "",
                    "dinner" => "1.5",
                    "evening_plus" => "",
                    "total" => "3"
                ],
                "bean_class" => [
                    "breakfast" => "",
                    "early_plus" => "",
                    "lunch" => "0.5",
                    "middle_plus" => "",
                    "dinner" => "0.5",
                    "evening_plus" => "",
                    "total" => "1"
                ],
                "vegetable_class" => [
                    "breakfast" => "0.2",
                    "early_plus" => "",
                    "lunch" => "0.4",
                    "middle_plus" => "",
                    "dinner" => "0.4",
                    "evening_plus" => "",
                    "total" => "1"
                ],
                "fruit_class" => [
                    "breakfast" => "",
                    "early_plus" => "",
                    "lunch" => "",
                    "middle_plus" => "1",
                    "dinner" => "",
                    "evening_plus" => "",
                    "total" => "1"
                ],
                "oil_class" => [
                    "breakfast" => "0.2",
                    "early_plus" => "",
                    "lunch" => "0.9",
                    "middle_plus" => "",
                    "dinner" => "0.9",
                    "evening_plus" => "",
                    "total" => "2"
                ],
                "nuts_class" => [
                    "breakfast" => "",
                    "early_plus" => "1",
                    "lunch" => "",
                    "middle_plus" => "",
                    "dinner" => "",
                    "evening_plus" => "",
                    "total" => "1"
                ]
            ],
            'reportList' => [
                'low' => [
                    'reportDescribe' => '您的空腹血糖低，这可能与您昨日晚餐及晚加餐热量摄入不足有关。',
                    'common_reason' => '对未接受药物治疗的妊娠期糖尿病孕妇，前一日晚餐及晚加餐热量摄入不足，或者晚餐后运动量过大是导致空腹血糖低的常见原因。',
                    'strategy' => [
                        '建议您按照妊娠期糖尿病各餐分配表的推荐，每天3次正餐和2～3次加餐，建议正餐之间间隔4~5小时左右，加餐与正餐之间间隔2~3小时左右。',
                        '不管您是否有饥饿感，建议您在两次正餐之间进行加餐，特别是睡前加餐能够预防夜间低血糖和空腹低血糖。',
                        '建议您不要因为控制血糖而减少碳水化合物的摄入，减少碳水化合物的摄入容易导致低血糖。',
                        '建议您在每餐后进行中等强度的活动（中等强度的判断标准是，当您走路时能说话但不能唱歌），建议累积运动时间30分钟左右。强烈建议您不要过量运动，也不要在未进餐的情况下运动。',
                        '若您在一周内出现2次及以上血糖低，强烈建议您及时就诊。'
                    ],
                    'warningMeals' => ['breakfast'],
                    'intake_describe' => '请您查看您昨日晚餐及晚加餐实际的热量摄入与推荐热量摄入，并参考个体化各餐分配表的推荐摄入热量进行管理，以预防空腹低血糖情况的发生。',
                    'intakeSituation' => [
                        'yesterday' => [
                            "breakfast" => [
                                'intakeKcal' => 10,
                                'recommendKcal' => 10,
                            ],
                            "early_plus" => [
                                'intakeKcal' => 10,
                                'recommendKcal' => 10,
                            ],
                            "lunch" => [
                                'intakeKcal' => 10,
                                'recommendKcal' => 10,
                            ],
                            "middle_plus" => [
                                'intakeKcal' => 10,
                                'recommendKcal' => 10,
                            ],
                            "dinner" => [
                                'intakeKcal' => 10,
                                'recommendKcal' => 10,
                            ],
                            "evening_plus" => [
                                'intakeKcal' => 10,
                                'recommendKcal' => 10,
                            ],
                        ],
                        'today' => [
                            "breakfast" => [
                                'intakeKcal' => 10,
                                'recommendKcal' => 10,
                            ],
                            "early_plus" => [
                                'intakeKcal' => 10,
                                'recommendKcal' => 10,
                            ],
                            "lunch" => [
                                'intakeKcal' => 10,
                                'recommendKcal' => 10,
                            ],
                            "middle_plus" => [
                                'intakeKcal' => 10,
                                'recommendKcal' => 10,
                            ],
                            "dinner" => [
                                'intakeKcal' => 10,
                                'recommendKcal' => 10,
                            ],
                            "evening_plus" => [
                                'intakeKcal' => 10,
                                'recommendKcal' => 10,
                            ],
                        ]
                    ]
                ],
                'high' => [
                    'reportDescribe' => '您的空腹血糖低，这可能与您昨日晚餐及晚加餐热量摄入不足有关。',
                    'common_reason' => '对未接受药物治疗的妊娠期糖尿病孕妇，前一日晚餐及晚加餐热量摄入不足，或者晚餐后运动量过大是导致空腹血糖低的常见原因。',
                    'strategy' => [
                        '建议您按照妊娠期糖尿病各餐分配表的推荐，每天3次正餐和2～3次加餐，建议正餐之间间隔4~5小时左右，加餐与正餐之间间隔2~3小时左右。',
                        '不管您是否有饥饿感，建议您在两次正餐之间进行加餐，特别是睡前加餐能够预防夜间低血糖和空腹低血糖。',
                        '建议您不要因为控制血糖而减少碳水化合物的摄入，减少碳水化合物的摄入容易导致低血糖。',
                        '建议您在每餐后进行中等强度的活动（中等强度的判断标准是，当您走路时能说话但不能唱歌），建议累积运动时间30分钟左右。强烈建议您不要过量运动，也不要在未进餐的情况下运动。',
                        '若您在一周内出现2次及以上血糖低，强烈建议您及时就诊。'
                    ],
                    'warningMeals' => ['breakfast'],
                    'intake_describe' => '请您查看您昨日晚餐及晚加餐实际的热量摄入与推荐热量摄入，并参考个体化各餐分配表的推荐摄入热量进行管理，以预防空腹低血糖情况的发生。'
                ],
                'intakeSituation' => [
                    'today' => [
                        "breakfast" => [
                            'intakeKcal' => 10,
                            'recommendKcal' => 10,
                        ],
                        "early_plus" => [
                            'intakeKcal' => 10,
                            'recommendKcal' => 10,
                        ],
                        "lunch" => [
                            'intakeKcal' => 10,
                            'recommendKcal' => 10,
                        ],
                        "middle_plus" => [
                            'intakeKcal' => 10,
                            'recommendKcal' => 10,
                        ],
                        "dinner" => [
                            'intakeKcal' => 10,
                            'recommendKcal' => 10,
                        ],
                        "evening_plus" => [
                            'intakeKcal' => 10,
                            'recommendKcal' => 10,
                        ],
                    ]
                ]
            ]
        ];

        self::returnMsg(200, $return);
    }


}