<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    Test1.php
 * @author      rule.huang <rule.huang@doctopia.com.cn>
 * @datetime    2019/7/22 11:05
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\test\controller;

use app\common\model\Weixin;
use app\consumer\service\PartnerService;
use app\test\model\PushModel;
use app\test\model\TestModel;
use app\utils\CalculatUtil;
use app\utils\CommonUtil;
use app\utils\Constant;
use app\utils\DateUtil;
use app\utils\Send;
use think\Db;
use think\Exception;
use think\facade\Cache;
use think\facade\Cookie;
use think\Request;
use PHPExcel_IOFactory;
use think\facade\Env;

/**
 * Class TestController
 *
 * @datetime    2019/8/9 13:18
 * @description : 测试类
 * @package     app\test\controller
 */
class TestController
{

    use Send;

    /**
     * 方法描述
     *
     * @return string
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     * @author   rule
     * @datetime 2019/7/22 14:10
     */
    public function getName(Request $request)
    {

        /*  $res = Db::name('config')
              ->name("t_wx_doctor_info")
              ->where('id',1)
              ->find();*/

        return json($request->getContent());
    }

    public function getType(TestModel $testModel)
    {
        if (Request::isPost()) {

            return 'Hello,' . $testModel->name;
        }
    }

    public function getJson(Request $request)
    {
        if ($request->contentType() !== 'app/json') {
            self::returnMsg(406, ' The Content-Type is not app/json');
        }
    }

    /**
     * 方法描述
     *
     * @author   rule
     * @datetime 2019/7/24 16:04
     *
     */
    public function push($id = 1)
    {

        $res = PushModel::all();
        $result = $res->toArray();

        return self::returnMsg(200, $result);
    }

    public function asda()
    {

        $queryRes = model('Weixin')->selectDocInfo('ofCoZ50n4bQrKRMs7kBFD2YDY3fk');

        return self::returnMsg(200, $queryRes);
    }

    /**
     * 方法描述 : 下划线转驼峰
     *
     * @author   rule
     * @datetime 2019/8/9 13:19
     *
     */
    public function convertUnderline(Request $request)
    {
        $data = $request->param();

        //将下划线转换为驼峰式数组
        $result = CommonUtil::camelCaseToLine($data);

        self::returnMsg(200, $result);
    }

    /**
     * 方法描述
     *
     * @author   rule
     * @datetime 2019/8/9 14:52
     *
     */
    public function dateBefore($dateStr)
    {

        $date = DateUtil::dateBefore($dateStr, 1);

        self::returnMsg(200, [], $date);
    }


    public function resetUserToken(Request $request)
    {
        $mobile = $request->param("mobile");

        $token = '';
        $cookieToken = '';
        if ($mobile) {
            $sql = "select u.openid from t_wx_user_info u 
                inner join t_wx_consumer_info c on c.user_id = u.id 
                where c.mobile = '{$mobile}'";
            $wxUser = Db::name('config')->query($sql);

            if (!empty($wxUser)) {
                $openid = $wxUser[0]['openid'];

                $token = (new PartnerService())->createUserToken($openid);

                Cookie::set('token', $token, 86000);
                $cookieToken = Cookie::get('token');
            }
        }

        self::returnMsg(200, ['token' => $token, 'cookieToken' => $cookieToken], '');
    }

    /**
     * 删除线上redis
     */
    public function clearProdRedis(Request $request)
    {
        $testStr = $request->param('testStr', '');
        if (empty($testStr) || $testStr != 'errorN0tDo') self::returnMsg(200);

        $wx = new Weixin();
        $recipes = $wx->queryCommonsOrder('t_nutrition_distribution', ['is_delete' => 0], 'type, template_type', 'id');
        foreach ($recipes as $recipe) {
            Cache::store('redis')->rm(sprintf(Constant::REDIS_HOT_CARD_TEMPLATE, $recipe['type'], $recipe['template_type']));
        }
        self::returnMsg(200);
    }

