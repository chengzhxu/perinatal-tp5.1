<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2021/3/2 16:54
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\doctor\controller\v1;


use app\common\model\Weixin;
use app\common\model\WxUserInfoModel;
use app\common\service\StudioService;
use app\consumer\model\BloodSugarModel;
use app\doctor\model\RecipeModel;
use app\doctor\validate\RecipeValidate;
use app\utils\RemarkUtil;
use think\Request;

/**
 * Class RecipeController
 * @package app\doctor\controller\v1
 * 医护端pc 食谱模板设置
 */
class RecipeController extends UserInfoController
{

    /**
     * 方法描述 保存医院自定义食谱
     *
     * @author   zhd
     * @date 2021-03-02 16:56:30
     * @name time
     * @param Request $request
     */
    public function saveRecipeTemplate(Request $request)
    {

        $param = $request->post();

        $validate = new RecipeValidate();
        if ($param['category'] == 'gdm') {
            if (!$validate->scene('saveRecipeTemplate')->check($param)) {
                self::returnMsg(4400, [], $validate->getError());
            }
        } else {
            if (!$validate->scene('saveOtherRecipeTemplate')->check($param)) {
                self::returnMsg(4400, [], $validate->getError());
            }
        }

        /** 校验签名 */
        self::checkSign(
            $this->userInfo['unionid'],
            $this->userInfo['openid'],
            __METHOD__,
            WxUserInfoModel::USER_TYPE_DOCTOR,
            RemarkUtil::remark(__FUNCTION__)
        );


        $weightRatio = isset($param['weightRatio']) ? json_encode($param['weightRatio'], JSON_UNESCAPED_UNICODE) : null;

        $data = [
            'calorie' => isset($param['calorie']) ? $param['calorie'] : null,
            'title' => $param['title'],
            'recipe' => json_encode($param['recipe'], JSON_UNESCAPED_UNICODE),
            'distribution_list' => isset($param['distributionList']) ? json_encode($param['distributionList'], JSON_UNESCAPED_UNICODE) : null,
            'weight_ratio' => $weightRatio,
            'radio' => isset($param['radio']) ? json_encode($param['radio'], JSON_UNESCAPED_UNICODE) : null,
            'rel_outpatient_id' => $this->userInfo['relOutpatientId'],
            'food_num' => isset($param['weightRatio']['total_num']['num']) ? $param['weightRatio']['total_num']['num'] : null,
            'category' => $param['category'],
            'remark' => isset($param['remark']) ? $param['remark'] : '',
        ];

        $weiXin = new Weixin();
        if (isset($param['templateId']) && $param['templateId'] != '') {

            $weiXin->updateCommon('t_recipe_template', ['id' => $param['templateId'], 'is_delete' => 0], $data);
        } else {

            $count = $weiXin->countCommon('t_recipe_template', ['rel_outpatient_id' => $this->userInfo['relOutpatientId'], 'is_delete' => 0, 'title' => $param['title']]);

            if ($count == 1) {
                self::returnMsg(4400, [], '已存在该标题的食谱，请更换标题');
            }
            $weiXin->insertCommon('t_recipe_template', $data);
        }

        self::returnMsg();
    }

    /**
     * 方法描述 设置GDM默认食谱模板
     *
     * @author   zhd
     * @date 2021-03-02 17:43:30
     * @name time
     * @param Request $request
     */
    public function setDefaultTemplate(Request $request)
    {

        $param = $request->put();
        if (!isset($param['templateId']) || $param['templateId'] == '') {
            self::returnMsg(4400);
        }

        /** 校验签名 */
        self::checkSign(
            $this->userInfo['unionid'],
            $this->userInfo['openid'],
            __METHOD__,
            WxUserInfoModel::USER_TYPE_DOCTOR,
            RemarkUtil::remark(__FUNCTION__)
        );

        $weiXin = new Weixin();
        $recipeInfo = $weiXin->queryCommon('t_recipe_template', ['id' => $param['templateId'], 'is_delete' => 0], 'id, calorie');
        if (empty($recipeInfo)) {
            self::returnMsg(4400, [], '食谱模板信息未找到');
        }

        $calorie = $recipeInfo['calorie'];

        // 1 为设置默认模板
        if ($param['type'] == 1) {
            // 取消该热卡模板下的所有的食谱模板
            $weiXin->updateCommon('t_recipe_template',
                [
                    'calorie' => $calorie,
                    'rel_outpatient_id' => $this->userInfo['relOutpatientId'],
                    'is_default' => 1,
                    'is_delete' => 0
                ], ['is_default' => 0]);

            $weiXin->updateCommon('t_recipe_template', ['id' => $param['templateId'], 'is_delete' => 0], ['is_default' => 1]);
        } else {
            // 设置为非默认模板
            $weiXin->updateCommon('t_recipe_template', ['id' => $param['templateId'], 'is_delete' => 0], ['is_default' => 0]);
        }

        self::returnMsg();
    }

