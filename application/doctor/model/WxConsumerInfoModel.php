<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    WxConsumerInfoModel.php
 * @author      rule.huang <rule.huang@doctopia.com.cn>
 * @datetime    2019/7/31 15:00
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\doctor\model;


use think\Db;
use think\Model;

/**
 * Class WxConsumerInfoModel
 *
 * @package app\doctor\model
 *
 * @property int $id
 * @property string $real_name
 * @property string $mobile
 * @property int $use_status
 * @property int $register_status
 * @property string $qrscene_active_offine
 * @property date $reg_time
 * @property int $age
 * @property double $household_income
 * @property string $educational_level
 * @property date $birth_date
 * @property string $gestational_week
 * @property string $profession
 * @property double $bim
 * @property date $last_menstrual
 * @property int $group_label
 * @property string $registration_number
 * @property date $due_date
 * @property double $height
 * @property double $pregnancy_weight
 * @property double $now_weight
 * @property double $born_weight
 * @property int $rel_doctor_id
 * @property int $user_id
 *
 */
class WxConsumerInfoModel extends Model{

    //妈妈表
    protected  $table = 't_wx_consumer_info';

    //答案表
    protected $answer_table = 't_answer';


    /**
     * 方法描述 : 消费者测评信息
     *  基础信息字段
     * 孕妇本人出生日期(born_weight)   孕妇年龄(age)  末次月经日期(last_menstrual)  孕周(gestational_week)  预产期(due_date)
     * 职业(profession)  文化程度(educational_level)  孕妇身高(height)   孕妇现在体重(now_weight)
     * 孕妇孕前体重      BMI值     孕妇本人出生体重
     *
     * @param $consumerId
     * @return array|false|\PDOStatement|string|Model|null
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     * @author   rule
     * @datetime 2019/7/31 15:23
     *
     */
    public function question($consumerId)
    {
       $res =  Db::name($this -> table)
            -> field("unix_timestamp(born_weight) bornWeight,age ,unix_timestamp(last_menstrual) lastMenstrual,gestational_week gestationalWeek,
	           unix_timestamp(due_date) dueDate,profession ,educational_level educationalLevel,height ,now_weight nowWeight,bmi,unix_timestamp(birth_date) birthDate ")
            ->limit(1)
            -> find($consumerId);

        return $res;
    }

    /**
     * 方法描述 : 更新妈妈健康测评信息
     *
     * @param $data
     * @return int|string
     * @throws \think\Exception
     * @throws \think\exception\PDOException
     * @author   rule
     * @datetime 2019/7/31 15:24
     */
    public function updateConsumer($data, $consumerId)
    {
       $res =  Db::name($this -> table)
            ->where('id', $consumerId)
            ->data($data)
           // ->fetchSql(true)
            ->update();

       //echo $res;die;
           return $res;
    }

    /**
     * 方法描述 : 曲线数据删除
     *
     * @param $consumerId : 消费者id
     * @return int|string
     * @throws \think\Exception
     * @throws \think\exception\PDOException
     * @author   rule
     * @datetime 2019/7/31 17:34
     *
     */
    public function updatePregnancyWeightCurve($consumerId)
    {
        $res =  Db::name('t_consumer_pregnancy_weight')
            ->where('consumer_id', $consumerId)
            ->data([
                "is_delete" => 1,
                "delete_time" => date('Y-m-d H:i:s', time())
            ])
            ->update();

           return $res;
    }

    /**
     * 方法描述 : 批量插入曲线数据
     *
     * @param $data
     * @return int|string
     * @throws \think\exception\DbException
     * @author   rule
     * @datetime 2019/7/31 17:37
     *
     */
    public function insertAllPregnancyWeightCurve($data)
    {
        $res = '';
        try {
            $res = Db::name('config')
                ->table('t_consumer_pregnancy_weight')
                -> data($data)
                ->insertAll();
        } catch (\Exception $e) {
            var_dump($e -> getMessage());
        }

       return $res;
    }

    /**
     * 方法描述 : 问题表信息
     *
     * @param $consumerId : 妈妈id
     * @return array|false|\PDOStatement|string|\think\Collection
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     * @author   rule
     * @datetime 2019/8/5 13:20
     */
    public function questionByConsumerId($consumerId) {
       $res = Db::name($this -> answer_table)
           ->field("id, consumer_id consumerId, question_code questionCode,answer")
           ->whereRaw("is_delete = 0")
           ->where("consumer_id", $consumerId)
           ->select();

       return $res;
    }

    /**
     * 方法描述
     *      $param['registration_number'] = $input['registrationNumber'];
     *      $param['birth_date'] = $input['birthDate'];
            $param['gestational_week'] = $input['gestationalWeek'];
            $param['last_menstrual'] = $input['lastMenstrual'];
            $param['educational_level'] = $input['educationalLevel'];
            $param['household_income'] = $input['householdIncome'];
            $param['height'] = $input['height'];
            $param['pregnancy_weight'] = $input['pregnancyWeight'];
            $param['now_weight'] = $input['nowWeight'];
            $param['rel_doctor_id'] = $input['doctorId'];
     * @author   rule
     * @datetime 2019/8/5 15:46
     *
     */
    public function updateQuestion($data) {
        $res = Db::name($this -> table)
            -> where('', $data['id'])
            ->data([
                'registration_number' => $data['registrationNumber'],
                'birth_date' => $data['birthDate'],
                'gestational_week' => $data['gestationalWeek'],
                'last_menstrual' => $data['lastMenstrual'],
                'educational_level' => $data['educationalLevel'],
                'household_income' => $data['householdIncome'],
                'height' => $data['height'],
                'pregnancy_weight' => $data['pregnancyWeight'],
                'now_weight' => $data['nowWeight'],
                'rel_doctor_id' => $data['relDoctorId']
            ]);

        return $res;
    }

    /**
     * 方法描述 : 插入新的问卷日志信息
     *
     * @param $data : 数据
     * @return int|string
     * @author   rule
     * @datetime 2019/8/5 20:33
     *
     */
    public function insertAllAnswerLog($data)
    {
        $res = '';
        try {
            $res = Db::name('config')
                ->table('t_answer_log')
                -> data($data)
                ->insertAll();
        } catch (\Exception $e) {
            var_dump($e -> getMessage());
        }

        return $res;
    }
}