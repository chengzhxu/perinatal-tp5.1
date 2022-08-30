<?php

namespace app\doctor\service;

use app\common\model\Weixin;
use app\doctor\model\MedicalCommunityModel;
use app\doctor\model\MedicalCommunityRecordModel;
use app\utils\Constant;
use app\utils\QrCodeUtil;
use think\Db;
use think\facade\Log;

class MedicalCommunityService
{
    use QrCodeUtil;

    /**
     * 获取医共体列表
     */
    public function getCommunityList(array $params)
    {
        try {
            $page     = !empty($params['page']) ? $params['page'] : 1;
            $pageSize = !empty($params['pageSize']) ? $params['pageSize'] : 10;

            if (empty($params['hospitalId'])) return ['code' => 710001, 'msg' => '医院信息获取失败'];

            $where = [
                ['hospital_id', '=', $params['hospitalId']]
            ];
            if ( !empty($params['name'])) $where[] = ['name', 'like', '%' . $params['name'] . '%'];
            if ( !empty($params['province'])) $where[] = ['province', '=', $params['province']];
            if ( !empty($params['city'])) $where[] = ['city', '=', $params['city']];
            if ( !empty($params['area'])) $where[] = ['area', '=', $params['area']];

            $field = 'id, name, province, city, area, qrcode_url, status';

            $res = (new MedicalCommunityRecordModel())->getCommunityRecord($where, $field, $page, $pageSize);

            $result = [
                'total'    => $res['counts'],
                'list'     => $res['list'],
                'page'     => $page,
                'pageSize' => $pageSize
            ];

            return ['code' => 200, 'msg' => '', 'data' => $result];
        } catch (\Exception $e) {
            Log::error('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", ['message:' => $e->getMessage()]);

            return ['code' => $e->getCode(), 'msg' => $e->getMessage()];
        }
    }


    /**
     * 医共体引流汇总
     */
    public function communitySummary($hospitalId)
    {
        try {
            if ( !$hospitalId) return ['code' => 710001, 'msg' => '医院信息获取失败'];

            $table = 't_hospital_medical_community_consumer_record';
            $model = new Weixin();

            $where                = ['status' => 1];
            $totalCount           = $model->countCommon($table, $where);
            $where['hospital_id'] = $hospitalId;
            $todayCount           = $model->countCommon($table, $where);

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
        try {
            $vData = $this->validateCommunity($params);
            if (is_string($vData)) return ['code' => 710001, 'msg' => $vData];

            if (empty($params['relOutpatientId'])) return ['code' => 710001, 'msg' => '医院门诊信息获取失败'];
            if (empty($params['outpatientId'])) return ['code' => 710001, 'msg' => '医院科室信息获取失败'];

            $status = !empty($params['status']) ? $params['status'] : MedicalCommunityRecordModel::MEDICAL_COMMUNITY_STATUS_OPEN;
            if ($this->validateCommunityStatus($status) == FALSE) return ['code' => 710001, 'msg' => '状态值异常'];

            $vData['status'] = $status;

            $table = 't_hospital_medical_community_record';
            $model = new Weixin();
            if ($model->queryCommon($table, ['name' => $params['name'], 'hospital_id' => $params['hospitalId']], 'id')) {
                return ['code' => 710002, 'msg' => '医共体名称已存在，请重新填写'];
            }

            $mcId = $model->insertCommon($table, $vData);
            if ( !$mcId) return ['code' => 710002, 'msg' => '医共体创建失败'];

            $mcSet = [];
            //todo 生成二维码 & 创建后台用户
            $qrCode = $this->createCommunityQrCode($params['relOutpatientId'], $mcId);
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
            if ( !$doctorId) return ['code' => 710002, 'msg' => '账户信息创建失败'];
            $mcSet['doctor_id'] = $doctorId;

            $model->updateCommon($table, ['id' => $mcId], $mcSet);

            Db::commit();
        } catch (\Exception $e) {
            Log::error('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", ['message:' => $e->getMessage()]);
            Db::rollback();

            return ['code' => $e->getCode(), 'msg' => $e->getMessage()];
        }

        return ['code' => 200, 'msg' => ''];
    }


    /**
     * 新增医院医共体
     */
    public function updateCommunity(array $params)
    {
        try {
            if (empty($params['id'])) return ['code' => 710001, 'msg' => '医共体ID不能为空'];

            $vData = $this->validateCommunity($params);
            if (is_string($vData)) return ['code' => 710001, 'msg' => $vData];

            $table = 't_hospital_medical_community_record';
            $model = new Weixin();

            $where     = ['id' => $params['id']];
            $community = $model->queryCommon($table, $where, '*');
            if ( !$community) ['code' => 710002, 'msg' => '未找到对应的医共体信息'];

            $existWhere = [
                ['name', '=', $params['name']],
                ['hospital_id', '=', $params['hospitalId']],
                ['id', '<>', $params['id']],
            ];
            if ($model->queryCommon($table, $existWhere, 'id')) {
                return ['code' => 710002, 'msg' => '医共体名称已存在，请重新填写'];
            }

            if ( !$model->updateCommon($table, $where, $vData)) {
                return ['code' => 710002, 'msg' => '医共体更新失败'];
            }

            return ['code' => 200, 'msg' => ''];
        } catch (\Exception $e) {
            Log::error('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", ['message:' => $e->getMessage()]);

            return ['code' => $e->getCode(), 'msg' => $e->getMessage()];
        }
    }


    private function validateCommunity(array $params)
    {
        if (empty($params['hospitalId'])) return '医院获取失败';
        if (empty($params['name'])) return '医共体名称不能为空';
        if (empty($params['province'])) return '医共体所属省份不能为空';
        if (empty($params['city'])) return '医共体所属城市不能为空';
        if (empty($params['area'])) return '医共体所属区不能为空';

        return [
            'name'        => $params['name'],
            'province'    => $params['province'],
            'city'        => $params['city'],
            'area'        => $params['area'],
            'hospital_id' => $params['hospitalId']
        ];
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

        $sceneVal  = 'outpatient_' . $relOutpatientId . $mcId;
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

        if ( !$pwd && !$rePwd) $pwd = $rePwd = '123456';
        if ($pwd != $rePwd) return '密码与确认密码输入不一致';

        // 密码长度校验
        if (strlen($pwd) > 20 || strlen($pwd) < 6) return '密码长度为6-20个字符';
        // 校验密码中是否存在汉字
        if (preg_match(Constant::CHECK_CHINESE, $pwd) != 0) return '密码不能包含汉字';

        $model = new Weixin();

        if ($model->queryCommon('t_wx_doctor_info', ['mobile' => $params['account']], 'id')) {
            return '账号已存在，请重新输入';
        }

        $salt     = randomkeys(8);
        $password = md5($pwd . $salt);

        $doctor = [
            'real_name'        => $params['mcName'],
            'hospital_id'      => $params['hospitalId'],
            'department_id'    => $params['outpatientId'],
            'mobile'           => $params['account'],
            'password'         => $password,
            'salt'             => $salt,
            'verify_status'    => 1,
            'account'          => $params['account'],
            'account_password' => $password
        ];

        $docId = $model->insertCommon('t_wx_doctor_info', $doctor);
        if ( !$docId) return "账号创建失败";

        //todo 分配医共体菜单权限

        return $docId;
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
            if ($this->validateCommunityStatus($params['status']) == FALSE) return ['code' => 710001, 'msg' => '状态值异常'];

            $table = 't_hospital_medical_community_record';
            $model = new Weixin();
            $where = ['id' => $params['id'], 'hospital_id' => $params['hospitalId']];

            $community = $model->queryCommon($table, $where, '*');
            if ( !$community) return ['code' => 710002, 'msg' => '为找到对应的医共体信息'];

            if ( !$model->updateCommon($table, $where, ['status' => $params['status']])) {
                return ['code' => 710002, 'msg' => '更新医共体状态信息失败'];
            }

            return ['code' => 200, 'msg' => ''];
        } catch (\Exception $e) {
            Log::error('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", ['message:' => $e->getMessage()]);

            return ['code' => $e->getCode(), 'msg' => $e->getMessage()];
        }
    }

}