    /**
     * 方法描述 删除食谱模板
     *
     * @author   zhd
     * @date 2021-03-03 13:53:30
     * @name time
     * @param Request $request
     */
    public function delRecipeTemplate(Request $request)
    {

        $templateId = $request->put('templateId', '');
        if ($templateId == '') {
            self::returnMsg(4400);
        }

        /** 校验签名 */
        self::checkSign(
            $this->userInfo['unionid'],
            $this->userInfo['openid'],
            __METHOD__,
            WxUserInfoModel::USER_TYPE_DOCTOR,
            RemarkUtil::remark(__FUNCTION__)
        );

        $weiXin = new Weixin();

        $count = $weiXin->countCommon('t_recipe_template', ['id' => $templateId, 'is_delete' => 0, 'rel_outpatient_id' => $this->userInfo['relOutpatientId']]);
        if ($count == 0) {
            self::returnMsg(4400, [], '食谱模板未发现');
        }

        $weiXin->updateCommon('t_recipe_template', ['id' => $templateId, 'is_delete' => 0], ['is_delete' => 1]);

        self::returnMsg();
    }


    /**
     * 方法描述 食谱列表
     *
     * @author   zhd
     * @date 2021-03-03 13:50:30
     * @name time
     * @param Request $request
     */
    public function recipeList(Request $request)
    {

        /** 校验签名 */
        self::checkSign(
            $this->userInfo['unionid'],
            $this->userInfo['openid'],
            __METHOD__,
            WxUserInfoModel::USER_TYPE_DOCTOR,
            RemarkUtil::remark(__FUNCTION__)
        );

        $page = $request->get('page', 1);
        $pageSize = $request->get('pageSize', 10);
        $calorie = $request->get('calorie', '');
        $title = $request->get('title', '');
        $category = $request->get('category', '');

        $recipeModel = new RecipeModel();
        $data = $recipeModel->recipeList($calorie, $title, $category, $this->userInfo['relOutpatientId'],$page, $pageSize);

        $resArray = $data->toArray();
        $dataList = $resArray['data'];

        foreach ($dataList as $item => $value) {
            $dataList[$item]['recipe'] = json_decode($value['recipe'], true);
        }

        $page = getPage($resArray['current_page'], $resArray['per_page'], $resArray['total']);

        self::returnMsg(200, ['page' => $page, 'data' => $dataList]);
    }

    /**
     * 方法描述 获取自定义食谱信息
     *
     * @author   zhd
     * @date 2021-03-08 17:09:30
     * @name time
     * @param Request $request
     */
    public function customRecipeTemplate($hotCardValue)
    {

        /** 校验签名 */
        self::checkSign(
            $this->userInfo['unionid'],
            $this->userInfo['openid'],
            __METHOD__,
            WxUserInfoModel::USER_TYPE_DOCTOR,
            RemarkUtil::remark(__FUNCTION__)
        );

        $result = (new StudioService())->targetRecipeTemplate($hotCardValue, $this->userInfo['relOutpatientId']);

        self::returnMsg(200, $result);
    }

    /**
     * 方法描述
     *
     * @author   zhd
     * @date 获取食谱详情
     * @param
     * @name time
     */
    public function recipeInfo(Request $request)
    {

        $templateId = $request->get('templateId', '');

        if ($templateId == '') {
            self::returnMsg(4400);
        }

        /** 校验签名 */
        self::checkSign(
            $this->userInfo['unionid'],
            $this->userInfo['openid'],
            __METHOD__,
            WxUserInfoModel::USER_TYPE_DOCTOR,
            RemarkUtil::remark(__FUNCTION__)
        );

        $weiXin = new Weixin();
        $recipeInfo = $weiXin->queryCommon('t_recipe_template', ['id' => $templateId, 'is_delete' => 0], 'calorie, food_num foodNum, title, recipe, distribution_list distributionList, weight_ratio weightRatio, is_default isDefault, radio, remark, category');

        if (empty($recipeInfo)) {
            self::returnMsg(4400, [], '食谱未发现');
        }

        $recipeInfo['recipe'] = json_decode($recipeInfo['recipe'], true);
        $recipeInfo['distributionList'] = json_decode($recipeInfo['distributionList'], true);
        $recipeInfo['weightRatio'] = json_decode($recipeInfo['weightRatio'], true);
        $recipeInfo['radio'] = json_decode($recipeInfo['radio'], true);

        self::returnMsg(200, $recipeInfo);
    }

    /**
     * 方法描述 获取分类内容标题
     *
     * @author   zhd
     * @date 2021-03-31 17:51:30
     * @param $request
     * @name time
     */
    public function getCategoryItem(Request $request)
    {

        $category = $request->get('category', '');
        if ($category == '') {
            self::returnMsg(4400);
        }

        /** 校验签名 */
        self::checkSign(
            $this->userInfo['unionid'],
            $this->userInfo['openid'],
            __METHOD__,
            WxUserInfoModel::USER_TYPE_DOCTOR,
            RemarkUtil::remark(__FUNCTION__)
        );

        $bloodSugarModel = new BloodSugarModel();
        switch ($category) {
            case 'system' :

                $result = $bloodSugarModel->selectCommon('t_nutrition_distribution', ['is_delete' => 0], 'template_type title, id templateId, "gdm" as "category", template_type hotCardValue', 'template_type desc');
                break;

            default:
                $result = $bloodSugarModel->selectCommon('t_recipe_template', ['category' => $category, 'rel_outpatient_id' => $this->userInfo['relOutpatientId'], 'is_delete' => 0], "title, id templateId, '{$category}' as 'category'");
                break;
        }

        self::returnMsg(200, $result);
    }
}