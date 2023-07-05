<?php

namespace app\doctor\service;

use app\admin\model\DocInfoModel;
use app\common\model\Weixin;
use app\common\model\WxConsumerInfoModel;
use app\common\repo\PermissionsRepo;
use app\doctor\model\MedicalCommunityModel;
use app\doctor\model\MedicalCommunityRecordModel;
use app\utils\Constant;
use app\utils\DateUtil;
use app\utils\ExcelUtil;
use app\utils\QrCodeUtil;
use think\Db;
use think\facade\Log;

class MedicalCommunityService
{
    use QrCodeUtil;

    private $defaultMcPassword = '123456';

    /**
     * 获取医共体列表
     */
    public function getCommunityList(array $params)
    {
        Log::record('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", 'log', ['params' => json_encode($params)]);
        try {
            $page       = !empty($params['page']) ? $params['page'] : 1;
            $pageSize   = !empty($params['pageSize']) ? $params['pageSize'] : 10;
            $isDownload = !empty($params['isDownload']) ? $params['isDownload'] : 0;            //下载

            if (empty($params['hospitalId'])) return ['code' => 710001, 'msg' => '医院信息获取失败'];

            $where = [['hospital_id', '=', $params['hospitalId']]];
            if ( !empty($params['id'])) $where[] = ['id', '=', $params['id']];
            if ( !empty($params['name'])) $where[] = ['name', 'like', '%' . $params['name'] . '%'];
            if ( !empty($params['province'])) $where[] = ['province', '=', $params['province']];
            if ( !empty($params['city'])) $where[] = ['city', '=', $params['city']];
            if ( !empty($params['area'])) $where[] = ['area', '=', $params['area']];

            $field = ['id', 'name', 'province', 'city', 'area', 'qrcode_url as qrcodeUrl', 'status'];
            list($list, $idRes) = (new MedicalCommunityRecordModel())->getCommunityRecord($where, $field, $page, $pageSize);
            $idArr = $idRes ? array_column($idRes, 'id') : [];

            if ($isDownload) return $this->downloadMcConsumer($idArr);

            $mdIdArr = array_column($list, 'id');
            list($todayMcRes, $todayCount, $totalCount) = $this->getMcConsumerByMc($mdIdArr, $idArr, date('Y-m-d'));
            foreach ($list as &$row) {
                $row['todayCount'] = !empty($todayMcRes[$row['id']]) ? $todayMcRes[$row['id']] : 0;
            }

            $result = [
                'total'      => count($idArr),
                'list'       => $list,
                'todayCount' => $todayCount,
                'totalCount' => $totalCount,
                'page'       => $page,
                'pageSize'   => $pageSize
            ];

            return ['code' => 200, 'msg' => '', 'data' => $result];
        } catch (\Exception $e) {
            Log::error('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", ['message:' => $e->getMessage()]);

            return ['code' => $e->getCode(), 'msg' => $e->getMessage()];
        }
    }

    /**
     * 导出医共体引流用户数据
     */
    private function downloadMcConsumer($mcId = NULL, $hospitalId = 0, $startData = '', $endData = '')
    {
        $header = [
            'consumerId'     => '患者ID',
            'consumerName'   => '患者姓名',
            'groupLabel'     => 'GDM情况',
            'birthDate'      => '患者出生日期',
            'age'            => '患者年龄',
            'pregnancyState' => '患者孕育状态',
            'dueState'       => '患者孕育阶段',
            'lastMenstrual'  => '末次生理期',
            'dueDate'        => '预产期',
            'crDate'         => '扫码日期',
            'crTime'         => '扫码时间',
            'regDate'        => '围产注册日期',
            'regTime'        => '围产注册时间',
            'hospitalName'   => '所属医院',
            'departmentName' => '所属科室',
            'mcName'         => '来源医共体'
        ];

        $result = $this->getExportMcData($mcId, $hospitalId, $startData, $endData);
        print_r($result);exit();
        $fileName = '医共体引流用户数据';
        $excel    = new \PHPExcel();
        $excel->setActiveSheetIndex(0);
        // 设置工作表名
        $excel->getActiveSheet()->setTitle($fileName);

        $startRow = 2;
        ExcelUtil::writeHead($header, $excel);

        ExcelUtil::write($header, $result, $excel, $startRow);

        $fileName .= date('Y-m-d') . '.csv';

        $objWriter = new \PHPExcel_Writer_CSV($excel);
        $objWriter->setUseBOM(TRUE);
        ob_get_contents() && ob_end_clean();
        header("Content-Type: application/force-download");
        header("Content-Type: application/octet-stream");
        header("Content-Type: application/download");
        header('Content-Type: application/vnd.ms-excel; charset=gb18030');
        header('Content-Disposition:inline;filename=' . $fileName);
        $objWriter->save('php://output');
        exit;
    }


    /**
     * 查询要下载的医共体数据
     */
    private function getExportMcData($mcId = NULL, $hospitalId = 0, $startDate = '', $endData = '')
    {
        if ( !$mcId && !$hospitalId) return [];

        $sql = " select cast(consumerInfo.id  as  char) as consumerId, consumerInfo.real_name as consumerName, 
                    DATE_FORMAT(consumerInfo.birth_date,'%Y-%m-%d')  as birthDate,
                    TIMESTAMPDIFF(YEAR,consumerInfo.birth_date,CURDATE()) as age,
                    (case when consumerInfo.pregnancy_state='pregnant' then '孕期' 
                        when consumerInfo.pregnancy_state='progestation' then '孕前'
                        end) as pregnancyState,
                    case 
                        when consumerInfo.due_date > (curdate() + interval 280 day) then '备孕中'
                        when consumerInfo.due_date <= (curdate() + interval 280 day) and consumerInfo.due_date > (curdate() + interval 196 day) then '孕早期'
                        when consumerInfo.due_date <= (curdate() + interval 196 day) and consumerInfo.due_date > (curdate() + interval 91 day) then '孕中期'
                        when consumerInfo.due_date <= (curdate() + interval 91 day) and consumerInfo.due_date > (curdate()) then '孕晚期'
                        when consumerInfo.due_date <= (curdate()) and consumerInfo.due_date > (curdate() - interval 6 month) then '0-6个月'
                        when consumerInfo.due_date < curdate() - interval 6 month then '6个月+'
                        when consumerInfo.due_date is null then ''
                    end as dueState,
                    DATE_FORMAT(consumerInfo.last_menstrual,'%Y-%m-%d')  as lastMenstrual,
                    DATE_FORMAT(consumerInfo.due_date,'%Y-%m-%d')  as dueDate,
                    DATE_FORMAT(mcr.create_time,'%Y-%m-%d')  as crDate,
                    mcr.create_time crTime,
                    DATE_FORMAT(consumerInfo.reg_time,'%Y-%m-%d')  as regDate,
                    consumerInfo.reg_time as regTime,
                    hospital.name as hospitalName, 
                    outpatient.outpatient_name as departmentName, mc.name as mcName
                    from t_wx_consumer_info consumerInfo 
                    inner join t_attention attention on attention.attention_user = consumerInfo.`id` and attention.user_type = 2 and attention.is_delete = 0 
                    inner join t_hospital_outpatient hospitalOutpatient on attention.attention_source = hospitalOutpatient.id and hospitalOutpatient.is_delete = 0
                    inner join t_hospital hospital on hospitalOutpatient.hospital_id = hospital.id 
                    inner join t_outpatient outpatient on outpatient.id = hospitalOutpatient.outpatient_id
                    inner join t_hospital_medical_community_consumer_record mcr on mcr.consumer_id =  consumerInfo.`id` 
                    inner join t_hospital_medical_community_record mc on mc.id = mcr.mc_id 
                    where mcr.status = 1 ";

        if ($hospitalId) {
            $sql .= " and mcr.hospital_id = " . $hospitalId;
        } else {
            if (is_array($mcId)) {
                $mcIds = implode(',', $mcId);
                $sql   .= " and mc.id in ({$mcIds})";
            } else {
                $sql .= " and mc.id = " . $mcId;
            }
        }

        if ($startDate && $endData) $sql .= " and mcr.dw_date >= '{$startDate}' and mcr.dw_date <= '{$endData}'";

        $sql .= " group by consumerInfo.id";

        $result   = (new Weixin())->queryBySql($sql);
        $labelRes = $this->getConsumerLabel(array_column($result, 'consumerId'));
        foreach ($result as &$r) {
            $label    = !empty($labelRes[$r['consumerId']]) ? $labelRes[$r['consumerId']] : '';
            $labelStr = '其他';
            switch ($label) {
                case WxConsumerInfoModel::LOW_RISK_GROUP:
                    $labelStr = '低风险';
                    break;
                case WxConsumerInfoModel::HIGH_RISK_GROUP:
                    $labelStr = '高风险';
                    break;
            }
            $r['groupLabel'] = $labelStr;
        }

        return $result;
    }


    private function getMcConsumerByMc($pageMcIdArr = [], $allMcIdArr, $date = '')
    {
        $todayArr   = [];
        $todayCount = 0;                //今日引流数
        $totalCount = 0;                //合计引流数

        $model = new Weixin();
        if ($pageMcIdArr) {
            $mcIds = implode(',', $pageMcIdArr);
            $sql   = "select mc_id, count(id) as count from t_hospital_medical_community_consumer_record 
                        where mc_id in ({$mcIds}) and status = 1 ";
            if ($date) $sql .= " and dw_date = '{$date}' ";
            $sql      .= " group by mc_id";
            $todayRes = $model->queryBySql($sql);
            foreach ($todayRes as $_t) {
                $todayArr[$_t['mc_id']] = $_t['count'];
                $todayCount             += $_t['count'];
            }
        }

        if ($allMcIdArr) {
            $mcIds      = implode(',', $allMcIdArr);
            $totalSql   = "select count(id) as count from t_hospital_medical_community_consumer_record 
                        where mc_id in ({$mcIds}) and status = 1";
            $totalRes   = $model->queryBySql($totalSql);
            $totalCount = $totalRes ? $totalRes[0]['count'] : 0;
        }

        return [$todayArr, $todayCount, $totalCount];
    }


    /**
     * 医共体引流汇总
     */
    public function communitySummary(array $params)
    {
        try {
            if (empty($params['hospitalId']) && empty($params['id'])) return ['code' => 710001, 'msg' => '参数传入错误'];

            $table = 't_hospital_medical_community_consumer_record';
            $model = new Weixin();

            $where['status'] = 1;
            if ( !empty($params['id'])) {              //医共体引流汇总
                $where['mc_id'] = $params['id'];
            } else {                                    //医院引流汇总
                $where['hospital_id'] = $params['hospitalId'];
            }
            $totalCount       = $model->countCommon($table, $where);
            $where['dw_date'] = date('Y-m-d');
            $todayCount       = $model->countCommon($table, $where);

            return [
                'code' => 200,
                'msg'  => '',
                'data' => [
                    'todayCount' => $todayCount,
                    'totalCount' => $totalCount
                ]
            ];
        } catch (\Exception $e) {
            Log::error('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", ['message:' => $e->getMessage()]);

            return ['code' => $e->getCode(), 'msg' => $e->getMessage()];
        }
    }

    /**
     * 新增医院医共体
     */
    public function addCommunity(array $params)
    {
        Db::startTrans();
        Log::record('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", 'log', ['params' => json_encode($params)]);
        try {
            $vData = $this->validateCommunity($params);
            if (is_string($vData)) return ['code' => 710001, 'msg' => $vData];

            if (empty($params['relOutpatientId'])) return ['code' => 710001, 'msg' => '医院门诊信息获取失败'];
            if (empty($params['outpatientId'])) return ['code' => 710001, 'msg' => '医院科室信息获取失败'];

            $status = !empty($params['status']) ? $params['status'] : MedicalCommunityRecordModel::MEDICAL_COMMUNITY_STATUS_OPEN;
            if ($this->validateCommunityStatus($status) === FALSE) return ['code' => 710001, 'msg' => '状态值异常'];
            $vData['status'] = $status;

            $model = new Weixin();
            $table = 't_hospital_medical_community_record';
            if ($model->queryCommon($table, ['name' => $params['name'], 'hospital_id' => $params['hospitalId']], 'id')) {
                return ['code' => 710002, 'msg' => '医共体名称已存在，请重新填写'];
            }

            //检查医院医共体数量是否达到上限
            $mcbTable      = 't_hospital_medical_community';
            $hospitalWhere = ['hospital_id' => $params['hospitalId']];
            $mcb           = $model->queryCommon($mcbTable, $hospitalWhere, '*');
            if ( !$mcb) {          //默认配置
                $count     = config('app.hospital_medical_community_count') ?? 20;
                $usedCount = $model->countCommon($table, $hospitalWhere);
                $useCount  = $count - $usedCount;
            } else {
                $useCount = $mcb['total_count'] - $mcb['use_count'];
            }
            if ($useCount <= 0) return ['code' => 710002, 'msg' => '创建失败，您的医共体数量已达到上限'];

            $mcId = $model->insertCommon($table, $vData);
            if ( !$mcId) return ['code' => 710002, 'msg' => '医共体创建失败'];

            $mcSet = [];
            //todo 生成门诊二维码 & 创建后台用户
            $qrCode = $this->createCommunityQrCode($params['relOutpatientId'], $mcId);
            Log::record('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", 'log', ['qrCodeRes' => $qrCode]);
            if ( !$qrCode) return ['code' => 710002, 'msg' => '医共体二维码创建失败'];
            $mcSet['qrcode_url'] = $qrCode;

            $accountParams = [
                'mcName'       => $params['name'],
                'hospitalId'   => $params['hospitalId'],
                'outpatientId' => $params['outpatientId'],
                'account'      => $params['account'],
                'pwd'          => !empty($params['password']) ? $params['password'] : '',
                'rePwd'        => !empty($params['rePassword']) ? $params['rePassword'] : ''
            ];
            $doctorId      = $this->createCommunityAccount($accountParams);
            Log::record('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", 'log', ['doctorId' => $doctorId]);
            if ( !$doctorId || is_string($doctorId)) return ['code' => 710002, 'msg' => $doctorId];
            $mcSet['doctor_id'] = $doctorId;

            $model->updateCommon($table, ['id' => $mcId], $mcSet);
            if ($mcb) $model->updateCommon($mcbTable, $hospitalWhere, ['use_count' => $mcb['use_count'] + 1]);

            $result = [
                'password' => !empty($params['password']) ? $params['password'] : $this->defaultMcPassword
            ];

            Db::commit();
        } catch (\Exception $e) {
            Log::error('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", ['message:' => $e->getMessage()]);
            Db::rollback();

            return ['code' => $e->getCode(), 'msg' => $e->getMessage()];
        }

        return ['code' => 200, 'msg' => '', 'data' => $result];
    }


    /**
     * 更新医院医共体
     */
    public function updateCommunity(array $params)
    {
        try {
            $vData = $this->validateCommunity($params, TRUE);
            if (is_string($vData)) return ['code' => 710001, 'msg' => $vData];

            $table = 't_hospital_medical_community_record';
            $model = new Weixin();

            $where     = ['id' => $params['id']];
            $community = $model->queryCommon($table, $where, 'id, hospital_id');
            if ( !$community) return ['code' => 710002, 'msg' => '未找到对应的医共体信息'];
            if ($community['hospital_id'] != $params['hospitalId']) return ['code' => 710002, 'msg' => '该医共体不属于贵医院'];

            $existWhere = [
                ['name', '=', $params['name']],
                ['hospital_id', '=', $params['hospitalId']],
                ['id', '<>', $params['id']],
            ];
            if ($model->queryCommon($table, $existWhere, 'id')) {
                return ['code' => 710002, 'msg' => '医共体名称已存在，请重新填写'];
            }

            $vData['update_time'] = date('Y-m-d H:i:s');
            if ( !$model->updateCommon($table, $where, $vData)) return ['code' => 710002, 'msg' => '医共体更新失败'];

            return ['code' => 200, 'msg' => ''];
        } catch (\Exception $e) {
            Log::error('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", ['message:' => $e->getMessage()]);

            return ['code' => $e->getCode(), 'msg' => $e->getMessage()];
        }
    }

    /**
     * 获取医共体详情
     */
    public function findMedicalCommunity($id, $hospitalId)
    {
        try {
            if ( !$id) return ['code' => 710001, 'msg' => '参数传入失败'];

            $table = 't_hospital_medical_community_record';
            $model = new Weixin();

            $where     = ['id' => $id];
            $field     = 'id, name, province, city, area, qrcode_url as qrcodeUrl, status, doctor_id, hospital_id';
            $community = $model->queryCommon($table, $where, $field);
            if ( !$community) return ['code' => 710002, 'msg' => '未找到对应的医共体信息'];
            if ($community['hospital_id'] != $hospitalId) return ['code' => 710002, 'msg' => '该医共体不属于贵医院'];

            $cWHere            = ['mc_id' => $id, 'status' => 1];
            $cTable            = 't_hospital_medical_community_consumer_record';
            $totalCount        = $model->countCommon($cTable, $cWHere);
            $cWHere['dw_date'] = date('Y-m-d');
            $todayCount        = $model->countCommon($cTable, $cWHere);

            $mcAccount = '';           //医共体账户
            if ( !empty($community['doctor_id'])) {
                $doctor = $model->queryCommon('t_wx_doctor_info', ['id' => $community['doctor_id']], 'account');
                if ($doctor) $mcAccount = $doctor['account'];
            }
            unset($community['doctor_id']);
            $community['account'] = $mcAccount;

            $result = ['community' => $community, 'totalCount' => $totalCount, 'todayCount' => $todayCount];

            return ['code' => 200, 'msg' => '', 'data' => $result];
        } catch (\Exception $e) {
            Log::error('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", ['message:' => $e->getMessage()]);

            return ['code' => $e->getCode(), 'msg' => $e->getMessage()];
        }
    }


    private function validateCommunity(array $params, $isUpdate = FALSE)
    {
        if (empty($params['hospitalId'])) return '医院获取失败';
        if ( !$isUpdate) {
            if (empty($params['name'])) return '医共体名称不能为空';
            if (empty($params['province'])) return '医共体所属省份不能为空';
            if (empty($params['city'])) return '医共体所属城市不能为空';
            if (empty($params['area'])) return '医共体所属区不能为空';
        } else {
            if (empty($params['id'])) return '医共体ID不能为空';
        }

        $vData = [];
        if ( !empty($params['name'])) $vData['name'] = $params['name'];
        if ( !empty($params['province'])) $vData['province'] = $params['province'];
        if ( !empty($params['city'])) $vData['city'] = $params['city'];
        if ( !empty($params['area'])) $vData['area'] = $params['area'];
        if ( !empty($params['hospitalId'])) $vData['hospital_id'] = $params['hospitalId'];

        return $vData;
    }

    private function validateCommunityStatus($status)
    {
        $rules = [
            MedicalCommunityRecordModel::MEDICAL_COMMUNITY_STATUS_CLOSE,
            MedicalCommunityRecordModel::MEDICAL_COMMUNITY_STATUS_OPEN
        ];

        if (in_array($status, $rules)) return $status;

        return FALSE;
    }

    /**
     * 生成医共体二维码
     *
     * @param $relOutpatientId  门诊ID
     * @param int $mcId 医共体ID
     *
     * @return string
     */
    private function createCommunityQrCode($relOutpatientId = 0, $mcId = 0)
    {
        if ( !$relOutpatientId || !$mcId) return "";

        $sceneVal  = 'outpatient_' . $relOutpatientId . '_' . $mcId;
        $urlResult = $this->createParamTempQRCode($sceneVal, 4);
        $urlResult = json_decode($urlResult, TRUE);
        $qrRes     = $this->createQrcode($urlResult['qrcode_url']);

        return !empty($qrRes['msg']) ? $qrRes['msg'] : '';
    }


    /**
     * 创建医共体账号信息
     */
    private function createCommunityAccount(array $params)
    {
        $cols = ['mcName', 'hospitalId', 'outpatientId', 'account'];
        foreach ($cols as $col) {
            if (empty($params[$col])) return $col . '不能为空';
        }

        $pwd   = $params['pwd'];
        $rePwd = $params['rePwd'];

        if ( !$pwd && !$rePwd) $pwd = $rePwd = $this->defaultMcPassword;
        if ($pwd != $rePwd) return '密码与确认密码输入不一致';

        // 密码长度校验
        if (strlen($pwd) > 20 || strlen($pwd) < 6) return '密码长度为6-20个字符';
        // 校验密码中是否存在汉字
        if (preg_match(Constant::CHECK_CHINESE, $pwd) != 0) return '密码不能包含汉字';

        $model = new Weixin();

        $accountSql = "select id from t_wx_doctor_info where mobile = '" . $params['account'] . "' or account = '" . $params['account'] . "'";
        if ($model->queryBySql($accountSql)) return '账号已存在，请重新输入';

        $salt     = randomkeys(8);
        $password = md5($pwd . $salt);

        $userInfo   = [
            'nickname'         => $params['mcName'],
            'openid'           => str_replace('-', '', $this->uuid28()),
            'unionid'          => str_replace('-', '', $this->uuid28()),
            'user_type'        => 0,
            'country'          => '',
            'city'             => '',
            'province'         => '',
            'area'             => '',
            'subscribe_status' => 1,
            'subscribe_time'   => date('Y-m-d H:i:s', time()),
            'head_img_url'     => Constant::DOCTOR_CHAT_HEAD_IMAGE,
        ];
        $userInfoId = $model->insertCommon('t_wx_user_info', $userInfo);
        Log::record('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", 'log', ['userInfoId' => $userInfoId]);
        if ( !$userInfoId) return '账号关系创建失败';

        $doctor = [
            'real_name'        => $params['mcName'],
            'hospital_id'      => $params['hospitalId'],
            'department_id'    => $params['outpatientId'],
            'positional_id'    => Constant::MEDICAL_COMMUNITY_DEFAULT_CODE,
            'mobile'           => $params['account'],
            'password'         => $password,
            'salt'             => $salt,
            'verify_status'    => DocInfoModel::DOCTOR_STATUS_SUC,
            'account'          => $params['account'],
            'account_password' => $password,
            'user_id'          => $userInfoId,
            'account_type'     => Constant::MEDICAL_COMMUNITY_DEFAULT_CODE
        ];
        $docId  = $model->insertCommon('t_wx_doctor_info', $doctor);
        if ( !$docId) return "账号创建失败";

        //todo 分配医共体菜单权限
        $pWhere = ['doctorInfo.id' => $docId];
        if ( !PermissionsRepo::getDoctorPermissions($pWhere)) {
            if ( !$this->createMcMenuPermission($params['hospitalId'])) return '账号权限分配失败，请联系管理员';
        }

        return intval($docId);
    }


    /**
     * 分配医共体菜单权限
     */
    private function createMcMenuPermission($hospitalId)
    {
        if ( !$hospitalId) return FALSE;

        $model = new Weixin();

        //获取医共体字典ID
        $dictWhere = [
            'op_status' => 0,
            'is_delete' => 0,
            'item_key'  => Constant::MEDICAL_COMMUNITY_DEFAULT_CODE
        ];
        $dictItem  = $model->queryCommon('t_sys_dict_item', $dictWhere, 'id');
        Log::record('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", 'log', ['dictItem' => json_encode($dictItem)]);
        if ( !$dictItem) return FALSE;

        //获取菜单ID
        $permissionsWhere = [
            'model_code' => Constant::MEDICAL_COMMUNITY_DEFAULT_CODE,
            'is_delete'  => 0
        ];
        $permissions      = $model->queryCommon('t_permissions_list', $permissionsWhere, 'id');
        Log::record('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", 'log', ['permissions' => json_encode($permissions)]);
        if ( !$permissions) return FALSE;

        //获取医院用户角色
        $huWhere = [
            'hospital_id' => $hospitalId,
            'role_id'     => $dictItem['id'],
            'is_delete'   => 0
        ];
        $huRole  = $model->queryCommon('t_hospital_user_role', $huWhere, 'id');
        Log::record('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", 'log', ['huRole' => json_encode($huRole)]);
        if ( !$huRole) {
            $huId = $model->insertCommon('t_hospital_user_role', $huWhere);
        } else {
            $huId = $huRole['id'];
        }
        Log::record('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", 'log', ['huId' => $huId]);

        //获取医院角色权限
        $hupWhere = [
            'role_id'        => $huId,
            'permissions_id' => $permissions['id'],
            'is_delete'      => 0
        ];
        Log::record('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", 'log', ['hupWhere' => json_encode($hupWhere)]);
        if ( !$model->queryCommon('t_hospital_user_permissions', $hupWhere, 'id')) {
            if ( !$model->insertCommon('t_hospital_user_permissions', $hupWhere)) return FALSE;
        }

        return TRUE;
    }


    /**
     * 更新医共体状态
     */
    public function updateCommunityStatus(array $params)
    {
        try {
            if (empty($params['id'])) return ['code' => 710001, 'msg' => '医共体ID传入失败'];
            if ( !isset($params['status'])) return ['code' => 710001, 'msg' => '医共体状态传入失败'];
            if (empty($params['hospitalId'])) return ['code' => 710001, 'msg' => '医院获取失败'];

            if ($this->validateCommunityStatus($params['status']) === FALSE) return ['code' => 710001, 'msg' => '状态值异常'];

            $table = 't_hospital_medical_community_record';
            $model = new Weixin();
            $where = ['id' => $params['id'], 'hospital_id' => $params['hospitalId']];

            $community = $model->queryCommon($table, $where, 'id, hospital_id');
            if ( !$community) return ['code' => 710002, 'msg' => '为找到对应的医共体信息'];
            if ($community['hospital_id'] != $params['hospitalId']) return ['code' => 710002, 'msg' => '该医共体不属于贵医院'];

            if ( !$model->updateCommon($table, $where, ['status' => $params['status']])) {
                return ['code' => 710002, 'msg' => '更新医共体状态信息失败'];
            }

            return ['code' => 200, 'msg' => ''];
        } catch (\Exception $e) {
            Log::error('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", ['message:' => $e->getMessage()]);

            return ['code' => $e->getCode(), 'msg' => $e->getMessage()];
        }
    }

    /**
     * 记录医共体引流用户
     */
    public function addMedicalCommunityConsumer(array $params)
    {
        Log::record('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", 'log', ['params' => json_encode($params)]);
        try {
            if (empty($params['consumerId']) || empty($params['mcId'])) return ['code' => 710001, 'msg' => '参数传入异常'];

            $model   = new Weixin();
            $mcTable = 't_hospital_medical_community_record';
            $mc      = $model->queryCommon($mcTable, ['id' => $params['mcId']], '*');
            if ( !$mc) return ['code' => 710002, 'msg' => '未找到对一个的医共体信息'];

            $mccTable = 't_hospital_medical_community_consumer_record';
            $mcc      = $model->queryCommon($mccTable, ['consumer_id' => $params['consumerId']], 'id');
            //不存在， 添加记录
            if ( !$mcc) {
                $mccData = [
                    'hospital_id' => $mc['hospital_id'],
                    'mc_id'       => $params['mcId'],
                    'dw_date'     => date('Y-m-d'),
                    'consumer_id' => $params['consumerId'],
                    'status'      => $mc['status']
                ];
                $model->insertCommon($mccTable, $mccData);
            }

            return ['code' => 200, 'msg' => ''];
        } catch (\Exception $e) {
            Log::error('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", ['message:' => $e->getMessage()]);

            return ['code' => $e->getCode(), 'msg' => $e->getMessage()];
        }
    }


    /**
     * 医共体引流数据
     */
    public function getCommunityReport(array $params)
    {
        try {
            if (empty($params['id'])) return ['code' => 710001, 'msg' => '医共体ID传入失败'];

            $startDate  = !empty($params['startDate']) ? $params['startDate'] : '';
            $endDate    = !empty($params['endDate']) ? $params['endDate'] : '';
            $isDownload = !empty($params['isDownload']) ? $params['isDownload'] : 0;
            if ( !$startDate || !$endDate || strtotime($startDate) > strtotime($endDate)) {
                return ['code' => 710001, 'msg' => '请选择正确的时间'];
            }

            //下载
            if ($isDownload) $this->downloadMcConsumer($params['id'], 0, $startDate, $endDate);

            $type  = !empty($params['type']) ? $params['type'] : 'broken';
            $group = !empty($params['group']) ? $params['group'] : 'day';           //仅折线图

            if ($type == 'broken') {                 //折线
                $result = $this->tranceCommunityBrokenData($params['id'], $startDate, $endDate, $group);
            } else {                         //饼状
                $result = $this->tranceCommunityBreadData($params['id'], $startDate, $endDate);
            }

            if (is_string($result)) return ['code' => 710002, 'msg' => $result];

            return ['code' => 200, 'msg' => '', 'data' => $result];
        } catch (\Exception $e) {
            Log::error('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", ['message:' => $e->getMessage()]);

            return ['code' => $e->getCode(), 'msg' => $e->getMessage()];
        }
    }


    /**
     * 折线数据
     */
    private function tranceCommunityBrokenData($mcId = 0, $startDate, $endDate, $group = 'day')
    {
        try {
            $table = 't_hospital_medical_community_consumer_record';
            $sql   = '';
            switch ($group) {                //分组
                case "day":                 //天
                    if (DateUtil::strDateDiff($endDate, $startDate) > 90) return '按日查询日期跨度不能超过90天';
                    $sql = "select group_concat(consumer_id) consumerIds, dw_date date from {$table} where mc_id = {$mcId} and dw_date >= '{$startDate}' 
                                and dw_date <= '{$endDate}' and status = 1 group by date";
                    break;
                case "week":                //周
                    if (DateUtil::strDateDiff($endDate, $startDate) > 180) return '按周查询日期跨度不能超过180天';
                    $sql = "select date_format(dw_date, '%Y%u') date, group_concat(consumer_id) consumerIds
                            from {$table} where mc_id = {$mcId} and dw_date >= '{$startDate}' 
                            and dw_date <= '{$endDate}' and status = 1 group by date";
                    break;
                case "month":               //月
                    if (DateUtil::strDateDiff($endDate, $startDate) > 730) return '按月查询日期跨度不能超过730天';
                    $sql = "select date_format(dw_date, '%Y%m') date, group_concat(consumer_id) consumerIds
                            from {$table} where mc_id = {$mcId} and dw_date >= '{$startDate}' 
                            and dw_date <= '{$endDate}' and status = 1 group by date";
                    break;
                case "year":               //年
                    if (DateUtil::strDateDiff($endDate, $startDate) > 1095) return '按年查询日期跨度不能超过3年';
                    $sql = "select date_format(dw_date, '%Y') date, group_concat(consumer_id) consumerIds
                            from {$table} where mc_id = {$mcId} and dw_date >= '{$startDate}' 
                            and dw_date <= '{$endDate}' and status = 1 group by date";
                    break;
            }
            $res           = $sql ? (new Weixin())->queryBySql($sql) : [];
            $mcArr         = [];
            $consumerIdArr = [];
            foreach ($res as $r) {
                $cidArr = [];
                if ($r['consumerIds']) $cidArr = explode(',', $r['consumerIds']);
                $mcArr[$r['date']] = $cidArr;
                $consumerIdArr     = array_merge($consumerIdArr, $cidArr);
            }

            $labelRes = $this->getConsumerLabel($consumerIdArr);
            $lowArr   = [];
            $highArr  = [];
            $lostArr  = [];
            $allArr   = [];
            $dateArr  = [];
            $dwDate   = $startDate;
            while (strtotime($dwDate) <= strtotime($endDate)) {
                $lowCount      = $highCount = $totalCount = 0;
                $consumerIdMap = [];
                $flag          = FALSE;
                $dateInx       = '';
                switch ($group) {
                    case "day":                 //天
                        $dateInx       = $dwDate;
                        $consumerIdMap = !empty($mcArr[$dwDate]) ? $mcArr[$dwDate] : [];
                        $flag          = TRUE;
                        break;
                    case "week":                //周
                        $year    = date('Y', strtotime($dwDate));          //年
                        $week    = date('W', strtotime($dwDate));          //周
                        $weekNum = $year . $week;
                        list($weekStart, $weekEnd) = DateUtil::getWeekDate($year, $week, 'Ymd');
                        $weekDate = $weekStart . "\n" . "至" . "\n" . $weekEnd;//$weekStart . '-' . $weekEnd;
                        if ( !in_array($weekDate, $dateArr)) {
                            $dateInx       = $weekDate;
                            $consumerIdMap = !empty($mcArr[$weekNum]) ? $mcArr[$weekNum] : [];
                            $flag          = TRUE;
                        }
                        break;
                    case "month":               //月
                        $month = date('Y', strtotime($dwDate)) . date('m', strtotime($dwDate));        //所在月
                        if ( !in_array($month, $dateArr)) {
                            $dateInx       = $month;
                            $consumerIdMap = !empty($mcArr[$month]) ? $mcArr[$month] : [];
                            $flag          = TRUE;
                        }
                        break;
                    case "year":               //年
                        $year = date('Y', strtotime($dwDate));        //所在年
                        if ( !in_array($year, $dateArr)) {
                            $dateInx       = $year;
                            $consumerIdMap = !empty($mcArr[$year]) ? $mcArr[$year] : [];
                            $flag          = TRUE;
                        }
                        break;
                }

                if ($flag) {
                    foreach ($consumerIdMap as $cId) {
                        $totalCount++;
                        $label = !empty($labelRes[$cId]) ? $labelRes[$cId] : '';
                        switch ($label) {
                            case WxConsumerInfoModel::LOW_RISK_GROUP:
                                $lowCount++;
                                break;
                            case WxConsumerInfoModel::HIGH_RISK_GROUP:
                                $highCount++;
                                break;
                        }
                    }
                    $lowArr[]  = $lowCount;
                    $highArr[] = $highCount;
                    $lostArr[] = $totalCount - $lowCount - $highCount;;
                    $allArr[] = $totalCount;
                }
                if ($dateInx && !in_array($dateInx, $dateArr)) $dateArr[] = $dateInx;

                $dwDate = date('Y-m-d', strtotime($dwDate) + 60 * 60 * 24);
            }

        } catch (\Exception $e) {
            Log::error('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", ['message:' => $e->getMessage()]);

            return [];
        }

        return [
            'dataArr' => [
                'lowArr'  => $lowArr,
                'highArr' => $highArr,
                'lostArr' => $lostArr,
                'allArr'  => $allArr
            ],
            'dateArr' => $dateArr
        ];
    }

    /**
     * 饼状
     */
    private function tranceCommunityBreadData($mcId = 0, $startDate, $endDate)
    {
        if (DateUtil::strDateDiff($endDate, $startDate) > 90) return '日期跨度不能超过90天';

        $model = new Weixin();
        $table = 't_hospital_medical_community_consumer_record';
        $sql   = "select consumer_id, dw_date from {$table} where mc_id = {$mcId} and dw_date >= '{$startDate}' 
                                and dw_date <= '{$endDate}' and status = 1";

        $res           = $model->queryBySql($sql);
        $cwRes         = [];
        $consumerIdArr = [];
        foreach ($res as $r) {
            $cwRes[$r['dw_date']][] = $r['consumer_id'];
            $consumerIdArr[]        = $r['consumer_id'];
        }

        $dateArr  = [];
        $dataArr  = [];
        $labelRes = $this->getConsumerLabel($consumerIdArr);
        $dwDate   = $startDate;
        while (strtotime($dwDate) <= strtotime($endDate)) {
            $lowCount = $highCount = $totalCount = 0;

            $consumerIdMap = !empty($cwRes[$dwDate]) ? $cwRes[$dwDate] : [];
            foreach ($consumerIdMap as $cId) {
                $totalCount++;
                $label = !empty($labelRes[$cId]) ? $labelRes[$cId] : '';
                switch ($label) {
                    case WxConsumerInfoModel::LOW_RISK_GROUP:
                        $lowCount++;
                        break;
                    case WxConsumerInfoModel::HIGH_RISK_GROUP:
                        $highCount++;
                        break;
                }
            }

            $dataArr[] = [
                ['name' => '低风险', 'value' => $lowCount],
                ['name' => '高风险', 'value' => $highCount],
                ['name' => '其他', 'value' => $totalCount - $lowCount - $highCount]
            ];
            $dateArr[] = [$dwDate, $totalCount];
            $dwDate    = date('Y-m-d', strtotime($dwDate) + 60 * 60 * 24);
        }

        return [
            'dataArr' => $dataArr,
            'dateArr' => $dateArr
        ];
    }


    /**
     * 医院引流数据分组（医共体）统计
     */
    public function getHospitalReportByCommunity(array $params)
    {
        try {
            if (empty($params['hospitalId'])) return ['code' => 710001, 'msg' => '医院信息获取失败'];
            $startDate  = !empty($params['startDate']) ? $params['startDate'] : '';
            $endDate    = !empty($params['endDate']) ? $params['endDate'] : '';
            $isDownload = !empty($params['isDownload']) ? $params['isDownload'] : 0;
            if ( !$startDate || !$endDate || strtotime($startDate) > strtotime($endDate)) {
                return ['code' => 710001, 'msg' => '请选择正确的时间'];
            }
            if (DateUtil::strDateDiff($endDate, $startDate) > 365) return '按日查询日期跨度不能超过1年';

            $model = new Weixin();

            //下载
            if ($isDownload) $this->downloadMcConsumer(0, $params['hospitalId'], $startDate, $endDate);

            $sql           = "select x.id mc_id, x.name, t1.consumerIds, IFNULL(t1.count,0) count 
                            from t_hospital_medical_community_record x 
                            left join 
                            (select b.id as id, GROUP_CONCAT(a.consumer_id) as consumerIds, count(a.id) count 
                            from t_hospital_medical_community_consumer_record a  
                            left join t_hospital_medical_community_record b on a.mc_id = b.id 
                            where a.hospital_id = {$params['hospitalId']} and a.dw_date >= '{$startDate}'
                            and a.dw_date <= '{$endDate}' and a.status=1 
                            group by b.id
                            ) as t1 on x.id = t1.id 
                            where x.hospital_id = {$params['hospitalId']} order by t1.count";
            $res           = $model->queryBySql($sql);
            $ConsumerIdArr = [];
            $communityArr  = [];
            foreach ($res as $r) {
                if ($r['consumerIds']) $ConsumerIdArr = array_merge($ConsumerIdArr, explode(',', $r['consumerIds']));
                $communityArr[] = ['id' => $r['mc_id'], 'name' => $r['name'], 'totalCount' => $r['count']];
            }

            $labelRes = $this->getConsumerLabel($ConsumerIdArr);
            $dataArr  = [];
            foreach ($res as $row) {
                $totalCount = $lowCount = $highCount = 0;
                $cidArr     = $row['consumerIds'] ? explode(',', $row['consumerIds']) : [];
                foreach ($cidArr as $cId) {
                    $totalCount++;
                    $label = !empty($labelRes[$cId]) ? $labelRes[$cId] : '';
                    switch ($label) {
                        case WxConsumerInfoModel::LOW_RISK_GROUP:
                            $lowCount++;
                            break;
                        case WxConsumerInfoModel::HIGH_RISK_GROUP:
                            $highCount++;
                            break;
                    }
                }

                $dataArr[$row['mc_id']][] = $totalCount - $lowCount - $highCount;
                $dataArr[$row['mc_id']][] = $lowCount;
                $dataArr[$row['mc_id']][] = $highCount;
            }

            $result = ['dataArr' => array_values($dataArr), 'communityArr' => $communityArr];

            return ['code' => 200, 'msg' => '', 'data' => $result];
        } catch (\Exception $e) {
            Log::error('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", ['message:' => $e->getMessage()]);

            return ['code' => $e->getCode(), 'msg' => $e->getMessage()];
        }
    }


    /**
     * 获取工作台引流数据
     */
    public function getWorkbenchMcData($hospitalId = 0)
    {
        $mcConsumerCount = 0;                   //引流用户数
        $mcReportCount   = 0;                   //用户报告数
        if ($hospitalId) {
            $model = new Weixin();
            $date  = date('Y-m-d');

            $sql  = "select consumer_id from t_hospital_medical_community_consumer_record 
                    where hospital_id = {$hospitalId} and dw_date = '{$date}' and status = 1 group by consumer_id";
            $cRes = $model->queryBySql($sql);

            if ($cRes) {
                $mcConsumerCount = count($cRes);
                $consumerIdArr   = array_column($cRes, 'consumer_id');

                $countWhere    = [
                    ['consumer_id', 'in', $consumerIdArr],
                    ['is_delete', '=', 0],
                    ['create_time', '>=', $date . ' 00:00:00']
                ];
                $mcReportCount += $model->countCommon('t_log_intervention', $countWhere);               //GDM
                $mcReportCount += $model->countCommon('t_ffq_questionnaire_result', $countWhere);       //FFQ
                $mcReportCount += $model->countCommon('t_food_accurate', $countWhere);       //膳食
                $mcReportCount += $model->countCommon('t_weight_report', $countWhere);       //体重
                $mcReportCount += $model->countCommon('t_blood_report', $countWhere);       //血糖

                $countWhere[]  = ['is_audio', '=', 0];
                $mcReportCount += $model->countCommon('t_risk_screening_result', $countWhere);       //高危筛查
            }

        }

        return [$mcConsumerCount, $mcReportCount];
    }


    /**
     * 获取用户标签
     */
    private function getConsumerLabel(array $consumerIdArr)
    {
        if ( !$consumerIdArr) return [];

        $model = new Weixin();
        $ids   = implode(',', $consumerIdArr);
        $sql   = "select id, group_label from t_wx_consumer_info where id in ({$ids})";
        $res   = $model->queryBySql($sql);

        $riskSql = "select consumer_id, group_label from t_risk_screening_result where consumer_id in ({$ids}) and is_delete = 0";
        $riskRes = $model->queryBySql($riskSql);
        $riskArr = [];
        foreach ($riskRes as $row) {
            $riskArr[$row['consumer_id']] = $row['group_label'];
        }

        $result = [];
        foreach ($res as $r) {
            $label            = !empty($r['group_label']) ? $r['group_label'] : (!empty($riskArr[$r['id']]) ? $riskArr[$r['id']] : '');
            $result[$r['id']] = $label;
        }

        return $result;
    }


    private function uuid28()
    {
        $chars = md5(uniqid(mt_rand(), TRUE) . time());
        $uuid  = substr($chars, 0, 8) . '-';
        $uuid  .= substr($chars, 8, 4) . '-';
        $uuid  .= substr($chars, 12, 4) . '-';
        $uuid  .= substr($chars, 16, 4) . '-';
        $uuid  .= substr($chars, 20, 8);

        return $uuid;
    }

}