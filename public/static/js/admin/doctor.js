layui.use(['form', 'layer', 'laydate', 'table', 'laytpl', 'jquery'], function () {
    var form = layui.form,
        layer = parent.layer === undefined ? layui.layer : top.layer,
        $ = layui.jquery,
        table = layui.table;

    //表单重新渲染
    form.render();

    var tableObj = table.render({
        id: 'mainList',
        elem: '#mainList',
        url: '/v1/admin/api/docinfo',
        headers: {token: localStorage.getItem("token")},
        toolbar: true,
        title: '医生数据',
        cols: [[
            {type: 'checkbox'},
             {type: 'numbers', title: '序号', width: 50},
            {field: 'name', title: '姓名', width: 120, edit: 'text'},
            {field: 'department', title: '部门', width: 150, edit: 'text'},
            {field: 'hospitalName', title: '医院名称', width: 150, sort: true, totalRow: true},
            {field: 'subscribeTime', title: '关注时间', width: 150, sort: true, totalRow: true},
            {
                field: 'status', title: '状态', width: 100, sort: true, totalRow: true, templet: function (d) {
                    var content;
                    if (d.status == 0) {
                        content = "未注册"
                    } else if (d.status == 1) {
                        content = "未认证"
                    } else if (d.status == 2) {
                        content = "认证审核中"
                    } else if (d.status == 3) {
                        content = "认证成功"
                    } else if (d.status == 4) {
                        content = "认证失败"
                    }

                    return content;
                }
            },
            {
                field: 'sex', title: '性别', width: 100, templet: function (d) {
                    var content;
                    if (d.sex == 0) {
                        content = "保密"
                    } else if (d.sex == 1) {
                        content = "男"
                    } else {
                        content = "女"
                    }

                    return content;
                }
            },
            {field: 'mobile', title: '手机号', width: 150, sort: true, totalRow: true},
            {
                field: 'lock', title: '操作', width: 370, templet: function (d) {
                    var a = '<button class="layui-btn layui-btn-sm edit" lay-event="look">查看</button>', b;
                    if (d.status == 2) {

                        b = '<button class="layui-btn layui-btn-sm" lay-event="verify" >确认通过</button>';
                    } else {
                        b = '<button class="layui-btn layui-btn-sm layui-btn-disabled" disabled >确认通过</button>';
                    }

                    return a + b;
                }, unresize: true, align: 'center'
            }
        ]],
        request:{
            pageName:'page',
            limitName:'pageSize'
        }
        , page: true
        , response: {
            statusCode: 200 //重新规定成功的状态码为 200，table 组件默认为 0
        }
        , parseData: function (res) { //将原始数据解析成 table 组件所规定的数据
            return {
                "code": res.code, //解析接口状态
                "msg": res.msg, //解析提示文本
                "count": res.content.page.totalPage, //解析数据长度
                "data": res.content.data //解析数据列表
            };
        }
    });

    /**
     * 加载页面
     */
    $(function () {
        reloadTable(tableObj);
    });

    $("#search").click(function () {
        reloadTable(tableObj);
    });

    $(".reset").click(function () {

        $("input[name='name']").val("");
        $("input[type='text']").val("");
    });

    table.on('tool(mainList)', function (obj) {
        var layEvent = obj.event,
            data = obj.data;

        if (layEvent === 'edit') { //编辑
            addNews(data);
        } else if (layEvent === 'del') { //删除
            layer.confirm('确定删除此文章？', {icon: 3, title: '提示信息'}, function (index) {
                // $.get("删除文章接口",{
                //     newsId : data.newsId  //将需要删除的newsId作为参数传入
                // },function(data){
                tableIns.reload();
                layer.close(index);
                // })
            });
        } else if (layEvent === 'look') { //预览
            layer.alert("此功能需要前台展示，实际开发中传入对应的必要参数进行文章内容页面访问")
        }
    });

    table.on('tool(mainList)', function (obj) { //注：tool是工具条事件名，mainList是table原始容器的属性 lay-filter="对应的值"
        layer.alert(22233);
        var data = obj.data; //获得当前行数据
        var layEvent = obj.event; //获得 lay-event 对应的值
        var title, template, url, tip;
        if (layEvent === 'verify') {
            tip = '确认通过？';
            url = '/v1/admin/api/doctorPass';
            confirm(tip, url, data.id);
        }
        if (layEvent === 'refuse') {
            var title = '拒绝退回';
            var template = 'refuse';
            url = '/yly/wxDoctorInfo/refuse';
            var btn = ['确认', '取消'];
            show2(title, template, url, data, btn);
        }
    });

    /**
     *
     * @param tip
     * @param url
     * @param id
     */
    function confirm(tip, url, id) {
        showConfirm(tip, function () {
            if (!$(".layui-layer-btn0").hasClass("layui-btn-disabled")) {
                $(".layui-layer-btn0").addClass("layui-btn-disabled");
                layer.close(index);
                layer.msg('处理中...', {shade: [0.8, '#393D49'], time: 60 * 60 * 1000});
                $.ajax({
                    type: "PUT",
                    url: url,
                    headers: {token: token},
                    data: {"doctorId": id},
                    success: function (result) {
                        if (result.code == 200) {
                            layer.msg("操作成功");
                            reloadTable(tableObj);
                        } else {
                            layer.msg(result.msg);
                            reloadTable(tableObj);
                        }
                    },
                    error: function () {
                        layer.msg("操作异常");
                    }
                })
            }
        }, 0);
    }
})