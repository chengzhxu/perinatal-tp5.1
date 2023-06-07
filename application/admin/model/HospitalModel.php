<?php
/**
 * Author: sen
 * CreateTime: 2019/7/25 10:52
 */

namespace app\admin\model;

use think\Db;
use think\exception\DbException;
use think\Model;
use think\Paginator;

/**
 * Class HospitalModel
 *
 * @datetime    2019/8/15 17:57
 * @description : 医院信息
 * @package     app\admin\model
 * @property  int $id                   自增ID
 * @property string $name                 医院名称
 * @property string $province             省份
 * @property string $city                 城市
 * @property string $area                 区域
 * @property string $create_by            创建人
 * @property string $update_by            更新人
 * @property int $sort                 排序
 * @property string $qrcode_doctor_url    邀请医生二维码
 * @property string $qrcode_consumer_url  邀请妈妈二维码
 * @property int $sup_hospital_id      上级医院id
 * @property string $create_time          创建时间
 * @property int $is_delete            0:正常 1:删除
 * @property string $delete_time          删除时间
 * @property string $operate_remark       操作备注
 * @property string $update_time
 */
class HospitalModel extends Model
{
    protected $table = 't_hospital';


    //医院版本
    const VERSION_TYPE_TRIAL = 0;                           //试用版
    const VERSION_TYPE_PAY = 1;                             //医院付费版
    const VERSION_TYPE_CONSUMER_PAY = 2;                    //用户付费版
    const VERSION_TYPE_CLOSE = 3;                           //关闭版

    /**
     * @param        $where ['id'=>1,'is_delete'=>0]
     * @param string $pageSize 当前页数
     * @param string $page 当前页码
     * @param        $data     数据
     * @return Paginator
     * @throws DbException
     */
    public function get($where, $pageSize = '', $page = '', $data)
    {
        if ( !empty($data['name'])) {
            $where[] = ['name', "like", '%' . $data['name'] . '%'];
        }
        if ( !empty($data['province'])) {
            $where[] = ['province', "like", '%' . $data['province'] . '%'];
        }

        $res = Db::name('config')
            ->name($this->table)
            ->where($where)
            ->field('id,name,province,city,area,sup_hospital_id,qrcode_doctor_url,qrcode_consumer_url')
            ->order('sort desc, create_time desc')
            ->paginate($pageSize, FALSE, ['page' => $page]);

        return $res;
    }

    /**
     * @param $where
     * @return array|\PDOStatement|string|\think\Collection
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws DbException
     */
    public function getHospital($where, $pageSize, $page)
    {
        $res = Db::name('config')
            ->name($this->table)
            ->where($where)
            ->field('id,name,province,city,area,sup_hospital_id,qrcode_doctor_url,qrcode_consumer_url')
            ->order('create_time desc,sort')
            ->paginate($pageSize, FALSE, ['page' => $page]);

        //            ->select();

        return $res;
    }

    /**
     * @param $where
     * @return array|\PDOStatement|string|\think\Collection
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws DbException
     */
    public function getHospitalByDoctor($where)
    {
        $res = Db::name('config')
            ->name($this->table)
            ->where($where)
            ->field('id,name,province,city,area,sup_hospital_id,qrcode_doctor_url,qrcode_consumer_url')
            ->order('create_time desc,sort')
            ->select();

        return $res;
    }