    // 测试代码 用完就删
    public function updateRecipe(Request $request)
    {
        $result = [];
        $wx = new Weixin();
        $recipes = $wx->queryCommonsOrder('t_nutrition_distribution', ['is_delete' => 0], 'id, recipe', 'id');
        foreach ($recipes as $recipe) {
            $recipeData = json_decode($recipe['recipe'], true);
            foreach ($recipeData as $classKey => &$classData) {
                foreach ($classData as $mealKey => &$mealData) {
                    if (!empty($mealData)) {
                        foreach ($mealData as &$food) {
                            $oldFoodName = $food['foodName'];
                            if ($oldFoodName == '鲜玉米(带棒心)') {
                                $oldFoodName = '鲜玉米（带棒心）';
                            }
                            $newData = $wx->queryBySql("SELECT food_name newName FROM t_standard_food  WHERE is_delete=0 AND is_delete=0 AND original_name='{$oldFoodName}'");
                            if (empty($newData)) {
                                self::returnMsg(4400, $food);
                            }
//                            $oldRate = $food['foodValue'] / $food['baseValue'];
                            $food['foodName'] = $newData[0]['newName'];
//                            $food['baseValue'] = $newData[0]['newValue'];
//                            $food['foodUnit'] = 'g';
//                            $food['foodValue'] = round($oldRate * $newData[0]['newValue'], 1);
                        }
                    }
                }
            }
            $newData = ['recipe' => json_encode($recipeData)];
            $wx->updateCommon('t_nutrition_distribution', ['id' => $recipe['id']], $newData);
        }
        self::returnMsg(200, $result);
    }

    /**
     * 医院自定义食谱的谷薯分类
     */
    public function updateRecipeTemplate(Request $request)
    {
        $testStr = $request->param('testStr', '');
        if (empty($testStr) || $testStr != 'errorN0tDo') self::returnMsg(200);

        $wx = new Weixin();
        $recipeArr = $wx->queryCommonsOrder('t_recipe_template', ['category' => 'gdm', 'is_delete' => 0], 'id, recipe, distribution_list, rel_outpatient_id', 'id');
        $result = [];
        if (!empty($recipeArr)) {
            foreach ($recipeArr as $item) {
                if (empty($item['rel_outpatient_id'])) continue;

                $recipe = json_decode($item['recipe'], true);
                $distributionList = json_decode($item['distribution_list'], true);
                $potatoRecipe = ['breakfast' => [], 'early_plus' => [], 'lunch' => [], 'middle_plus' => [], 'dinner' => [], 'evening_plus' => []];
                $cerealRecipe = ['breakfast' => [], 'early_plus' => [], 'lunch' => [], 'middle_plus' => [], 'dinner' => [], 'evening_plus' => []];
                $potatoDis = ['breakfast' => '', 'early_plus' => '', 'lunch' => '', 'middle_plus' => '', 'dinner' => '', 'evening_plus' => '', 'total' => '0'];

                if (!isset($recipe[0]['valley_potato'])) continue;
                $valleyPotato = $recipe[0]['valley_potato'];
                $cerealDis = json_decode($item['distribution_list'], true)['valley_potato'];
                foreach ($valleyPotato as $cankey => $foodList) {
                    if (!empty($foodList)) {
                        foreach ($foodList as $food) {
                            if (strpos($food['foodName'], '薯') !== false) {
                                $potatoRecipe[$cankey][] = ['foodName' => $food['foodName'], 'foodValue' => $food['foodValue'], 'foodUnit' => $food['foodUnit'], 'baseValue' => $food['baseValue']];
                                $rate = floatval($food['foodValue']) / floatval($food['baseValue']);
                                $potatoDis[$cankey] = strval(round(floatval($potatoDis[$cankey]) + $rate, 1));
                                $potatoDis['total'] = strval(round(floatval($potatoDis['total']) + $rate, 1));

                                $cerealDis[$cankey] = strval(round(floatval($cerealDis[$cankey]) - $rate, 1));
                                $cerealDis['total'] = strval(round(floatval($cerealDis['total']) - $rate, 1));
                            } else {
                                $cerealRecipe[$cankey][] = ['foodName' => $food['foodName'], 'foodValue' => $food['foodValue'], 'foodUnit' => $food['foodUnit'], 'baseValue' => $food['baseValue']];
                            }
                        }
                    }
                }
                $recipe[0]['potato_class'] = $potatoRecipe;
                $recipe[0]['cereal_class'] = $cerealRecipe;
                unset($recipe[0]['valley_potato']);

                $distributionList['potato_class'] = $potatoDis;
                $distributionList['cereal_class'] = $cerealDis;
                unset($distributionList['valley_potato']);

                $newWeightRatio = CalculatUtil::calculateWeightRatio($distributionList);
                foreach ($newWeightRatio['food'] as &$value) {
                    $value['name'] = $value['name'] . $value['weight'] . "g\n(" . $value['heat'] . '千卡)';
                }
                $updata = ['recipe' => json_encode($recipe, JSON_UNESCAPED_UNICODE), 'distribution_list' => json_encode($distributionList, JSON_UNESCAPED_UNICODE), 'weight_ratio' => json_encode($newWeightRatio, JSON_UNESCAPED_UNICODE), 'radio' => json_encode($newWeightRatio['radio'], JSON_UNESCAPED_UNICODE)];
                $wx->updateCommon('t_recipe_template', ['id' => $item['id']], $updata);
            }
        }
        self::returnMsg(200, $result);
    }

