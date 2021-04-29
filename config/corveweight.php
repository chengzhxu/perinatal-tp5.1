<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    corveweight.php
 * @author      rule.huang <rule.huang@doctopia.com.cn>
 * @datetime    2019/8/3 10:42
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */


return [
    //针对孕早期（13周以下）（BMI<30）合理增重范围（0.5-2kg）
    // 非肥胖人群
    'early' => [
        'non_obese' => [
            'overweight' => [
                'key1' => '亲爱的孕妈妈，从您的孕早期增重曲线显示，您的<span style="color: red">增重超过标准</span>',
                'key2' => '孕早期合理的增重范围是0.5-2kg',
                'key3' => '孕期增重过多可能导致妊娠期糖尿病、妊娠期高血压疾病、巨大儿、子代肥胖等问题',
                'key4' => '建议妈妈时刻关注自己的体重，坚持合理饮食，从孕早期开始做好体重管理',
            ],
            'little'     => [
                'key1' => '亲爱的孕妈妈，从您的孕早期增重曲线显示，您的增重低于标准',
                'key2' => '孕早期合理的增重范围是0.5-2kg',
                'key3' => '孕期增重不足可能导致早产、婴儿低出生体重等问题',
                'key4' => '请妈妈加强营养摄入，将体重增长达到合理范围',
            ],
            'reasonable' => [
                'key1' => '亲爱的孕妈妈，从您的孕早期增重曲线显示，您的增重在标准之内',
                'key2' => '孕早期建议的增重范围是0.5-2kg',
                'key3' => '请继续保持良好的饮食和运动习惯，保持体重持续合理的增长',
            ],
            'weight_loss' => [
                'key1' => '亲爱的孕妈妈，从您的孕早期增重曲线显示，您的<span style="color: red">体重有所下降</span>',
                'key2' => '孕早期建议的增重范围是0.5-2kg',
                'key3' => '请您加强营养摄入，必要时咨询医生',
            ],
        ],
        //肥胖人群
        'obese'     => [
            //增重过多
            'overweight' => [
                'key1' => '亲爱的孕妈妈，从您的孕早期增重曲线显示，您的<span style="color: red">增重已超过标准</span>，BMI>=28，属于肥胖，是妊娠糖尿病等代谢性疾病的高危人群',
                'key2' => '就您目前的情况，在孕早期体重可以0增长，但是最多不超过2kg',
                'key3' => '孕期增重过多可能导致妊娠期糖尿病、妊娠期高血压疾病、巨大儿、子代肥胖等问题',
                'key4' => '请调整您的饮食结构，加强运动，将增重控制在合理范围内',
            ],
            'minus'     => [ // 负数
                'key1' => '亲爱的孕妈妈，从您的孕早期增重曲线显示，您的<span style="color: red">体重有所下降</span>，孕期不推荐减重。如果您存在体重异常下降，请及时向医生咨询',
                'key2' => '如果您存在体重异常下降，请及时向医生咨询',
            ],
            'reasonable' => [
                'key1' => '亲爱的孕妈妈，从您的孕早期增重曲线显示，您的增重在标准之内。请在医生的指导下，控制体重的合理增长',
                'key2' => '如果您存在体重异常下降，请及时向医生咨询',
            ],
        ],
    ],
    //针对孕早期（13周以下）（BMI<30）合理增重范围（0.5-2kg）
    'late'  => [
        'common' => [
            //增重过多
            'overweight' => [
                'key1' => '亲爱的孕妈妈，从您的孕midnight期增重曲线显示，您的<span style="color: red">增重超过标准</span>',
                'key2' => '孕midnight期合理的增重范围是intervalkg/周，孕期总体重增长为increase kg',
                'key3' => '孕期增重过多可能导致妊娠期糖尿病、妊娠期高血压疾病、巨大儿、子代肥胖等问题',
                'key4' => '请调整您的饮食结构，加强运动，将增重控制在合理范围',
            ],
            'little'     => [
                'key1' => '亲爱的孕妈妈，从您的孕midnight期增重曲线显示，您的<span style="color: red">增重低于标准</span>',
                'key2' => '孕midnight期合理的增重范围是intervalkg/周，孕期总体重增长为increase kg',
                'key3' => '请您加强营养摄入，将体重增长达到合理范围',
                'key4' => '孕期增重不足可能导致早产、婴儿低出生体重等问题',
            ],
            'minus'     => [ // 负数
                'key1' => '亲爱的孕妈妈，从您的孕midnight期增重曲线显示，您的<span style="color:red;">增重低于标准</span>',
                'key2' => '孕midnight期合理的增重范围是intervalkg/周，孕期总体重增长为increase kg',
                'key3' => '孕期增重不足可能导致早产、婴儿低出生体重等问题',
                'key4' => '请向医生咨询，结合胎儿的生长状况来确定合理的体重管理方案',
            ],
            'too_fast'     => [ // 增重过快
                 'key1' => '亲爱的孕妈妈，您近期<span style="color: red">体重增长过快</span>',
                 'key2' => '合理的体重增长范围是intervalkg/周，孕期总体重增长为increase kg',
                 'key3' => '请调整饮食结构，加强运动，将增重速度控制在合理范围',
            ],
            'reasonable' => [
                'key1' => '亲爱的孕妈妈，从您的孕midnight期增重曲线显示，您的增重在标准之内',
                'key2' => '孕midnight期合理的增重范围是intervalkg/周，孕期总体重增长为increase kg',
                'key3' => '请继续保持良好的饮食和运动习惯，保持体重持续合理的增长',
            ],
        ],
    ],
    'births' => [
        'common' => '亲爱的孕妈妈，由于您是多胎妊娠，请咨询您的医生，对孕期体重进行合理地管理'
    ]
];