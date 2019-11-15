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
                'key1' => '亲爱的孕妈妈，从您的孕早期增重曲线显示，您的增重超过标准',
                'key2' => '孕早期合理的增重范围是0.5-2kg',
                'key3' => '请调整您的饮食结构，加强运动，将增重控制在合理范围内'
            ],
            'little'     => [
                'key1' => '亲爱的孕妈妈，从您的孕早期增重曲线显示，您的增重低于标准',
                'key2' => '孕早期合理的增重范围是0.5-2kg',
                'key3' => '请妈妈加强营养摄入，将体重增长达到合理范围'
            ],
            'minus'     => [ // 负数
                'key1' => '亲爱的孕妈妈，从您的孕早期增重曲线显示，您的体重所有下降，孕期不推荐减重',
                'key2' => '如果您存在体重异常下降，请及时向医生咨询',
            ],
            'reasonable' => [
                'key1' => '亲爱的孕妈妈，从您的孕早期增重曲线显示，您的增重在标准之内',
                'key2' => '孕早期合理的增重范围是0.5-2kg',
                'key3' => '请继续保持良好的饮食和运动习惯'
            ],
        ],
        //肥胖人群
        'obese'     => [
            //增重过多
            'overweight' => [
                'key1' => '亲爱的孕妈妈，从您的孕早期增重曲线显示，您的增重已超过标准，BMI>=30，属于肥胖，是妊娠糖尿病的高危人群',
                'key2' => '就您目前的情况，在孕早期体重可以0增长，但是最多不超过2kg',
                'key3' => '请调整您的饮食结构，加强运动，将增重控制在合理范围内'
            ],
            //
            'reasonable' => [
                'key1' => '亲爱的孕妈妈，从您的孕早期增重曲线显示，您的增重在标准之内。请在医生的指导下，控制体重的合理增长'
            ],
        ],
    ],
    //针对孕早期（13周以下）（BMI<30）合理增重范围（0.5-2kg）
    'late'  => [
        'conmmon' => [
            //增重过多
            'overweight' => [
                'key1' => '亲爱的孕妈妈，从您的孕midnight期增重曲线显示，您的增重超过标准',
                'key2' => '孕midnight期合理的增重范围是intervalkg/周，孕期总体重增长为increase kg',
                'key3' => '请调整您的饮食结构，加强运动，将增重控制在合理范围'
            ],
            'little'     => [
                'key1' => '亲爱的孕妈妈，从您的孕midnight期增重曲线显示，您的增重低于标准',
                'key2' => '孕midnight期合理的增重范围是intervalkg/周，孕期总体重增长为increase kg',
                'key3' => '请您加强营养摄入，将体重增长达到合理范围'
            ],
            'minus'     => [ // 负数
                 'key1' => '亲爱的孕妈妈，从您的孕midnight期增重曲线显示，您的增重低于标准',
                 'key2' => '孕midnight期合理的增重范围是intervalkg/周，孕期总体重增长为increase kg',
                 'key3' => '请向医生咨询，结合胎儿的生长状况来确定合理的体重管理方案',
            ],
            'reasonable' => [
                'key1' => '亲爱的孕妈妈，从您的孕midnight期增重曲线显示，您的增重在标准之内',
                'key2' => '孕midnight期合理的增重范围是intervalkg/周，孕期总体重增长为increase kg',
                'key3' => '请继续保持良好的饮食和运动习惯'
            ],
        ],
    ],
];