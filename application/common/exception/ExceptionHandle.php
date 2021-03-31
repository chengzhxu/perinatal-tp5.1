<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    ExceptionHandle.php
 * @author      Dylan.Zhou <Dylan.Zhou@doctopia.com.cn>
 * @datetime    2019-07-24 11:35
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\common\exception;

use app\utils\Error;
use Exception;
use think\exception\Handle;
use think\facade\Request;

class ExceptionHandle extends Handle
{

    public function render(Exception $e)
    {
        $request = Request::instance();

        // 参数验证错误
        if ($e instanceof BaseException) {
            $result = [
                'msg'         => $e->msg ?: Error::message($e->code),
                'code'        => $e->code,
                'request_url' => $request->url()
            ];

            return json($result, 200);
        }

        $render = parent::render($e);
        if (config('app_exception')) {
            // 调试状态下需要显示TP默认的异常页面，因为TP的默认页面
            // 很容易看出问题
            return $render;
        }

        sendMail($render->getData());

        $result = [
            'msg'         => '服务器内部错误',
            'code'        => 5000000,
            'request_url' => $request->url()
        ];

        return json($result, 500);
    }
}