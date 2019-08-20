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
                    {type: 'checkbox'},
                    {type: 'numbers', title: '序号', width: 50},
                    {field: 'userName', title: '账号', width: 120, edit: 'text'},
                    {field: 'userNickname', title: '昵称', width: 150, edit: 'text'},
                    {field: 'mobile', title: '手机号', width: 150, sort: true, totalRow: true},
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

                            c = '<button class="layui-btn layui-btn-danger layui-btn-sm" lay-event="deleteUser">删除</button>';

                            return a + c;

                        }, unresize: true, align: 'center'
                    }
        ]],
        request: {
            pageName: 'page',
            limitName: 'pageSize'
        }
        , page: true
        , limits: [5, 10, 15]
        , limit: 5 //每页默认显示的数量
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

    $("#query").click(function () {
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
            var edittemplate = '/admin/user/edit?userName=' + data.userName + "&mobile=" + data.mobile + "&userState=" + data.userState + "&id=" + data.id;

            edit(
                "修改",
                edittemplate, "/v1/admin/api/user", '', ['确认', '取消'], tableObj, 400, 500)
        }

        // 设置角色
        if (layEvent === 'settingRoles') {
            showDialog({
                title: '设置角色'
                , template: 'admin/user/edit'
                , saveUrl: '/sys/user/setuserrole'
                , tableObj: tableObj
                , width: 400
                , height: 500
                , htmlData: data
            })
        }

        //删除
        if (layEvent === 'deleteUser') {
            tip = '确认删除此账号信息么？';
            url = '/v1/admin/api/user/' + data.id;
            confirmDelete(tip, url);
        }
    });

    // 添加用户信息
    $("#user_add").click(function () {

        add('添加账号', '/admin/user/add', '/v1/admin/api/user', '', ['确认', '取消'], tableObj, 500, 600);
    });

    function add(title, template, url, data, btn, tableObj, width, height) {
        showDialogByGet({
            title: title,
            template: template,
            tableObj: tableObj,
            yes: function (index, layero, layerInstance) {
                var datas = $(".fsh-pop").parseForm();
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
                            layer.msg(data.msg);
                            layerInstance.closeAll()
                            reloadTable(tableObj);
                        } else {
                            layer.msg(result.msg);
                        }
                    },
                    error: function (data) {
                        layer.msg(data.msg);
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
                // console.log(datas);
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
                            layer.msg(data.msg);
                            layerInstance.closeAll()
                            reloadTable(tableObj);
                        } else {
                            layer.msg(result.msg);
                        }
                    },
                    error: function (data) {
                        layer.msg(data.msg);
                    }
                })
            },
            width: width,
            height: height,
            htmlData: data
        })
    }
});

