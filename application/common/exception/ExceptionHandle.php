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

use Exception;
use think\exception\Handle;
use think\Facade\Request;

class ExceptionHandle extends Handle
{

    // HTTP 状态码
    public $code;

    //  自定义错误码
    public $errorCode;

    // 错误信息
    public $msg;

    public function render(Exception $e)
    {
        $request = Request::instance();

        // 参数验证错误
        if ($e instanceof BaseException) {
            $result = [
                'msg'         => $e->msg,
                'errorCode'   => $e->errorCode,
                'request_url' => $request->url()
            ];

            return json($result, $e->code);
        }

        if (config('app_debug')) {
            // 调试状态下需要显示TP默认的异常页面，因为TP的默认页面
            // 很容易看出问题
            return parent::render($e);
        }

        $result = [
            'msg'         => '服务器内部错误，不想告诉你',
            'errorCode'   => 5000000,
            'request_url' => $request->url()
        ];

        return json($result, 500);
    }
}