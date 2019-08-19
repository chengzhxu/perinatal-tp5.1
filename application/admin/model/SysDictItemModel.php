<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    SysDictItemModel.php
 * @author      rule.huang <rule.huang@doctopia.com.cn>
 * @datetime    2019/8/6 22:00
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\admin\model;



use think\Db;
use think\Model;

/**
 * Class SysDictItemModel
 *
 * @datetime    2019/8/6 22:00
 * @description : 数据字典条目
 * @package     app\admin\model
 * @property  int $id
 * @property  int $dict_id dictId
 * @property  string $item_key
 * @property  string $item_value
 * @property  int $sort
 * @property  string $operate_remark
 * @property int $create_by
 */
class SysDictItemModel extends Model
{

    protected $table = "t_sys_dict_item";


    /**
     * 方法描述 : 字典主表查询
     *
     * @param $data : 参数结果
     * @return mixed
     * @throws \think\exception\DbException
     * @author   rule
     * @datetime 2019/8/7 16:02
     *
     */
    public function dictItemList($data, $page, $pageSize) {
        $map = [];
        if (!empty($data['itemKey'])){
            $map['item_key'] = ["like",'%'.$data['itemKey'].'%'];
        }
        if (!empty($data['itemValue'])){
            $map['item_value'] = ["like",'%'.$data['itemValue'].'%'];
        }
        if (!empty($data['operateRemark'])){
            $map['operate_remark'] = ["like",'%'.$data['operateRemark'].'%'];
        }
        if (!empty($data['dictId'])){
            $map['dict_id'] = $data['dictId'];
        }

        $res =   Db::name($this -> table)
            -> where($map)
            -> order("sort", "desc")
            ->paginate($pageSize, false, ['page' => $page]);

        return $res;
    }
}