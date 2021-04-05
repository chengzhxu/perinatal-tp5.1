<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2020/12/2 14:33
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\common\service;


use app\common\model\Weixin;
use app\consumer\model\BloodSugarModel;
use app\doctor\model\StudioModel;
use app\utils\CalculatUtil;
use app\utils\Constant;
use think\facade\Cache;

class StudioService
{

    /**
     * 方法描述 获取健康中心列表权限数据
     *
     * @author   zhd
     * @date 2020-12-02 14:34:30
     * @param
     * @name time
     */
    public function getCenterList($consumerId)
    {

        // 查询健康中心列表
        $weiXin = new Weixin();

        $studioModel = new StudioModel();
        $count = $studioModel->countUseHealthCenter($consumerId);

        $res = $weiXin->queryDataDict('consumer_health_center', 1, 99);
        $resArray = $res->toArray();
        $data = $resArray['data'];

        //
        if ($count == 0) {

            foreach ($data as $item => $value) {
                $data[$item]['flag'] = 1;
            }

            return $data;
        }

        // 查询用户权限列表数据
        $bloodSugarModel = new BloodSugarModel();
        $centerPermission = $bloodSugarModel->selectCommon('t_log_center_permission', ['consumer_id' => $consumerId, 'is_delete' => 0], 'center_value centerValue, start_date startDate, end_date endDate');

        $center = [];

        if (!empty($centerPermission)) {
            foreach ($centerPermission as $item => $value) {
                $center[$value['centerValue']] = $value;
            }
        }

        // 判断是否具有权限
        foreach ($data as $item => $value) {
            if (isset($center[$value['item_value']])) {
                $date = date('Y-m-d', time());
                $local = $center[$value['item_value']];
                if (($value['item_value2'] == 1 && $date >= $local['startDate'] && $date <= $local['endDate']) || $value['item_value2'] == 0) {
                    $data[$item]['flag'] = 1;
                } else {
                    $data[$item]['flag'] = 0;
                }
            } else {
                $data[$item]['flag'] = $value['item_value2'];
            }
        }

        return $data;
    }

    public function hotCardTemplate($hotCardValue)
    {
        /** 查询缓存 */
        $temp = Cache::store('redis')->get(sprintf(Constant::REDIS_HOT_CARD_TEMPLATE, $hotCardValue));
        if ($temp == null || $temp == false) {
            $weiXin = new Weixin();
            $distribution = $weiXin->queryCommon(
                't_nutrition_distribution',
                ['template_type' => $hotCardValue, 'is_delete' => 0],
                'distribution_list distributionList,weight_ratio weightRatio,recipe recipe, old_recipe oldRecipe'
            );
            if (!empty($distribution)) {
                $weightRatio = json_decode($distribution['weightRatio'], true);
                foreach ($weightRatio['food'] as $item => $value) {
                    $weightRatio['food'][$item]['name'] = $value['name'].$value['weight']."g\n(".$value['heat'].'千卡)';
                }
                $distribution['distributionList'] = json_decode($distribution['distributionList'], true);
                $distribution['recipe'] = [json_decode($distribution['recipe'], true)];
                $distribution['weightRatio'] = $weightRatio;

                $distribution['radio'] = CalculatUtil::calculateRadio($distribution['distributionList']);
                $distribution['oldRecipe'] = json_decode($distribution['oldRecipe'], true);

                /** 添加入缓存 */
                Cache::store('redis')->set(
                    sprintf(Constant::REDIS_HOT_CARD_TEMPLATE, $hotCardValue),
                    $distribution,
                    43200
                );
            }
        } else {
            $distribution = $temp;
        }

        return $distribution;
    }

    /**
     * 方法描述 获取目标食谱模板
     *
     * @author   zhd
     * @date 2021-03-09 15:16:30
     * @name time
     * @param $hotCardValue
     */
    public function targetRecipeTemplate($hotCardValue, $relOutpatientId)
    {

        // 1. 查询是否存在医院自定义的对应食谱模板
        $bloodSugarModel = new BloodSugarModel();
        $recipeList = $bloodSugarModel->selectCommon('t_recipe_template',
            [
                'calorie' => $hotCardValue,
                'rel_outpatient_id' => $relOutpatientId,
                'is_delete' => 0
            ], 'calorie, food_num foodNum, title, recipe, distribution_list distributionList, weight_ratio weightRatio, is_default isDefault, radio');

        $recipe = [
            'recipeList' => [],
            'defaultRecipe' => [],
            'computer' => []
        ];

        foreach ($recipeList as $item => $value) {
            $local = [
                'calorie' => $value['calorie'],
                'foodNum' => $value['foodNum'],
                'title' => $value['isDefault'] == 1 ? $value['title'] . '（医院模板）' : $value['title'],
                'recipe' => json_decode($value['recipe'], true),
                'distributionList' => json_decode($value['distributionList'], true),
                'weightRatio' => json_decode($value['weightRatio'], true),
                'isDefault' => $value['isDefault'],
                'radio' => json_decode($value['radio'], true),
            ];
            $recipe['recipeList'][] = $local;

            if ($value['isDefault'] == 1) {
                $recipe['defaultRecipe'] = $local;
            }
        }

        // 获取系统内置模板
        $computer = $this->hotCardTemplate($hotCardValue);
        $recipe['computer'] = [
            'calorie' => $hotCardValue,
            'foodNum' => $computer['weightRatio']['total_num']['num'],
            'title' => '内置模板（系统默认）',
            'recipe' => $computer['recipe'],
            'distributionList' => $computer['distributionList'],
            'weightRatio' => $computer['weightRatio'],
            'isDefault' => 1,
            'radio' => $computer['radio'],
        ];

        $recipe['oldRecipe'] = $computer['oldRecipe'];

        return $recipe;
    }
}
