<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    TestModel.php
 * @author      rule.huang <rule.huang@doctopia.com.cn>
 * @datetime    2019/7/23 22:58
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace app\test\model;


use think\Model;

class TestModel extends Model
{

    public $name;
    // 构造方法，调用类时自动运行
    public function __construct($name = '默认名称')
    {
        $this->name = $name;
    }
    public function set($name)
    {
        $this->name = $name;
    }
    public function get()
    {
        return '当前方法为：'.__METHOD__.'当前属性为：'.$this->name;
    }
}