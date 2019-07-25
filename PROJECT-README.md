
围产项目框架说明
===============
1. 路由配置信息  route 
2. 返回格式统一按照json 格式
不带有分页信息
  ```json
  {
     "code" : "200",
     "msg"  : "请求成功",
     "data" : {
          
     }
  }  
```
带有分页信息
```json
{
     "code" : "200",
     "msg"  : "请求成功",
     "data" : {
          "list": [
          
          ],
          "page": {
            "total": 10,
            "curpage":1,
            "pageSize": 10,
            "totalPage": 10 
          }
     }
  }  
```
3. 接口按照restful格式设置
   参考 : http://www.ruanyifeng.com/blog/2018/10/restful-api-best-practices.html
   
     HTTP方法   | URI  | 描述 | 幂等 | 安全
   |  ----  | ----  | ---- | ---- | ---- |
   | GET  | /v1/consumer/evaluations | 获取测评列表信息| 是 | 是 |
   | GET  | /v1/consumer/evaluations/{id} | 获取测评列表信息| 是 | 是 |
   | POST | /v1/consumer/evaluations | 添加测评信息| 否 | 否|
   | PUT | /v1/consumer/evaluations/{id} | 更新测评所有信息| 是 | 否|
   | DELETE | /v1/consumer/evaluations/{id} | 删除测评信息| 是 | 否|
   | PATCH | /v1/consumer/evaluations/{id} | 更新测评部分信息| 是 | 否|
   
4. 根据模块来命名 controller 模块后都加Controller 后缀
   Model 模块都加Model后缀

采用git flow 管理项目,参照https://danielkummer.github.io/git-flow-cheatsheet/index.zh_CN.html


test　作为５.１测试参考 

1. 统一的返回格式
2. 全部路由的定义 参考
3. 日志接入seaslog  
