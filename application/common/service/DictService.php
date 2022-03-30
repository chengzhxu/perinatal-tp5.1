<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename：  DictService.php
 * @author：    Clien <clien.chen@doctopia.com.cn>
 * @datetime：  2022/3/28 17:42
 * @license    http://www.doctopia.com.cn/
 * @since      Version 1.0.0
 */

namespace app\common\service;

use app\common\model\SysDictModel;

class DictService
{
    public function getTempVideoList(array $params)
    {
        if (empty($params['dictCode'])) {
            return [];
        }

        $page     = !empty($params['page']) ? $params['page'] : 1;
        $pageSize = !empty($params['pageSize']) ? $params['pageSize'] : 10;

        $data = (new SysDictModel())->searchDictList('video_list', $page, $pageSize);

        if ( !empty($data)) {
            $list = [];
            foreach ($data as $k => $v) {
                $list[$k] = [
                    'title'  => $v['item_key'],
                    'url'    => $v['item_value'],
                    'banner' => $v['item_value1']
                ];
            }

            return $list;
        }

        return [];
    }
}

