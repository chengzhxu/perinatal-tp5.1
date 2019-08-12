<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    SysDictModel.php
 * @author      rule.huang <rule.huang@doctopia.com.cn>
 * @datetime    2019/8/6 13:38
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\admin\model;


use think\Db;
use think\Model;

/**
 * Class SysDictModel
 *
 * @datetime    2019/8/6 13:38
 * @description : 字典模型层
 * @package     app\admin\model
 * @property
 * @property string $name
 * @property string $code
 * @property string $description
 * @property string $operate_remark
 * @property string $create_by
 * @property string $update_by
 * @property int $op_status
 */
class SysDictNewModel extends Model
{

    protected $table = "t_sys_dict_new";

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
    public function dictList($data, $page, $pageSize) {
        $map = [];
        if (empty($data['name'])){
            $map['name'] = ["like",'%'.$data['name'].'%'];
        }
        if (empty($data['code'])){
            $map['code'] = ["like",'%'.$data['code'].'%'];
        }
        if (empty($data['description'])){
            $map['description'] = ["like",'%'.$data['description'].'%'];
        }

      $res =   Db::name($this -> table)
            -> where($map)
            ->paginate($pageSize, false, ['page' => $page])
            -> order("id", "desc");

      return $res;
    }
}