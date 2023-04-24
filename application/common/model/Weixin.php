<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @author      KevinJiao <kevin.jiao@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2019/5/6 14:26
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\common\model;

use think\Db;

class Weixin
{

    private static $instance;

    static function getInstance()
    {
        if (FALSE == (self::$instance instanceof self)) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    /*
     * 通用查询方法
     * */
    public function queryCommon($tablename, $where, $field)
    {
        $res = Db::name('config')
            ->name($tablename)
            ->where($where)
            ->field($field)
            ->find();

        return $res;
    }

    /*
     * 通用查询方法
     * */
    public function countCommon($tableName, $where)
    {
        $res = Db::table($tableName)
            ->where($where)
            ->count();

        return $res;
    }

    /*
     * 通用查询方法
     * */
    public function queryCommonOrder($tableName, $where, $field, $order)
    {
        $res = Db::name('config')
            ->name($tableName)
            ->where($where)
            ->field($field)
            ->order($order)
            ->find();

        return $res;
    }


    /*
     * 通用查询方法
     * */
    public function queryCommonsOrder($tableName, $where, $field, $order)
    {
        $res = Db::name('config')
            ->name($tableName)
            ->where($where)
            ->field($field)
            ->order($order)
            ->select();

        return $res;
    }


    //通用id查询方法
    public function selectInfoById($tableName, $where, $method, $order = 'sort asc')
    {
        return Db::connect('config')->name($tableName)->where($where)->order($order)->$method();
    }

    public function selectByPage($tableName, $field, $where, $page, $pageSize, $bind)
    {

        $spage    = ($page - 1) * $pageSize;
        $data     = Db::name('config')->query("select $field from $tableName where $where limit $spage,$pageSize", $bind);
        $pagesize = Db::name('config')->query(
            "select count(1) as pagesize from $tableName where $where limit $spage,$pageSize",
            $bind
        );

        return [
            'data' => $data,
            'page' => getPage($page, $pageSize, isset($pagesize[0]['pagesize']) ? $pagesize[0]['pagesize'] : 0),
        ];
    }

    /*
     * 通用查询方法
     * */
    public function selectCommon($tablename, $where = '', $field, $page, $pageSize, $order = '')
    {
        $res = Db::name($tablename)
            ->where($where)
            ->field($field)
            ->order($order)
            ->paginate($pageSize, FALSE, ['page' => $page]);

        return $res;
    }

    /*
     * 通用插入方法
     * */
    public function insertCommon($tablename, $data)
    {
        return Db::name('config')->name($tablename)->insertGetId($data);
    }

    /*
     * 通用批量插入方法
     * */
    public function insertAllCommon($tablename, $data)
    {
        return Db::name('config')->name($tablename)->insertAll($data);
    }

    /*
     * 通用更新方法
     * */
    public function updateCommon($tablename, $where, $data)
    {
        return Db::name('config')
            ->name($tablename)
            ->where($where)
            ->update($data);
    }

    /**
     * 通用查询数据字典
     */
    public function queryDataDict($queryType, $page = 1, $pageSize = 15, $sort = 'asc', $where = [])
    {
        $field = 'di.id itemId,dn.id dictId,di.item_key,di.item_value,di.sort,di.item_value1,di.item_value2,
                    di.question_num questionNum, di.need_times needTimes, di.item_desc itemDesc, di.item_icon itemIcon, 
                    di.sub_item_key subItemKey';

        $subSql = Db::name('t_sys_dict_item')
            ->alias('di')
            ->join('t_sys_dict_new dn', 'di.dict_id = dn.id')
            ->where('dn.code', $queryType)
            ->where('di.is_delete', 0)
            ->where('di.op_status', 0)
            ->where('dn.is_delete', 0)
            ->where('dn.op_status', 0)
            ->where($where)
            ->order('sort', $sort)
            ->field($field)
            ->paginate($pageSize, FALSE, ['page' => $page]);

        return $subSql;
    }

    /*
     * 推送信息入库
     * */
    public function insertPushLogs($openid, $type, $params, $wxcreatetime = 0)
    {
        if (empty($params)) {  //微信回调的时候必须有参数值
            return '0'; // 系统错误
        }

        if ($type == 9) {
            //微信事件推送，这时候要判断是否存在log
            $startTime = $wxcreatetime - 3;
            $endTime   = $wxcreatetime + 3;

            $sql = "SELECT id FROM t_log_push WHERE type = $type AND params = '" . $params
                . "' AND (wxmsg_createtime BETWEEN $startTime AND $endTime)";

            $res = Db::name('config')->query($sql);

            if ( !empty($res)) {
                return '9';
            }
        }

        $data = [
            'openid'           => $openid, //'被推送者的OPNEID'
            'type'             => $type,  //'1：txt；2：image；9：微信事件推送',
            'params'           => $params,  //'推送参数'
            'wxmsg_createtime' => $wxcreatetime,
        ];

        $resinsert = Db::name('config')->name('t_log_push')->insert($data);
        if ( !empty($resinsert)) {
            return '1'; // insert ok
        } else {
            return '9999'; // 系统错误
        }
    }

    public function selectDocInfo($openid)
    {
        return Db::name('config')->query(
            '
SELECT 
  doctorInfo.*, 
  userInfo.nickname, 
  userInfo.openid, 
  userInfo.unionid, 
  userInfo.user_type, 
  userInfo.subscribe_status, 
  userInfo.subscribe_time, 
  userInfo.unsubscribe_time, 
  userInfo.is_delete,
  outpatient.outpatient_name outpatientName,
  houtpatient.id relOutpatientId,
  houtpatient.outpatient_id outpatientId,
  houtpatient.address relOutpatientAddress,
  hospital.id hospitalId,
  hospital.name hospitalName,
  hospital.version_type hospitalVersionType
FROM 
  `t_wx_doctor_info` doctorInfo 
  JOIN `t_wx_user_info` userInfo ON doctorInfo.user_id = userInfo.id 
  left join t_hospital hospital on doctorInfo.hospital_id = hospital.id and hospital.is_delete = 0 and hospital.op_status = 0
  left join t_outpatient outpatient on outpatient.id = doctorInfo.department_id and outpatient.is_delete = 0
  left join t_hospital_outpatient  houtpatient on houtpatient.outpatient_id = outpatient.id and 
        doctorInfo.department_id = houtpatient.outpatient_id and houtpatient.hospital_id = hospital.id and houtpatient.is_delete = 0
WHERE doctorInfo.is_delete = 0 
  AND userInfo.is_delete = 0 
  AND userInfo.user_type = 0 
  AND userInfo.openid = ? ',
            [$openid]
        );
    }

    public function selectConInfo($openid)
    {
        $sql = "SELECT 
              consumerInfo.*, 
              userInfo.nickname, 
              userInfo.openid, 
              userInfo.unionid, 
              userInfo.user_type, 
              userInfo.subscribe_status, 
              userInfo.subscribe_time, 
              userInfo.unsubscribe_time, 
              userInfo.is_delete, 
              userInfo.head_img_url, 
              ifnull(warning.weight_warning, 0) weightWarning,
              warning.remark remark 
            FROM 
              `t_wx_consumer_info` consumerInfo 
              JOIN `t_wx_user_info` userInfo ON consumerInfo.user_id = userInfo.id 
              LEFT JOIN t_consumer_warning warning ON warning.consumer_id = consumerInfo.id AND warning.is_delete = 0 AND warning.op_status = 0 
            WHERE consumerInfo.is_delete = 0 
              AND userInfo.is_delete = 0 
              AND userInfo.user_type = 1 ";

        if (is_numeric($openid)) {
            $sql .= " and consumerInfo.id = '{$openid}'";
        } else {
            $sql .= " and userInfo.openid = '{$openid}'";
        }

        return Db::name('config')->query($sql);
    }

    public function selectHosOut($doctorId)
    {
        return Db::name('t_wx_doctor_info')
            ->alias('doctorInfo')
            ->join('t_hospital_outpatient hosOut', 'hosOut.hospital_id = doctorInfo.hospital_id AND doctorInfo.department_id = hosOut.outpatient_id')
            ->join('t_hospital hospital', 'hospital.id = hosOut.hospital_id')
            ->join('t_outpatient outpatient', 'outpatient.id = hosOut.outpatient_id')
            ->where(
                [
                    'doctorInfo.id'        => $doctorId,
                    'hosOut.is_delete'     => 0,
                    'hosOut.op_status'     => 0,
                    'doctorInfo.is_delete' => 0,
                    'hospital.op_status'   => 0,
                    'hospital.is_delete'   => 0,
                    'outpatient.op_status' => 0,
                    'outpatient.is_delete' => 0,
                ]
            )
            ->field('hosOut.id hosOutId, hospital.id hospitalId, hospital.name hospitalName, outpatient.outpatient_name outpatientName')
            ->find();
    }

    public function selectOutpatientInfo($relOutpatientId)
    {

        return Db::name('t_hospital_outpatient')
            ->alias('hospitalOutpatient')
            ->join('t_outpatient outpatient', 'hospitalOutpatient.outpatient_id = outpatient.id')
            ->where(
                [
                    'hospitalOutpatient.is_delete' => 0,
                    'hospitalOutpatient.op_status' => 0,
                    'outpatient.is_delete'         => 0,
                    'outpatient.op_status'         => 0,
                    'hospitalOutpatient.id'        => $relOutpatientId,
                ]
            )
            ->field('outpatient.outpatient_name outpatientName')
            ->find();
    }


    public function queryBySql($sql = '')
    {
        if ( !$sql) return [];

        return Db::name('config')->query($sql);
    }

    public function findConsumerByUnionid($unionid, $field = '*')
    {
        if ( !$unionid) return [];

        $sql = "select {$field} from t_wx_consumer_info consumer 
                inner join t_wx_user_info wx on wx.id = consumer.user_id 
                where consumer.is_delete = 0 and wx.user_type = 1 and wx.is_delete = 0 
                and wx.unionid = '{$unionid}' and wx.subscribe_status = 1 order by wx.subscribe_time desc limit 1 ";

        $res = $this->queryBySql($sql);

        return $res ? $res[0] : [];
    }
}