    /**
     * @param     $id
     * @param int $type type:1：返回医院信息 2：只返回需要的医院id数组
     * @return array|\PDOStatement|string|\think\Collection
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws DbException
     */
    public function hospitalInfo($id, $name, $type = 1, $pageSize, $pages)
    {
        $flag   = TRUE;
        $where  = ['is_delete' => 0, 'id' => $id];
        $idlist = [];
        $list   = [];

        $data = $this->getHospitalByDoctor($where);
        foreach ($data as $k => $v) {
            $idlist[] = $v['id'];
            $list[]   = $v['id'];
        }
        //查看子级医院是否
        while ($flag) {
            $where = [
                ['is_delete', '=', 0],
                ['sup_hospital_id', 'in', $idlist],
                ['name', 'like', "%{$name}%"],
            ];
            //没有退出查询
            $data = $this->getHospital($where, $pageSize, $pages);
            if (empty($data)) {
                $flag = FALSE;
            } else {
                //有 替换之前查询的条件
                $idlist = [];
                foreach ($data as $k => $v) {
                    $idlist[] = $v['id'];
                    array_push($list, $v['id']);
                }
            }
            if (empty($data)) {
                $flag = FALSE;
            }
        };

        if ($type == 2) {
            return $list;
        } else {
            $hosWhere = [
                ['is_delete', '=', 0],
                ['id', 'in', $list],
            ];

            //获取医院信息
            return $this->getHospital($hosWhere, $pageSize, $pages);
        }
    }

    /**
     * @param     $id
     * @param int $type type:1：返回医院信息 2：只返回需要的医院id数组
     * @return array|\PDOStatement|string|\think\Collection
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws DbException
     */
    public function hospitalInfoByDoctor($id, $type = 1)
    {
        $flag   = TRUE;
        $where  = ['is_delete' => 0, 'id' => $id];
        $idlist = [];
        $list   = [];

        $data = $this->getHospitalByDoctor($where);
        foreach ($data as $k => $v) {
            $idlist[] = $v['id'];
            $list[]   = $v['id'];
        }
        //查看子级医院是否
        while ($flag) {
            $where = [
                ['is_delete', '=', 0],
                ['sup_hospital_id', 'in', $idlist],
            ];
            //没有退出查询
            $data = $this->getHospitalByDoctor($where);
            if (empty($data)) {
                $flag = FALSE;
            } else {
                //有 替换之前查询的条件
                $idlist = [];
                foreach ($data as $k => $v) {
                    $idlist[] = $v['id'];
                    array_push($list, $v['id']);
                }
            }
            if (empty($data)) {
                $flag = FALSE;
            }
        };

        if ($type == 2) {
            return $list;
        } else {
            $hosWhere = [
                ['is_delete', '=', 0],
                ['id', 'in', $list],
            ];

            //获取医院信息
            return $this->getHospitalByDoctor($hosWhere);
        }
    }

    /**
     * 方法描述 : 医院信息
     *
     * @param $data : 数据
     * @param $page : 分页
     * @param $pageSize : 每页多少条
     * @return Paginator
     * @throws DbException
     * @author   rule
     * @datetime 2019/8/23 17:58
     *
     */
    public function hospitalList($data, $page, $pageSize)
    {
        $map = [];
        if ( !empty($data['name'])) {
            $map[] = ['t1.name', "like", '%' . $data['name'] . '%'];
        }
        if ( !empty($data['province'])) {
            $map[] = ['t1.province', "like", '%' . $data['province'] . '%'];
        }
        if ( !empty($data['id'])) {
            $map[] = ['t1.id', "in", $data['id']];
        }
        if ( !empty($data['subName'])) {
            $map[] = ['t2.name', "like", '%' . $data['subName'] . '%'];
        }

        $res = Db::name($this->table)
            ->alias("t1")
            ->field("t1.*, t2.name subName, roleList.role_name roleName")
            ->join("t_hospital t2", "t1.sup_hospital_id = t2.id", "left")
            ->join('t_hospital_role hospitalRole', 'hospitalRole.hospital_id = t1.id', 'left')
            ->join('t_role_list roleList', 'roleList.id = hospitalRole.role_id', 'left')
            ->where($map)
            ->where("t1.is_delete = 0 and t1.op_status = 0")
            ->order("t1.id", "desc")
            ->paginate($pageSize, FALSE, ['page' => $page]);

//        echo $res; exit;

        return $res;
    }

