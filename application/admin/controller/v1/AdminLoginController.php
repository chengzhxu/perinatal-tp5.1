<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    AdminLoginController.php
 * @author      rule.huang <rule.huang@doctopia.com.cn>
 * @datetime    2019/8/5 10:58
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\admin\controller\v1;

use app\admin\model\HospitalModel;
use app\admin\model\SysUserModel;
use app\admin\model\SysUserRoleModel;
use app\admin\validate\SysUseValidate;
use app\common\logic\redis\RedisManager;
use app\utils\AdminSend;
use app\utils\Constant;
use Firebase\JWT\JWT;
use think\Controller;
use think\facade\Cache;
use think\facade\Config;
use think\Request;

/**
 * Class AdminLoginController
 *
 * @datetime    2019/8/6 13:19
 * @description : 后台登陆控制层
 * @package     app\admin\controller\v1
 */
class AdminLoginController extends Controller
{

    use AdminSend;

    /**
     * 方法描述 : 后台登陆
     * 用户名 密码 医院
     *
     * @param Request $request : 请求参数
     * @return JWTAuth
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     * @author   rule
     * @datetime 2019/8/5 11:00
     */
    public function login(Request $request)
    {
        $data = $request->param();

        $validate = new SysUseValidate();
        //校验账号信息
        if (!$validate->scene('login')->check($data)) {

            self::returnMsg(999, $validate->getError(), '格式校验错误！');
        }

        //查询账号信息
        $sysUserModel =
            SysUserModel::where(['is_delete' => 0, 'op_status' => 0, 'user_name' => $data["username"]])->find();
        //用户校验
        if (empty($sysUserModel)) {

            self::returnMsg(999, [], "用户信息不存在");
        }
        //截取字符串
        $signKey = substr(Config::get("adminapi.sign_key"), 2, 10);
        $pwd = Md5($signKey.$data["password"]);
        $userPwd = $sysUserModel['user_pwd'];
        if ($pwd != $userPwd) {

            $count = Cache::store('redis')->get(sprintf(Constant::REDIS_ADMIN_LOGIN, md5($data["username"])));
            if ($count != false) {
                if ($count == Constant::LOGIN_ERROR_COUNT) {
                    self::returnMsg(4400, [], '账户已被锁定，请于30分钟后尝试操作');
                } else {
                    Cache::store('redis')->set(
                        sprintf(Constant::REDIS_ADMIN_LOGIN, md5($data["username"])),
                        $count + 1,
                        1800
                    );
                }
            } else {
                Cache::store('redis')->set(
                    sprintf(Constant::REDIS_ADMIN_LOGIN, md5($data["username"])),
                    1,
                    1800
                );
            }

            self::returnMsg(999, [], "用户名或密码不正确");
        }

        Cache::store('redis')->rm(sprintf(Constant::REDIS_ADMIN_LOGIN, md5($data["username"])));
        //key
        $key = Config::get("adminapi.token_key");
        $time = time(); //当前时间

        $hospitalInfo = HospitalModel::where(["id" => $sysUserModel['hospital_id']])->find();
        if(!empty($hospitalInfo)) {

            $hospitalId = $sysUserModel['hospital_id'];
            $hospitalName = $hospitalInfo['name'];
        } else {
            $hospitalId = 0;
            $hospitalName = '围产医院';
        }

        //当前角色id

        $roleData = SysUserRoleModel::where(['user_id' => $sysUserModel['id']]) ->find();
        if(!empty($roleData)) {

            $roleId = $roleData['role_id'];
        }
        //公用信息
        $token = [
            //签发者 可选
            'iss'  => 'http://wechat.doctopia.com.cn',
            'iat'  => $time, //签发时间
            'data' => [ //自定义信息，不要定义敏感信息
                        'userId'       => $sysUserModel['id'],
                        'hospitalId'   => $hospitalId,
                        'userName'     => $data['username'],
                        'hospitalName' => $hospitalName,
                        'userNickName' => $sysUserModel['user_nickname'],
                        'mobile'       => $sysUserModel['mobile'],
                        'roleId'       => $roleId
            ],
        ];

        $access_token = $token;
        //token标识，请求接口的token
        $access_token['scopes'] = 'role_access';
        //access_token过期时间,这里设置2个小时
        $access_token['exp'] = $time + Constant::TWO_HOURS;

        $refresh_token = $token;
        //token标识，刷新access_token
        $refresh_token['scopes'] = 'role_refresh';
        //refresh_token过期时间,这里设置30天
        $refresh_token['exp'] = $time + Constant::TWO_HOURS;

        $jsonList = [
            'token' => JWT::encode($access_token, $key),
            //            'refresh_token' => JWT::encode($refresh_token, $key),
            //            'token_type'    => 'bearer',
        ];

        Header("HTTP/1.1 201 Created");

        $redis = RedisManager::getRedisConn();

        $redis->set(
            sprintf(Constant::USER_INFO, $data['username']),
            JWT::encode($access_token, $key),
            Constant::TWO_HOURS
        );

        self::returnMsg(200, $jsonList, '请求成功');
    }

