<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    ConsumerInfoModel.php
 * @author      rule.huang <rule.huang@doctopia.com.cn>
 * @datetime    2019/7/31 14:41
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\doctor\validate;


use think\Validate;

/**
 * Class LoginValidate
 *
 * @datetime    2020-1-27 11:39:30
 * @description : 医生登录校验文件
 * @package     app\common\validate
 */
class RecipeValidate extends Validate
{
    /**
     * @var array 规则，信息
     */
    protected $rule = [
        'calorie'  => 'require',
        'title'   => 'require',
        'recipe' => 'require',
        'distributionList' => 'require',
        'weightRatio' => 'require'
    ];

    /**
     * @var array 状态信息
     */
    protected $message = [
        'calorie'   => '请选择热卡',
        'title'    => '请填写标题',
        'recipe'  => '请填写食谱',
        'distributionList' => '请填写各餐分配表',
        'weightRatio' => '体重饼图信息不能为空',
    ];

    protected $scene = [
        'saveRecipeTemplate' => [
            'calorie',
            'title',
            'recipe',
            'distributionList',
            'weightRatio',
        ],
        'saveOtherRecipeTemplate' => [
            'calorie',
            'title',
            'recipe',
        ],
    ];

}