<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    BaseException.php
 * @author      Dylan.Zhou <Dylan.Zhou@doctopia.com.cn>
 * @datetime    2019-07-26 17:42
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\common\exception;

use think\Exception;
use Throwable;

class BaseException extends Exception
{

    // HTTP 状态码
    public $code;

    //  自定义错误码
    public $errorCode;

    // 错误信息
    public $msg;

    public function __construct($params = [], $code = 0, Throwable $previous = null)
    {
        // 如果传了 code
        if (array_key_exists('code', $params)) {
            $this->code = $params['code'];
        }

        // 如果传了 errorCode
        if (array_key_exists('errorCode', $params)) {
            $this->errorCode = $params['errorCode'];
        }

        // 如果传了 msg
        if (array_key_exists('msg', $params)) {
            $this->msg = $params['msg'];
        }
    }
}