    /**
     * 方法描述 : 注销登陆
     *
     * @param Request $request
     * @author   rule
     * @datetime 2019/8/6 20:59
     *
     */
    public function logout(Request $request)
    {
        //token信息
        $token = $request->header("token");

        $redis = RedisManager::getRedisConn();

        $userInfo= self::jwtDecodeUserInfo($token);

        $key = ((array)$userInfo['data'])["userName"];

        //删除key
        $redis->del(sprintf(Constant::USER_INFO, $key));

        self::returnMsg(200, [], "注销成功");
    }

    /**
     * 方法描述 : 加密token
     *
     * @param Request $request
     * @return false|string
     * @author   rule
     * @datetime 2019/8/6 14:56
     *
     */
    public function jwtencode(Request $request)
    {

        $name = $request->param("name");
        $time = time(); //当前时间
        $key = Config::get("adminapi.tokenKey"); //key

        $token = [
            'iss'  => 'http://www.helloweba.net', //签发者 可选
            'iat'  => $time, //签发时间
            'data' => [ //自定义信息，不要定义敏感信息
                        'userid'      => 1,
                        'hospital_id' => 1,
                        'userName'    => $name,
            ],
        ];

        $access_token = $token; // access_token
        $access_token['scopes'] = 'role_access'; //token标识，请求接口的token
        $access_token['exp'] = $time + Constant::TWO_HOURS; //access_token过期时间,这里设置2个小时

        $refresh_token = $token; //refresh_token
        $refresh_token['scopes'] = 'role_refresh'; //token标识，刷新access_token
        $refresh_token['exp'] = $time + Constant::TWO_HOURS; //refresh_token过期时间,这里设置30天

        $jsonList = [
            'access_token' => JWT::encode($access_token, $key),
        ];
        Header("HTTP/1.1 201 Created");

        self::returnMsg(200, $jsonList);
    }


    /**
     * 方法描述 : 解密token 获取用户keyId
     *
     * @param $token : 用户token
     * @return array
     * @author   rule
     * @datetime 2019/8/6 14:54
     *
     */
    public function jwtDecodeUserInfo($token)
    {
        $key = Config::get("adminapi.token_key"); //key

        $decoded = JWT::decode($token, $key, array('HS256'));

        $decoded_array = (array)$decoded;

        return $decoded_array;
    }

    /**
     * 方法描述 : 加密
     *
     * @author   rule
     * @datetime 2019/8/17 10:22
     *
     */
    public function decodeIncode()
    {
        $key = Config::get("adminapi.tokenKey"); //key
        $token = [
            //签发者 可选
            'iss'  => 'http://www.helloweba.net',
            //签发时间
            'iat'  => time(),
            //自定义信息，不要定义敏感信息
            'data' => [
                        'userid'      => 1,
                        'hospital_id' => 1,
                        'userName'    => "zhangsan",
            ],
        ];
        // access_token
        $access_token = $token;
        //token标识，请求接口的token
        $access_token['scopes'] = 'role_access';
        //access_token过期时间,这里设置2个小时
        $access_token['exp'] = time() + 7200;

        $jwt = JWT::encode($access_token, $key);
        $decoded = JWT::decode($jwt, $key, array('HS256'));

        $decoded_array = (array)$decoded;

        self::returnMsg(200, $decoded_array);
    }
}