<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @author      zhd <Kirito.chen@doctopia.com.cn>
 * Created by   PhpStorm
 * @date        2019/7/8 20:39
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @license     http://www.doctopia.com.cn/
 * @since       Version 2.0.0
 * @filesource
 */

namespace app\utils;


class WxUrlConstant
{

    // token 接口
const TOKEN = "https://api.weixin.qq.com/cgi-bin/token?grant_type=client_credential&appid=%s&secret=%s";

    // 创建菜单
const MENU_CREATE = "https://api.weixin.qq.com/cgi-bin/menu/create?access_token=%s";

    // 创建个性化菜单
const MENU_ADDCONDITIONAL = "https://api.weixin.qq.com/cgi-bin/menu/addconditional?access_token=%s";

    // 删除菜单
const MENU_DELETE = "https://api.weixin.qq.com/cgi-bin/menu/delete?access_token=%s";

    // 获取账号粉丝信息
const GET_FANS_INFO = "https://api.weixin.qq.com/cgi-bin/user/info?access_token=%s&openid=%s&lang=zh_CN";

    // 获取账号粉丝列表
const GET_FANS_LIST = "https://api.weixin.qq.com/cgi-bin/user/get?access_token=%s";

    // 获取批量素材
const GET_BATCH_MATERIAL = "https://api.weixin.qq.com/cgi-bin/material/batchget_material?access_token=%s";

    // 上传多媒体资料接口-临时 
const UPLOAD_MEDIA = "http://api.weixin.qq.com/cgi-bin/media/upload?access_token=%s&type=%s";

    // 上传永久素材：图文-临时
const UPLOAD_NEWS = "https://api.weixin.qq.com/cgi-bin/media/uploadnews?access_token=%s";

    // 群发接口
const MASS_SEND = "https://api.weixin.qq.com/cgi-bin/message/mass/send?access_token=%s";

    // 网页授权OAuth2.0获取code
const GET_OAUTH_CODE = "https://open.weixin.qq.com/connect/oauth2/authorize?appid=%s&redirect_uri=%s&response_type=%s&scope=%s&state=%s#wechat_redirect";

    // 网页授权OAuth2.0获取token
const GET_OAUTH_TOKEN = "https://api.weixin.qq.com/sns/oauth2/access_token?appid=%s&secret=%s&code=%s&grant_type=authorization_code";

    // 网页授权OAuth2.0获取用户信息
const GET_OAUTH_USERINFO = "https://api.weixin.qq.com/sns/userinfo?access_token=%s&openid=%s&lang=zh_CN";

    // 生成二维码
const CREATE_QRCODE = "https://api.weixin.qq.com/cgi-bin/qrcode/create?access_token=%s";

    // 根据ticket获取二维码图片
const SHOW_QRCODE = "https://mp.weixin.qq.com/cgi-bin/showqrcode?ticket=%s";

    // js ticket
const GET_JSAPI_TICKET = "https://api.weixin.qq.com/cgi-bin/ticket/getticket?access_token=%s&type=%s";

    // 发送客服消息
const SEND_CUSTOM_MESSAGE = "https://api.weixin.qq.com/cgi-bin/message/custom/send?access_token=%s";

    // 模板消息接口
const SEND_TEMPLATE_MESSAGE = "https://api.weixin.qq.com/cgi-bin/message/template/send?access_token=%s";

    // 微信服务器ip
const CALLBACKIP = "https://api.weixin.qq.com/cgi-bin/getcallbackip?access_token=%s";

    // 统一下单订购接口
const PAY_UNIFIEDORDER = "https://api.mch.weixin.qq.com/pay/unifiedorder";

    // 上传永久图片素材
const UPLOAD_MATERIAL_IMG = "https://api.weixin.qq.com/cgi-bin/media/uploadimg?access_token=%s";

    // 新增其他类型永久素材
const ADD_MATERIAL = "https://api.weixin.qq.com/cgi-bin/material/add_material?access_token=%s&type=%s";

    // 新增永久图文素材
const ADD_NEWS_MATERIAL = "https://api.weixin.qq.com/cgi-bin/material/add_news?access_token=%s";

    // 根据media_id来获取永久素材
const GET_MATERIAL = "https://api.weixin.qq.com/cgi-bin/material/get_material?access_token=%s";
    //获取临时素材  GET
const GET_MEDIA="https://api.weixin.qq.com/cgi-bin/media/get?access_token=%s&media_id=%s";

    // 根据media_id来删除永久图文素材
const DELETE_MATERIAL = "https://api.weixin.qq.com/cgi-bin/material/del_material?access_token=%s";

    // 修改永久图文url
const UPDATE_NEWS_MATERIAL = "https://api.weixin.qq.com/cgi-bin/material/update_news?access_token=%s";

    //获取用户标签列表
const GET_USER_TAG = "https://api.weixin.qq.com/cgi-bin/tags/get?access_token=%s";

    //创建用户标签
const CREATE_USER_TAG = "https://api.weixin.qq.com/cgi-bin/tags/create?access_token=%s";

    //获取标签下粉丝列表
const GET_USER_LIST_BY_TAG="https://api.weixin.qq.com/cgi-bin/user/tag/get?access_token=%s";