    /**
     * 方法描述  : 所有医院信息
     *
     *
     * @return array
     * @throws DbException
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @author   rule
     * @datetime 2019/8/27 20:27
     *
     */
    public function hospitalAll()
    {
        $res = Db::name($this->table)
            ->where("is_delete = 0 and op_status = 0")
            ->select();

//        var_dump($res); exit;
        return $res;
    }

    public function getHospitalColumn($hospitalId)
    {

        return Db::name('t_column_hospital_permissions')
            ->alias('hospitalColumn')
            ->join('t_admin_column_permissions per', 'per.id = hospitalColumn.permissions_id')
            ->where(
                [
                    'hospitalColumn.is_delete'   => 0,
                    'per.is_delete'              => 0,
                    'hospitalColumn.hospital_id' => $hospitalId,
                ]
            )
            ->field('per.model_code modelCode')
            ->select();
    }

    public function queryDataDict($queryType, $where, $sort = 'asc', $field = '')
    {
        if ( !$field) $field = 'di.item_key,di.item_value,di.item_value1,di.item_value2';

        $subSql = Db::name('t_sys_dict_item')
            ->alias('di')
            ->join('t_sys_dict_new dn', 'di.dict_id = dn.id')
            ->where('dn.code', $queryType)
            ->where('di.is_delete', 0)
            ->where('dn.is_delete', 0)
            ->where('di.op_status', 0)
            ->where('dn.op_status', 0)
            ->where($where)
            ->order('sort', $sort)
            ->field($field)
            ->select();

        return $subSql;
    }


    public function queryDataDictArr($where, $sort = 'asc')
    {
        if ( !$where) return [];

        $subSql = Db::name('t_sys_dict_item')
            ->alias('di')
            ->join('t_sys_dict_new dn', 'di.dict_id = dn.id')
            ->where('di.is_delete', 0)
            ->where('dn.is_delete', 0)
            ->where('di.op_status', 0)
            ->where('dn.op_status', 0)
            ->where($where)
            ->order('sort', $sort)
            ->field('di.item_key itemKey,di.item_value itemValue,dn.code')
            ->select();

        return $subSql;
    }


    public function getPermissionLimit($queryType, $where, $sort = 'asc')
    {
        $subSql = Db::name('t_sys_dict_item')
            ->alias('di')
            ->join('t_sys_dict_new dn', 'di.dict_id = dn.id')
            ->join('t_center_permission_limit limit', 'limit.center_value = di.item_value')
            ->where('dn.code', $queryType)
            ->where('di.is_delete', 0)
            ->where('dn.is_delete', 0)
            ->where('limit.is_delete', 0)
            ->where($where)
            ->order('sort', $sort)
            ->field('di.item_key centerValue, limit.time_limit timeLimit')
            ->select();

        return $subSql;
    }

