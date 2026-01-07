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
                'key1' => '该孕妇的孕早期<span style="color:red;">增重超过标准</span>，孕早期合理的增重范围是0-2kg(公斤)',
            ],
            'little'     => [
                'key1' => '该孕妇的孕早期增重低于标准，孕早期合理的增重范围是0-2kg(公斤)',
            ],
            'weight_loss'=> [
                'key1' => '该孕妇孕早期<span style="color: red">体重下降超过1kg(公斤)</span>',
            ],
            'reasonable' => [
                'key1' => '该孕妇的孕早期增重在标准之内，孕早期合理的增重范围是0-2kg(公斤)',
            ],
        ],
        //肥胖人群
        'obese'     => [
            //增重过多
            'overweight' => [
                'key1' => '该孕妇的孕早期<span style="color: red">增重已超过标准</span>，且该孕妇BMI>=30，属于肥胖，是妊娠糖尿病等代谢性疾病的高危人群，孕早期体重可以0增长，但是最多不超过2kg(公斤)',
            ],
            //
            'reasonable' => [
                'key1' => '该孕妇的孕早期增重在标准之内，孕早期合理的增重范围是0~2kg(公斤)',
            ],
            'minus' => [
                'key1' => '该孕妇的孕早期<span style="color: red">体重下降超过1kg(公斤)</span>，孕期不推荐减重，请结合实际情况综合判断',
            ],

        ],
    ],
    //针对孕早期（13周以下）（BMI<30）合理增重范围（0.5-2kg）
    'late'  => [
        'common' => [
            //增重过多
            'overweight' => [
                'key1' => '该孕妇的孕midnight期<span style="color: red">增重超过标准</span>，当前孕周合理的增重范围是intervalkg(公斤)，孕期体重总增长范围是increasekg(公斤)',
            ],
            'little'     => [
                'key1' => '该孕妇的孕midnight期<span style="color: red">增重低于标准</span>，当前孕周合理的增重范围是intervalkg(公斤)，孕期体重总增长范围是increasekg(公斤)',
            ],
            'reasonable' => [
                'key1' => '该孕妇的孕midnight期增重在标准之内，当前孕周合理的增重范围是intervalkg(公斤)，孕期体重总增长范围是increasekg(公斤)',
            ],
            'too_fast' => [
                'key1' => '该孕妇近期<span style="color: red">增重过快</span>',
            ]
        ],
    ],
];