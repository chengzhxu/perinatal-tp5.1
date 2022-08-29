<?php

namespace app\doctor\service;

use app\common\model\Weixin;
use app\doctor\model\MedicalCommunityModel;
use app\doctor\model\MedicalCommunityRecordModel;
use think\facade\Log;

class MedicalCommunityService
{
    /**
     * 获取医共体列表
     */
    public function getCommunityList(array $params)
    {
        try {
            $page     = !empty($params['page']) ? $params['page'] : 1;
            $pageSize = !empty($params['pageSize']) ? $params['pageSize'] : 1;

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
        try {
            $vData = $this->validateCommunity($params);
            if (is_string($vData)) return ['code' => 710001, 'msg' => $vData];

            $vData['status'] = !empty($params['status']) ? $params['status'] : 1;

            $table = 't_hospital_medical_community_record';
            $model = new Weixin();
            if ($model->queryCommon($table, ['name' => $params['name'], 'hospital_id' => $params['hospitalId']], 'id')) {
                return ['code' => 710002, 'msg' => '医共体名称已存在，请重新填写'];
            }

            //todo 生成二维码 & 创建后台用户

            if ( !$model->insertCommon('t_hospital_medical_community_record', $vData)) {
                return ['code' => 710002, 'msg' => '医共体创建失败'];
            }

            return ['code' => 200, 'msg' => ''];
        } catch (\Exception $e) {
            Log::error('[ ' . date('Y-m-d H:i:s') . " ][ " . __METHOD__ . " ]", ['message:' => $e->getMessage()]);

            return ['code' => $e->getCode(), 'msg' => $e->getMessage()];
        }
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

            if ( !$model->updateCommon('t_hospital_medical_community_record', $where, $vData)) {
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
            'name'     => $params['name'],
            'province' => $params['province'],
            'city'     => $params['city'],
            'area'     => $params['area'],
        ];
    }


    /**
     * 更新医共体状态
     */
    public function updateCommunityStatus(array $params)
    {
        try {
            if (empty($params['id'])) return ['code' => 710001, 'msg' => '医共体ID传入失败'];
            if ( !isset($params['status'])) return ['code' => 710001, 'msg' => '医共体状态传入失败'];
            if ( !isset($params['hospitalId'])) return ['code' => 710001, 'msg' => '医院获取失败'];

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