    //删除用户标签
const DELETE_USER_TAG = "https://api.weixin.qq.com/cgi-bin/tags/delete?access_token=%s";

//批量给用户打标签
const BATCH_TAGS = "https://api.weixin.qq.com/cgi-bin/tags/members/batchtagging?access_token=%s";

//批量取消用户标签
const BATCH_UN_TAGS = "https://api.weixin.qq.com/cgi-bin/tags/members/batchuntagging?access_token=%s";


    /**
     * ###群发相关接口
     */
    /**
     * 临时素材接口-上传视频-POST
     */
const UPLOAD_VIDEO="https://api.weixin.qq.com/cgi-bin/media/uploadvideo?access_token=%s";

    /**
     * 根据标签进行群发-POST
     */
const MASS_TAG="https://api.weixin.qq.com/cgi-bin/message/mass/sendall?access_token=%s";

    /**
     * 根据openid列表进行群发-POST
     */
const MASS_OPENID="https://api.weixin.qq.com/cgi-bin/message/mass/send?access_token=%s";

    /**
     * 删除群发（图文和视频）-POST
     */
const MASS_DELETE="https://api.weixin.qq.com/cgi-bin/message/mass/delete?access_token=%s";

    /**
     * 群发预览-POST
     */
const MASS_PREVIEW="https://api.weixin.qq.com/cgi-bin/message/mass/preview?access_token=%s";

    /**
     * 查询群发消息发送状态-POST
     */
const MASS_STATUS="https://api.weixin.qq.com/cgi-bin/message/mass/get?access_token=%s";

    /**
     * 获取群发速度-POST
     */
const MASS_SPEED_GET="https://api.weixin.qq.com/cgi-bin/message/mass/speed/get?access_token=%s";

    /**
     * 设置群发速度-POST
     */
const MASS_SPEED_SET="https://api.weixin.qq.com/cgi-bin/message/mass/speed/set?access_token=%s";

    /**
     * ###统计分析相关接口
     */
    /**
     * 获取用户增减数据-7d-POST
     */
const GET_USER_SUMMARY="https://api.weixin.qq.com/datacube/getusersummary?access_token=%s";
    /**
     * 获取累计用户数据-7d-POST
     */
const GET_USER_CUMULATE="https://api.weixin.qq.com/datacube/getusercumulate?access_token=%s";

    /**
     * 获取图文群发每日数据-1d-POST
     */
const GET_ARTICLE_SUMMARY="https://api.weixin.qq.com/datacube/getarticlesummary?access_token=%s";
    /**
     * 获取图文群发总数据-1d-POST
     */
const GET_ARTICLE_TOTAL="https://api.weixin.qq.com/datacube/getarticletotal?access_token=%s";
    /**
     * 获取图文统计数据-3d-POST
     */
const GET_ARTICLE_READ="https://api.weixin.qq.com/datacube/getuserread?access_token=%s";
    /**
     * 获取图文统计分时数据-1d-POST
     */
const GET_ARTICLE_READHOUR="https://api.weixin.qq.com/datacube/getuserreadhour?access_token=%s";
    /**
     * 获取图文分享转发数据-7d-POST
     */
const GET_ARTICLE_SHARE="https://api.weixin.qq.com/datacube/getusershare?access_token=%s";
    /**
     * 获取图文分享转发分时数据-1d-POST
     */
const GET_ARTICLE_SHAREHOUR="https://api.weixin.qq.com/datacube/getusersharehour?access_token=%s";

    /**
     * 获取消息发送概况数据-7d-POST
     */
const GET_UPSTREAM_MSG="https://api.weixin.qq.com/datacube/getupstreammsg?access_token=%s";
    /**
     * 获取消息分送分时数据-1d-POST
     */
const GET_UPSTREAM_MSGHOUR="https://api.weixin.qq.com/datacube/getupstreammsghour?access_token=%s";
    /**
     * 获取消息发送周数据-30d-POST
     */
const GET_UPSTREAM_MSGWEEK="https://api.weixin.qq.com/datacube/getupstreammsgweek?access_token=%s";
    /**
     * 获取消息发送月数据-30d-POST
     */
const GET_UPSTREAM_MSGMONTH="https://api.weixin.qq.com/datacube/getupstreammsgmonth?access_token=%s";
    /**
     * 获取消息发送分布数据-15d-POST
     */
const GET_UPSTREAM_MSGDIST="https://api.weixin.qq.com/datacube/getupstreammsgdist?access_token=%s";
    /**
     * 获取消息发送分布周数据-30d-POST
     */
const GET_UPSTREAM_MSGDISTWEEK="https://api.weixin.qq.com/datacube/getupstreammsgdistweek?access_token=%s";
    /**
     * 获取消息发送分布月数据-30d-POST
     */
const GET_UPSTREAM_MSGDISTMONTH="https://api.weixin.qq.com/datacube/getupstreammsgdistmonth?access_token=%s";

    /**
     * 获取接口分析数据-30d-POST
     */
const GET_INTERFACE_SUMMARY="https://api.weixin.qq.com/datacube/getinterfacesummary?access_token=%s";
    /**
     * 获取接口分析分时数据-1d-POST
     */
const GET_INTERFACE_SUMMARYHOUR="https://api.weixin.qq.com/datacube/getinterfacesummaryhour?access_token=%s";


const TICKET = "https://mp.weixin.qq.com/cgi-bin/showqrcode?ticket=%s&employeeId=%s";

const TICKETDOC = "https://mp.weixin.qq.com/cgi-bin/showqrcode?ticket=%s";
}