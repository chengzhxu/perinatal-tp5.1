<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2020/9/10 13:52
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\doctor\model;


use think\Db;

class RecipeModel
{

    public function recipeList($calorie, $title, $category, $relOutpatientId, $page, $pageSize)
    {

        $table = Db::table('t_recipe_template');
        if ($calorie != '') {
            $calorie != '无' ? $table->where('calorie', '=', $calorie) : $table->where('calorie', 'null');
        }

        if ($title != '') {
            $table->where('title', 'like', '%' . $title . '%');
        }

        if ($category != '') {
            $table->where('category', '=', $category);
        }

        $table->where(['is_delete' => 0, 'rel_outpatient_id' => $relOutpatientId]);
        $table->field('id templateId, calorie, title, is_default isDefault, recipe, category, remark');

        return $table->paginate($pageSize, false, ['page' => $page]);
    }
}