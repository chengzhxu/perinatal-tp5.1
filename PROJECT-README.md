
围产项目框架说明
===============
获取当前用户基本信息：
继承 extends UserInfoController

路由规则：
1. 路由配置信息  route 
2. 返回格式统一按照json 格式
不带有分页信息
  ```json
  {
     "code" : 10000,
     "msg"  : "请求成功",
     "content" : {
          
     }
  }  
```
带有分页信息
```json
{
     "code" : 10000,
     "msg"  : "请求成功",
     "content" : {
          "data": [
          
          ],
          "page": {
            "total": 100,
            "page":1,
            "pageSize": 10,
            "totalPage": 10 
          }
     }
  }  
```
异常定义
```json
{
   "code": 400,
   "msg": "请求参数异常"
}
```

3. http码及业务码定义

    code码 | 类型 |msg内容 
   |  ----   | ---- |---- |
   |  0  | 业务码 |请求成功 |
   |  111  | 业务码 |添加失败 |
   |  222  | 业务码 |更新失败 |
   |  333  | 业务码 |删除失败 |
   |  400  | http码| 请求格式有误 |
   |  404  | http码|请求的内容不存在 |
   |  500  | http码|服务器错误 |
   |  10001  | 业务码 | 医生信息不存在 |
   |  10002  | 业务码 | 医生信息保存失败|
   
 
4. 接口按照restful格式设置
   参考 : http://www.ruanyifeng.com/blog/2018/10/restful-api-best-practices.html
   
     HTTP方法   | URI  | 描述 | 幂等 | 安全
   |  ----  | ----  | ---- | ---- | ---- |
   | GET  | /v1/consumer/evaluations | 获取测评列表信息| 是 | 是 |
   | GET  | /v1/consumer/evaluations/{id} | 获取测评列表信息| 是 | 是 |
   | POST | /v1/consumer/evaluations | 添加测评信息| 否 | 否|
   | PUT | /v1/consumer/evaluations/{id} | 更新测评所有信息| 是 | 否|
   | DELETE | /v1/consumer/evaluations/{id} | 删除测评信息| 是 | 否|
   | PATCH | /v1/consumer/evaluations/{id} | 更新测评部分信息| 是 | 否|
   
5. 根据模块来命名 controller 模块后都加Controller 后缀
   Model 模块都加Model后缀

采用git flow 管理项目,参照https://danielkummer.github.io/git-flow-cheatsheet/index.zh_CN.html


test　作为５.１测试参考 

1. 统一的返回格式
2. 全部路由的定义 参考
3. 日志接入seaslog  
  参考文档 ：https://www.oschina.net/p/seaslog
```text
  extension="D:\php\phptools\myphp_www\PHPTutorial\php\php-7.1.13-nts\ext\php_seaslog.dll"
  seaslog.default_basepath="D:\phpworkspace\log"　;默认log根目录
  seaslog.default_logger=default ;
  seaslog.disting_type=1
  seaslog.disting_by_hour=1
  seaslog.use_buffer=1
  seaslog.buffer_size=100
  seaslog.level=0
  seaslog.trace_error=1
  seaslog.trace_exception=0
  
  ;所有配置信息
  [SeasLog]
  ;configuration for php SeasLog module
  extension = seaslog.so
  
  ;默认log根目录
  seaslog.default_basepath = "/var/log/www"
  
  ;默认logger目录
  seaslog.default_logger = "default"
  
  ;日期格式配置 默认"Y-m-d H:i:s"
  seaslog.default_datetime_format = "Y-m-d H:i:s"
  
  ;日志格式模板 默认"%T | %L | %P | %Q | %t | %M"
  seaslog.default_template = "%T | %L | %P | %Q | %t | %M"
  
  ;是否以目录区分Logger 1是(默认) 0否
  seaslog.disting_folder = 1
  
  ;是否以type分文件 1是 0否(默认)
  seaslog.disting_type = 0
  
  ;是否每小时划分一个文件 1是 0否(默认)
  seaslog.disting_by_hour = 0
  
  ;是否启用buffer 1是 0否(默认)
  seaslog.use_buffer = 0
  
  ;buffer中缓冲数量 默认0(不使用buffer_size)
  seaslog.buffer_size = 100
  
  ;cli运行时关闭buffer
  ;1是 0否(默认)
  seaslog.buffer_disabled_in_cli = 0
  
  ;记录日志级别，数字越大，根据级别记的日志越多。
  ;0-EMERGENCY 1-ALERT 2-CRITICAL 3-ERROR 4-WARNING 5-NOTICE 6-INFO 7-DEBUG 8-ALL
  ;默认8(所有日志)
  ;
  ;   注意, 该配置项自1.7.0版本开始有变动。
  ;   在1.7.0版本之前, 该值数字越小，根据级别记的日志越多: 
  ;   0-all 1-debug 2-info 3-notice 4-warning 5-error 6-critical 7-alert 8-emergency
  ;   1.7.0 之前的版本，该值默认为0(所有日志);
  seaslog.level = 8
  
  ;日志函数调用回溯层级
  ;影响预定义变量 %F 中的行数
  ;默认0
  seaslog.recall_depth = 0
  
  ;自动记录notice 默认0(关闭)
  seaslog.trace_notice = 0
  
  ;自动记录warning 默认0(开启)
  seaslog.trace_warning = 0
  
  ;自动记录错误 默认1(开启)
  seaslog.trace_error = 1
  
  ;自动记录异常信息 默认0(关闭)
  seaslog.trace_exception = 0
  
  ;日志存储介质 1File 2TCP 3UDP (默认为1)
  seaslog.appender = 1
  
  ;写入重试次数
  ;默认0(不重试)
  seaslog.appender_retry = 0
  
  ;接收ip 默认127.0.0.1 (当使用TCP或UDP时必填)
  seaslog.remote_host = "127.0.0.1"
  
  ;接收端口 默认514 (当使用TCP或UDP时必填)
  seaslog.remote_port = 514
  
  ;接收端口的超时时间 默认1秒
  seaslog.remote_timeout = 1
  
  ;过滤日志中的回车和换行符 (默认为0)
  seaslog.trim_wrap = 0
  
  ;是否开启抛出SeasLog自身异常  1开启(默认) 0否
  seaslog.throw_exception = 1
  
  ;是否开启忽略SeasLog自身warning  1开启(默认) 0否
  seaslog.ignore_warning = 1
  
  ;是否开启性能追踪 1开启 0关闭(默认)
  seaslog.trace_performance = 0
  
  ;性能追踪时的千分比采样率
  ;默认10，即百分之一
  seaslog.trace_performance_sample_rate = 10
  
  ;性能追踪时的开始层级 默认从第1层开始
  seaslog.trace_performance_start_depth = 1
  
  ;性能追踪时深度层级 默认5层
  seaslog.trace_performance_max_depth = 5
  
  ;性能追踪时每层的函数最大数 按wall_time降序排列top 默认top5
  seaslog.trace_performance_max_functions_per_depth = 5
  
  ;性能追踪时当前请求执行时间的记录阈值 只有当请求执行时间大于该值时，才记录性能日志 默认1000ms
  seaslog.trace_performance_min_wall_time = 1000
  
  ;性能追踪时每个方法执行时间的记录阈值 只有当方法执行时间大于该值时，才参与计算 默认10ms
  seaslog.trace_performance_min_function_wall_time = 10
```
签名校验:
```
/** 校验签名 */
self::checkSign($this->userInfo['unionid'],$this->userInfo['openid'],__METHOD__,0,'医生注册',0);
```

后台token校验器
`text
  jwt 路径
 https://github.com/firebase/php-jwt
```

