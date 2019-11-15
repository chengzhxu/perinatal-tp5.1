<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    doctorweight.php
 * @author      Dylan.Zhou <Dylan.Zhou@doctopia.com.cn>
 * @datetime    2019/11/15 15:22
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */



return [
    'early' => [
        'non_obese' => [
            'overweight' => [
                'key1' => '该孕妇的孕早期增重超过标准，孕早期合理的增重范围是0.5-2kg',
            ],
            'little'     => [
                'key1' => '该孕妇的孕早期增重低于标准，孕早期合理的增重范围是0.5-2kg',
            ],
            'reasonable' => [
                'key1' => '该孕妇的孕早期增重在标准之内，孕早期合理的增重范围是0.5-2kg',
            ],
        ],
        //肥胖人群
        'obese'     => [
            //增重过多
            'overweight' => [
                'key1' => '该孕妇的孕早期增重已超过标准，且该孕妇BMI>=30，属于肥胖，是妊娠糖尿病的高危人群，孕早期体重可以0增长，但是最多不超过2kg',
            ],
            //
            'reasonable' => [
                'key1' => '该孕妇的孕早期增重在标准之内，孕早期合理的增重范围是0-2kg',
            ],
            'minus' => [
                'key1' => '该孕妇的孕早期体重所有下降，孕期不推荐减重，请结合实际情况综合判断',
            ]
        ],
    ],
    //针对孕早期（13周以下）（BMI<30）合理增重范围（0.5-2kg）
    'late'  => [
        'conmmon' => [
            //增重过多
            'overweight' => [
                'key1' => '该孕妇的孕midnight期增重超过标准，其孕中期合理的增重范围是intervalkg/周，孕期总体重增长为increasekg',
            ],
            'little'     => [
                'key1' => '该孕妇的孕midnight期增重低于标准，其孕中期合理的增重范围是intervalkg/周，孕期总体重增长为increasekg',
            ],
            'reasonable' => [
                'key1' => '该孕妇的孕midnight期增重在标准之内，其孕中期合理的增重范围是intervalkg/周，孕期总体重增长为increasekg',
            ],
        ],
    ],
];