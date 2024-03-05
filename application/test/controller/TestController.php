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
use app\utils\CommonUtil;
use app\utils\DateUtil;
use app\utils\Send;
use think\Db;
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
     * 一次性的，代码更新数据库
     * @throws \PHPExcel_Reader_Exception
     */
    public function updateDBWithExcel(Request $request)
    {
        $testStr = $request->param('testStr', '');
        if (empty($testStr) || $testStr != 'errorN0tDo') self::returnMsg(200);
        $fileUrl = 'https://yly-resource.doctopia.com.cn/weichan/food_list.xlsx';
        if (!@fopen($fileUrl, "r")) self::returnMsg(4400, [], "文件不存在");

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
        $sheet = $objPHPExcel->getSheet(0);
//        $objPHPExcel->getAllSheets();
        $rowNum = $sheet->getHighestRow();
        $wx = new Weixin();

        for ($i = 2; $i <= $rowNum; $i++) {
            $code = $sheet->getCellByColumnAndRow(2, $i)->getValue();
            $dbRow = $wx->queryCommon('t_standard_food', ['food_code' => $code, 'is_delete' => 0], 'id');
            if (empty($wx)) {
                print_r('不存在');
            } else {
                print_r('存在');
            }
            print_r($code);
            exit();
        }

        self::returnMsg(200);
    }
}