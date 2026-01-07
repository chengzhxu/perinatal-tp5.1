<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    SysDictModel.php
 * @author      rule.huang <rule.huang@doctopia.com.cn>
 * @datetime    2019/8/5 19:45
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\common\model;

use think\Db;
use think\Model;

/**
 * Class SysDictModel
 *
 * @datetime    2019/8/5 19:45
 * @description : 字典表
 * @package     app\common\model
 * @property
 */
class SysDictModel extends Model
{

    protected $table = "sys_dict_item";


    /**
     * 方法描述 : 返回结果信息
     *
     * @param $dictLabel : 字典入参key值信息
     * @return array|false|\PDOStatement|string|\think\Collection
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     * @author   rule
     * @datetime 2019/8/5 19:53
     *
     */
    public function commonDict($dictLabel)
    {
        $res = Db::table("t_sys_dict_item")
            ->alias("item")
            ->field("item.item_value name, item_key code")
            ->join("t_sys_dict_new new", "new.id = item.dict_id", "INNER")
            ->where("new.is_delete = 0 and item.is_delete = 0")
            ->where("new.code", $dictLabel)
            ->select();

        return $res;
    }


    public function searchDictList($dictLabel, $page = 1, $pageSize = 10)
    {
        $res = Db::table("t_sys_dict_item")
            ->alias("item")
            ->field("item.*")
            ->join("t_sys_dict_new new", "new.id = item.dict_id", "INNER")
            ->where("new.is_delete = 0 and item.is_delete = 0 and item.op_status = 0")
            ->where("new.code", $dictLabel)
            ->order('item.sort','asc')
            ->page($page,$pageSize)
            ->select();

        return $res;
    }
}