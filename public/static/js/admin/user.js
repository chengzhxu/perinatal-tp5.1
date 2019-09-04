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
        url: '/v1/admin/api/user/list',
        headers: {token: localStorage.getItem("token")},
        toolbar: true,
        title: '员工数据',
        cols: [[
            {type: 'numbers', title: '序号', width: 80},
            {field: 'userName', title: '账号', width: 120, sort: true, align: 'center'},
            {field: 'userNickname', title: '昵称', width: 150, sort: true, align: 'center'},
            {field: 'mobile', title: '手机号', width: 150, sort: true, align: 'center'},
            {field: 'hospitalName', title: '医院名称', width: 250, sort: true, align: 'center'},
            {field: 'roleName', title: '角色', width: 150, sort: true, align: 'center'},
            {
                field: 'userState', title: '状态', width: 100, sort: true, totalRow: true, templet: function (d) {
                    if (d.userState == 0) {

                        return "禁用";
                    } else if (d.userState == 1) {

                        return "启用";
                    } else {

                        return "锁定";
                    }
                }
            },
            {
                field: 'lock', title: '操作', width: 230, templet: function (d) {
                    var a;
                    if (d.isSystem == 1) {
                        a = '<button class="layui-btn layui-btn-sm layui-btn-disabled" lay-event="edit" disabled>修改</button>' + '<button class="layui-btn layui-btn-sm layui-btn-disabled" lay-event="settingRoles" disabled>设置角色</button>';
                    } else {
                        a = '<button class="layui-btn layui-btn-warm layui-btn-sm" lay-event="edit">修改</button>' + '<button class="layui-btn layui-btn-warm layui-btn-sm" lay-event="settingRoles">设置角色</button>';
                    }

                    return a;

                }, unresize: true, align: 'center'
            }
        ]],
        request: {
            pageName: 'page',
            limitName: 'pageSize'
        }
        , page: true
        , limits: [10, 20, 30]
        , limit: 10 //每页默认显示的数量
        , response: {
            statusCode: 200 //重新规定成功的状态码为 200，table 组件默认为 0
        }
        , parseData: function (res) { //将原始数据解析成 table 组件所规定的数据
            return {
                "code": res.code, //解析接口状态
                "msg": res.msg, //解析提示文本
                "count": res.content.page.total, //解析数据长度
                "data": res.content.data //解析数据列表
            };
        },
        done: function (res, curr, count) {
            $(".layui-table th").css("font-weight", "bold");// 设定表格标题字体加粗
            $(".layui-table th").css('background-color', '#BCBCBC');//设定表格标题背景色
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


    table.on('tool(mainList)', function (obj) { //注：tool是工具条事件名，mainList是table原始容器的属性 lay-filter="对应的值"
        var data = obj.data; //获得当前行数据
        var layEvent = obj.event; //获得 lay-event 对应的值
        var title, template, url, tip;

        //修改
        if (layEvent === 'edit') {
            var edittemplate = '/admin/user/edit';

            edit(
                "修改",
                edittemplate, "/v1/admin/api/user", data, ['确认', '取消'], tableObj, 400, 400)
        }


        // 设置角色
        if (layEvent === 'settingRoles') {
            showDialogByGet({
                title: '设置角色'
                , template: '/admin/user/setUserRole'
                , tableObj: tableObj
                , width: 400
                , height: 500
                , htmlData: data,
                yes: function (index, layero, layerInstance) {
                    var datas = $("#add_form").parseForm();
                    console.log(datas)
                    $.ajax({
                        type: "POST",
                        method: 'POST',
                        headers: {token: localStorage.getItem("token")},
                        url: '/v1/admin/api/user/role',
                        data: JSON.stringify(datas),
                        contentType: 'application/json',
                        dataType: "json",
                        success: function (result) {
                            if (result.code == 200) {
                                layer.msg(result.msg);
                                layerInstance.closeAll()
                                reloadTable(tableObj);
                            } else {
                                layer.msg(result.msg);
                            }
                        },
                        error: function (data) {

                            layer.msg(data.responseJSON.msg);
                        }
                    })
                }
            })
        }
    });

    /**
     *   添加用户信息
     */
    $("#user_add").click(function () {

        add('添加账号', '/admin/user/add', '/v1/admin/api/user', '', ['确认', '取消'], tableObj, 500, 600);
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
                    error: function (data) {

                        layer.msg(data.responseJSON.msg);
                    }
                })
            }
        }, 0);
    };

    /**
     *
     * @param title : 标题
     * @param template : 模板内容
     * @param url : 请求地址
     * @param data : 数据
     * @param btn : 按钮
     * @param tableObj : 表格
     * @param width : 宽度
     * @param height : 高度
     */
    function add(title, template, url, data, btn, tableObj, width, height) {
        showDialogByGet({
            title: title,
            template: template,
            tableObj: tableObj,
            yes: function (index, layero, layerInstance) {
                var datas = $(".fsh-pop").parseForm();
                // 删除元素
                delete datas.name;
                console.log(datas)
                $.ajax({
                    type: "POST",
                    method: 'post',
                    headers: {token: localStorage.getItem("token")},
                    url: url,
                    data: JSON.stringify(datas),
                    contentType: 'application/json',
                    dataType: "json",
                    success: function (result) {
                        if (result.code == 200) {
                            layer.msg(result.msg);
                            layerInstance.closeAll()
                            reloadTable(tableObj);
                        } else {
                            layer.msg(result.msg);
                        }
                    },
                    error: function (data) {

                        layer.msg(data.responseJSON.msg);
                    }
                })
            },
            width: width,
            height: height,
            htmlData: data
        })
    }

    function edit(title, template, url, data, btn, tableObj, width, height) {
        showDialogByGet({
            title: title,
            template: template,
            tableObj: tableObj,
            yes: function (index, layero, layerInstance) {
                var datas = $(".fsh-pop-edit").parseForm();
                console.log(datas);
                $.ajax({
                    type: "PUT",
                    method: 'PUT',
                    headers: {token: localStorage.getItem("token")},
                    url: url,
                    data: JSON.stringify(datas),
                    contentType: 'application/json',
                    dataType: "json",
                    success: function (result) {
                        if (result.code == 200) {
                            layer.msg(result.msg);
                            layerInstance.closeAll()
                            reloadTable(tableObj);
                        } else {

                            layer.msg(result.msg);
                        }
                    },
                    error: function (data) {

                        layer.msg(data.responseJSON.msg);
                    }
                })
            },
            width: width,
            height: height,
            htmlData: data
        })
    }
});