    /**
     * 一次性的，代码更新数据库
     * @throws \PHPExcel_Reader_Exception
     */
    public function updateDBWithExcel(Request $request)
    {
        $testStr = $request->param('testStr', '');
        if (empty($testStr) || $testStr != 'errorN0tDo') self::returnMsg(200);
        $fileUrl = 'https://yly-resource.doctopia.com.cn/weichan/food_list.xlsx';
        if (!@fopen($fileUrl, "r")) self::returnMsg(4400, [], "文件不存在");

        try {
            if (!is_dir(Env::get('root_path') . 'public/static/download')) {
                mkdir(Env::get('root_path') . 'public/static/download');
            }
            $fileName = 'update_db_file.xlsx';
            $path = Env::get('root_path') . 'public/static/download/' . $fileName;
            $file_data = file_get_contents($fileUrl);
            file_put_contents($path, $file_data);
            //xlsx:Excel2007  Excel5
            $objReader = PHPExcel_IOFactory::createReader('Excel2007');
            $objPHPExcel = $objReader->load($path);
//            $sheets = $objPHPExcel->getAllSheets();
            $sheet = $objPHPExcel->setActiveSheetIndex(0);
            $wx = new Weixin();

            $rowNum = $sheet->getHighestRow();
            for ($i = 3; $i <= $rowNum; $i++) {
                $oldCode = '%' . $sheet->getCellByColumnAndRow(13, $i)->getOldCalculatedValue();
                $dbRow = $wx->queryBySql("SELECT id FROM t_standard_food WHERE `food_code` like '{$oldCode}' AND `is_delete`=0");
//                $dbRow = $wx->queryCommon('t_standard_food', ['food_code' => $oldCode, 'is_delete' => 0], 'id');
                $data = [
                    'category' => $sheet->getCellByColumnAndRow(15, $i)->getOldCalculatedValue(),
                    'sys_category' => $this->foodCategory($sheet->getCellByColumnAndRow(3, $i)->getValue()),
                    'food_code' => $sheet->getCellByColumnAndRow(12, $i)->getValue(),
                    'food_name' => $sheet->getCellByColumnAndRow(14, $i)->getValue(),
                    'base_value' => round($sheet->getCellByColumnAndRow(5, $i)->getOldCalculatedValue()),
                    'base_protein' => round($sheet->getCellByColumnAndRow(7, $i)->getOldCalculatedValue(), 1),
                    'base_fat' => round($sheet->getCellByColumnAndRow(8, $i)->getOldCalculatedValue(), 1),
                    'base_cho' => round($sheet->getCellByColumnAndRow(9, $i)->getOldCalculatedValue(), 1),
                    'edible' => $this->getValueDo($sheet, 16, $i),
                    'water' => $this->getValueDo($sheet, 17, $i),
                    'energy_kcal' => $this->getValueDo($sheet, 18, $i),
                    'energy_kj' => $this->getValueDo($sheet, 19, $i),
                    'protein' => $this->getValueDo($sheet, 20, $i),
                    'fat' => $this->getValueDo($sheet, 21, $i),
                    'cho' => $this->getValueDo($sheet, 22, $i),
                    'diet_fiber' => $this->getValueDo($sheet, 23, $i),
                    'cholesterol' => $this->getValueDo($sheet, 24, $i),
                    'ash' => $this->getValueDo($sheet, 25, $i),
                    'vit_a' => $this->getValueDo($sheet, 26, $i),
                    'tot_carotene' => $this->getValueDo($sheet, 27, $i),
                    'retinol' => $this->getValueDo($sheet, 28, $i),
                    'thiamin' => $this->getValueDo($sheet, 29, $i),
                    'riboflavin' => $this->getValueDo($sheet, 30, $i),
                    'niacin' => $this->getValueDo($sheet, 31, $i),
                    'vit_c' => $this->getValueDo($sheet, 32, $i),
                    'vit_e' => $this->getValueDo($sheet, 33, $i),
                    'vit_e1' => $this->getValueDo($sheet, 34, $i),
                    'vit_e2' => $this->getValueDo($sheet, 35, $i),
                    'vit_e3' => $this->getValueDo($sheet, 36, $i),
                    'ca' => $this->getValueDo($sheet, 37, $i),
                    'p' => $this->getValueDo($sheet, 38, $i),
                    'k' => $this->getValueDo($sheet, 39, $i),
                    'na' => $this->getValueDo($sheet, 40, $i),
                    'mg' => $this->getValueDo($sheet, 41, $i),
                    'fe' => $this->getValueDo($sheet, 42, $i),
                    'zn' => $this->getValueDo($sheet, 43, $i),
                    'se' => $this->getValueDo($sheet, 44, $i),
                    'cu' => $this->getValueDo($sheet, 45, $i),
                    'mn' => $this->getValueDo($sheet, 46, $i),
                    'remark' => $sheet->getCellByColumnAndRow(47, $i)->getValue(),
                    'food_type' => 1,
                    'gi_type' => $this->giDo($sheet->getCellByColumnAndRow(10, $i)->getValue())
                ];
                if (empty($dbRow)) {
                    // 空则插入
                    $data['image_url'] = $sheet->getCellByColumnAndRow(48, $i)->getOldCalculatedValue();
                    $id = $wx->insertCommon('t_standard_food', $data);
                    // 插入单位 测试环境是28， 线上是26
                    $wx->insertCommon('t_sys_dict_item', ['dict_id' => 26, 'item_key' => $id, 'item_value' => '克', 'sort' => $id, 'item_value1' => 1, 'item_value2' => '克']);
                } else {
                    // 更新
                    $wx->updateCommon('t_standard_food', ['id' => $dbRow[0]['id']], $data);
                }
//            print_r($dbRow);
//            exit();
            }

            // gi >70 高 <55 是低 中
            // 针对全麦面包单独更新
            $food = $wx->queryCommon('t_standard_food', ['food_name' => '全麦面包', 'is_delete' => 0], 'id');
            if (!empty($food)) {
                $wx->updateCommon('t_standard_food', ['id' => $food['id']], ['sys_category' => 'cereal_class', 'food_code' => '011412Y', 'gi_type' => 3, 'base_value' => 35, 'base_protein' => 7.07, 'base_fat' => 2, 'base_cho' => 51.3]);
            }
            self::returnMsg(200);
        } catch (\Exception $e) {
            self::returnMsg(4400, ['err' => json_encode($e, true)]);
        }
    }

    function getValueDo($sheet, $num, $row)
    {
        $value = $sheet->getCellByColumnAndRow($num, $row)->getValue();
        if (!empty($value)) {
            if ($value == 'Tr') return -1;
            if ($value == '-') return -2;
            return round($value, 1);
        }
        return '';
    }

    function giDo($value)
    {
        if (empty($value)) return 0;
        if ($value > 70) return 3;
        if ($value < 55) return 1;
        return 2;
    }

    function foodCategory($category)
    {
        switch ($category) {
            case '坚果类':
                return 'nuts_class';
            case '蔬菜菌藻类':
                return 'vegetable_class';
            case '肉蛋水产品类':
                return 'meat_egg_class';
            case '乳类及制品':
                return 'milk_class';
            case '水果类':
                return 'fruit_class';
            case '干豆类及制品':
                return 'bean_class';
            case '油脂类':
                return 'oil_class';
            case '薯芋类及制品':
                return 'potato_class';
            case '谷类及制品':
                return 'cereal_class';
            default:
                return '';
        }
    }
}