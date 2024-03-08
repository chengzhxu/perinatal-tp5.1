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
use app\utils\DateUtil;
use app\utils\Send;
use think\Db;
use think\Exception;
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
            $sheets = $objPHPExcel->getAllSheets();
            $wx = new Weixin();

            foreach ($sheets as $index => $sheet) {
                $rowNum = $sheet->getHighestRow();
                for ($i = 2; $i <= $rowNum; $i++) {
                    $trimCode = $code = $sheet->getCellByColumnAndRow(2, $i)->getValue();
                    if ($code[0] == '0') $trimCode = ltrim($code, "0");
                    $dbRow = $wx->queryCommon('t_standard_food', ['food_code' => $trimCode, 'is_delete' => 0], 'id');
                    $data = [
                        'category' => $sheet->getCellByColumnAndRow(0, $i)->getValue(),
//                        'category_item' => $sheet->getCellByColumnAndRow(1, $i)->getValue(),
                        'food_code' => $sheet->getCellByColumnAndRow(2, $i)->getValue(),
                        'food_name' => $sheet->getCellByColumnAndRow(3, $i)->getValue(),
                        'edible' => $sheet->getCellByColumnAndRow(4, $i)->getValue(),
                        'water' => $sheet->getCellByColumnAndRow(5, $i)->getValue(),
                        'energy_kcal' => $sheet->getCellByColumnAndRow(6, $i)->getValue(),
                        'energy_kj' => $sheet->getCellByColumnAndRow(7, $i)->getValue(),
                        'protein' => $sheet->getCellByColumnAndRow(8, $i)->getValue(),
                        'fat' => $sheet->getCellByColumnAndRow(9, $i)->getValue(),
                        'cho' => $sheet->getCellByColumnAndRow(10, $i)->getValue(),
                        'diet_fiber' => $sheet->getCellByColumnAndRow(11, $i)->getValue(),
                        'cholesterol' => $sheet->getCellByColumnAndRow(12, $i)->getValue(),
                        'ash' => $sheet->getCellByColumnAndRow(13, $i)->getValue(),
                        'vit_a' => $sheet->getCellByColumnAndRow(14, $i)->getValue(),
                        'tot_carotene' => $sheet->getCellByColumnAndRow(15, $i)->getValue(),
                        'retinol' => $sheet->getCellByColumnAndRow(16, $i)->getValue(),
                        'thiamin' => $sheet->getCellByColumnAndRow(17, $i)->getValue(),
                        'riboflavin' => $sheet->getCellByColumnAndRow(18, $i)->getValue(),
                        'niacin' => $sheet->getCellByColumnAndRow(19, $i)->getValue(),
                        'vit_c' => $sheet->getCellByColumnAndRow(20, $i)->getValue(),
                        'vit_e' => $sheet->getCellByColumnAndRow(21, $i)->getValue(),
//                        'vit_e1' => $sheet->getCellByColumnAndRow(22, $i)->getValue(),
//                        'vit_e2' => $sheet->getCellByColumnAndRow(23, $i)->getValue(),
//                        'vit_e3' => $sheet->getCellByColumnAndRow(24, $i)->getValue(),
                        'ca' => $sheet->getCellByColumnAndRow(25, $i)->getValue(),
                        'p' => $sheet->getCellByColumnAndRow(26, $i)->getValue(),
                        'k' => $sheet->getCellByColumnAndRow(27, $i)->getValue(),
                        'na' => $sheet->getCellByColumnAndRow(28, $i)->getValue(),
                        'mg' => $sheet->getCellByColumnAndRow(29, $i)->getValue(),
                        'fe' => $sheet->getCellByColumnAndRow(30, $i)->getValue(),
                        'zn' => $sheet->getCellByColumnAndRow(31, $i)->getValue(),
                        'se' => $sheet->getCellByColumnAndRow(32, $i)->getValue(),
                        'cu' => $sheet->getCellByColumnAndRow(33, $i)->getValue(),
                        'mn' => $sheet->getCellByColumnAndRow(34, $i)->getValue(),
                        'remark' => $sheet->getCellByColumnAndRow(35, $i)->getValue(),
                        'food_type' => 1,
//                        'gi_type' => '0',
//                        'sys_category' => $this->foodCategory($sheet->getCellByColumnAndRow(0, $i)->getValue())
                    ];
                    if (empty($dbRow)) {
                        // 空则插入
//                        $data['image_url'] = 'https://appimg.doctopia.com.cn/ylyoss-app/1/202302/head/cd40507b0f05998704102e6af18227e9.png';
//                        $wx->insertCommon('t_standard_food', $data);
                        print_r('不存在');
                    } else {
                        print_r('存在');
                        // 更新
//                        $wx->updateCommon('t_standard_food', ['id' => $dbRow['id']], $data);
                    }
                    exit();
                    unset($data);
                }
            }

            self::returnMsg(200);
        } catch (\Exception $e) {
            self::returnMsg(4400, $e);
        }
    }

    function foodCategory($category)
    {
        switch ($category) {
            case '坚果种子类':
                return 'nuts_class';
            case '菌藻类':
            case '蔬菜类及其制品':
                return 'vegetable_class';
            case '禽肉类及其制品':
            case '蛋类及其制品':
            case '畜肉类及其制品':
            case '鱼虾蟹贝类':
                return 'meat_egg_class';
            case '乳类及其制品':
                return 'milk_class';
            case '水果类及其制品':
                return 'fruit_class';
            case '干豆类及其制品':
                return 'bean_class';
            case '植物油':
            case '动物油脂类':
                return 'oil_class';
            case '薯类淀粉及其制品':
                return 'potato_class';
            case '谷类及其制品':
                return 'cereal_class';
            default:
                return '';
        }
    }
}