    public function insertBatchPermission($hospitalId, $centerValue)
    {

        return Db::query("
        INSERT INTO t_log_center_permission(operation_token, doctor_id, consumer_id, center_value)
SELECT 'admin', 0, consumerInfo.id, '$centerValue' FROM `t_wx_consumer_info` consumerInfo JOIN (
SELECT DISTINCT attention_user FROM t_attention WHERE attention_source IN (
SELECT id FROM t_hospital_outpatient WHERE hospital_id = $hospitalId AND is_delete = 0 AND op_status = 0
) AND source_type = 3 AND user_type = 2
) attention ON consumerInfo.id = attention.attention_user WHERE consumerInfo.is_evaluation = 1; ;
        ");
    }

    public function updateBatchPermission($hospitalId)
    {
        return Db::query("
        UPDATE t_log_center_permission permission JOIN (
SELECT DISTINCT attention_user FROM t_attention WHERE attention_source IN (
SELECT id FROM t_hospital_outpatient WHERE hospital_id = $hospitalId AND is_delete = 0 AND op_status = 0
) AND source_type = 3 AND user_type = 2
) attention ON permission.consumer_id = attention.attention_user SET is_delete = 1;
        ");
    }


    //获取 Consumer 所属医院信息
    public function findConsumerHospitalIfo($consumerId = 0, $field = ['*'])
    {
        if ( !$consumerId) return [];

        return Db::name('t_hospital')->alias('hospital')
            ->join('t_hospital_outpatient hospitalOutpatient', 'hospitalOutpatient.hospital_id = hospital.id')
            ->join('t_attention attention', 'attention.attention_source = hospitalOutpatient.id and hospitalOutpatient.is_delete = 0')
            ->join('t_wx_consumer_info consumer', 'consumer.id = attention.attention_user and attention.is_delete = 0')
            ->join('t_outpatient outpatient', 'outpatient.id = hospitalOutpatient.outpatient_id and outpatient.is_delete = 0')
            ->where(['consumer.id' => $consumerId])
            ->order('attention.attention_time desc')
            ->field($field)
            ->find();
    }

    public function findHospitalByMobile($mobile = '', $field = 'hospital.*')
    {
        if ( !$mobile) return [];

        return Db::name('t_hospital')->alias('hospital')
            ->join('t_hospital_outpatient hospitalOutpatient', 'hospitalOutpatient.hospital_id = hospital.id')
            ->join('t_attention attention', 'attention.attention_source = hospitalOutpatient.id and hospitalOutpatient.is_delete = 0')
            ->join('t_wx_consumer_info consumer', 'consumer.id = attention.attention_user and attention.is_delete = 0')
            ->join('t_outpatient outpatient', 'outpatient.id = hospitalOutpatient.outpatient_id and outpatient.is_delete = 0')
            ->where(['consumer.mobile' => $mobile])
            ->order('attention.attention_time desc')
            ->field($field)
            ->find();
    }


    //获取 Consumer 所属医院信息
    public function findHospitalConsumer($mobile = NULL, $hospitalId = 0, $field = ['*'])
    {
        if ( !$mobile || !$hospitalId) return [];

        $where = [
            'consumer.mobile' => $mobile,
            'hospital.id'     => $hospitalId
        ];

        return Db::name('t_hospital')->alias('hospital')
            ->join('t_hospital_outpatient hospitalOutpatient', 'hospitalOutpatient.hospital_id = hospital.id')
            ->join('t_attention attention', 'attention.attention_source = hospitalOutpatient.id and hospitalOutpatient.is_delete = 0')
            ->join('t_wx_consumer_info consumer', 'consumer.id = attention.attention_user and attention.is_delete = 0')
            ->join('t_outpatient outpatient', 'outpatient.id = hospitalOutpatient.outpatient_id and outpatient.is_delete = 0')
            ->where($where)
            ->order('attention.attention_time desc')
            ->field($field)
            ->find();
    }


    //获取门诊所属医院
    public function findHospitalByRelOutpatient($relOutpatientId = 0, $field = ['*'])
    {
        if ( !$relOutpatientId) return [];

        return Db::name('t_hospital')->alias('hospital')
            ->join('t_hospital_outpatient hospitalOutpatient', 'hospitalOutpatient.hospital_id = hospital.id')
            ->where(['hospitalOutpatient.id' => $relOutpatientId])
            ->field($field)
            ->find();
    }

    //获取医院所有门诊
    public function getOutpatientsByHospital($hospitalId = 0, $field = ['*'])
    {
        if ( !$hospitalId) return [];

        $where = [
            'hospital.id'                  => $hospitalId,
            'outpatient.is_delete'         => 0,
            'outpatient.op_status'         => 0,
            'hospitalOutpatient.is_delete' => 0,
            'hospitalOutpatient.op_status' => 0,
        ];

        return Db::name('t_outpatient')->alias('outpatient')
            ->join('t_hospital_outpatient hospitalOutpatient', 'hospitalOutpatient.outpatient_id = outpatient.id')
            ->join('t_hospital hospital', 'hospital.id = hospitalOutpatient.hospital_id')
            ->where($where)
            ->field($field)
            ->select();
    }

}