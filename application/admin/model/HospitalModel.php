<?php
/**
 * Author: sen
 * CreateTime: 2019/7/25 10:52
 */


namespace app\admin\model;


use think\Db;

class HospitalModel
{
    private $hospital_table = 't_hospital';

    /**
     * @param $where ['id'=>1,'is_delete'=>0]
     * @param $pageSize 当前页数
     * @param $page 当前页码
     * @return \think\Paginator
     * @throws \think\exception\DbException
     */
    public function get($where, $pageSize = '', $page = '')
    {
        $res = Db::name('config')
            ->name($this->hospital_table)
            ->where($where)
            ->field('id,name,province,city,area,sup_hospital_id,qrcode_doctor_url,qrcode_consumer_url')
            ->order('sort,create_time desc')
            ->paginate($pageSize, false, ['page' => $page])
            ->toArray();
        return $res;
    }

    /**
     * @param $where
     * @return array|\PDOStatement|string|\think\Collection
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     */
    public function getHospital($where)
    {
        $res = Db::name('config')
            ->name($this->hospital_table)
            ->where($where)
            ->field('id,name,province,city,area,sup_hospital_id,qrcode_doctor_url,qrcode_consumer_url')
            ->order('create_time desc,sort')
            ->select();
        return $res;
    }


    /**
     * @param $id
     * @param int $type type:1：返回医院信息 2：只返回需要的医院id数组
     * @return array|\PDOStatement|string|\think\Collection
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     */
    public function hospitalInfo($id, $type = 1)
    {
        $flag = true;
        $where = ['is_delete' => 0, 'id' => $id];
        $idlist = [];
        $list = [];

        $data = $this->getHospital($where);
        foreach ($data as $k => $v) {
            $idlist[] = $v['id'];
            $list[] = $v['id'];
        }
        //查看子级医院是否
        while ($flag) {
            $where = [
                ['is_delete', '=', 0],
                ['sup_hospital_id', 'in', $idlist]
            ];
            //没有退出查询
            $data = $this->getHospital($where);
            if (empty($data)) {
                $flag = false;
            } else {
                //有 替换之前查询的条件
                $idlist = [];
                foreach ($data as $k => $v) {
                    $idlist[] = $v['id'];
                    array_push($list, $v['id']);
                }
            }
            if (empty($data)) {
                $flag = false;
            }
        };

        if ($type == 2) {
            return $list;
        } else {
            $hosWhere = [
                ['is_delete', '=', 0],
                ['id', 'in', $list]
            ];
            //获取医院信息
            return $this->getHospital($hosWhere);
        }

    }
}