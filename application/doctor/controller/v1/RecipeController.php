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
        if (!$validate->scene('evaluation')->check($param)) {
            self::returnMsg(4400, [], $validate->getError());
        }

        /** 校验签名 */
        self::checkSign(
            $this->userInfo['unionid'],
            $this->userInfo['openid'],
            __METHOD__,
            WxUserInfoModel::USER_TYPE_DOCTOR,
            RemarkUtil::remark(__FUNCTION__)
        );

        $data = [
            'template_type' => $param['templateType'],
            'title' => $param['title'],
            'recipe' => json_encode($param['recipe'], JSON_UNESCAPED_UNICODE),
            'rel_outpatient_id' => $this->userInfo['rel_outpatient_id']
        ];

        $weiXin = new Weixin();
        if (isset($param['templateId']) && $param['templateId'] != '') {
            $weiXin->updateCommon('t_recipe_template', ['id' => $param['templateId'], 'is_delete' => 0], $data);
        } else {
            $weiXin->insertCommon('t_recipe_template', $data);
        }

        self::returnMsg();
    }

}