<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    OutpatientModel.php
 * @author      rule.huang <rule.huang@doctopia.com.cn>
 * @datetime    2019/9/26 16:29
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\admin\model;

use think\Db;
use think\Model;

/**
 * Class OutpatientModel
 *
 * @property int    $role_id         int(11)  角色id
 * @property string $outpatient_name 门诊名称
 * @property string $outpatient_level 门诊类别(1:一般门诊,2:保健门诊,3:急诊门诊))
 * @property int    $create_user_id  创建人
 * @property string $create_time     创建时间
 * @property int    $update_user_id  修改人
 * @property string $update_time     修改时间
 * @property int    $is_delete       是否删除：0否 1是删除
 * @property int    $op_status       业务操作状态（0:默认 1:删除）
 * @property string $op_update_time  业务更新时间
 * @datetime    2019/9/26 16:30
 * @author      rule
 * @description :
 * @package     app\admin\model
 */
class OutpatientModel extends Model
{
    protected $table = 't_outpatient';

    /**
     * 方法描述
     *
     * @author   rule
     * @datetime 2019/8/14 17:34
     *
     */
    public function outpatientList($data, $page, $pageSize)
    {
        $map = [];
        if (!empty($data['outpatientName'])) {
            $map[] = ['outpatient_name', "like", "%" . $data['outpatientName'] . "%"];
        }

        if (!empty($data['outpatientLevel'])) {
            $map[] = ['outpatient_level', "=", $data['outpatientLevel']];
        }

        $res = Db::name($this->table)
            ->where($map)
            ->whereRaw('is_delete = 0 and op_status = 0')
            ->paginate($pageSize, false, ['page' => $page]);

        return $res;
    }


    public function outpatientSelect($keyword = '', $page, $pageSize)
    {
        $map = [];
        if ($keyword) {
            $map[] = ['outpatient_name', "like", "%" . $keyword . "%"];
        }

        $field = 'id, outpatient_name name';
        $res = Db::name($this->table)
            ->where($map)
            ->whereRaw('is_delete = 0 and op_status = 0')
            ->field($field)
            ->paginate($pageSize, false, ['page' => $page])->toArray();

        return $res;
    }
}
