<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @author      zhd <Kirito.zhang@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2021/8/19 17:21
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\common\service;


class DeliveryService
{

    private $macrosomia;
    private $premature;
    private $infant;

    public function __construct()
    {
        $this->macrosomia = 4000;
        $this->premature = 37;
        $this->infant = 2500;
    }

    public function operationDelivery($param)
    {

    }
}