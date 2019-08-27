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
        url: '/v1/admin/api/role/list',
        headers: {token: localStorage.getItem("token")},
        toolbar: true,
        title: '医院数据',
        cols: [[
            {type: 'numbers', title: '序号', width: 80, sort: true, fixed: 'left',},
            {field: 'roleName', title: '角色名称', width: 200, sort: true, align: 'center', edit: 'text'},
            {
                field: 'roleState', title: '角色状态', width: 150, sort: true, align: 'center', edit: 'text', templet: function (d) {
                    if (d.roleState == 0) {

                        return '禁用';
                    } else {

                        return '启用';
                    }
                }
            },
            {field: 'remark', title: '备注', width: 150, sort: true, align:'center', edit: 'text'},
            {field: 'userNickname', title: '创建人', width: 150, sort: true, align: 'center', edit: 'text'},
            {field: 'createTime', title: '创建时间', width: 200, sort: true, edit: 'text'},
            {
                field: 'lock', title: '操作', width: 250, templet: function (d) {
                    return d.roleName == '超级管理员' ?
                        '<button class="layui-btn layui-btn-warm layui-btn-sm layui-btn-disabled" disabled="disabled" lay-event="detail">修改</button>' + '<button class="layui-btn layui-btn-warm layui-btn-sm layui-btn-disabled" disabled="disabled" lay-event="authorization">授权</button>' :
                        '<button class="layui-btn layui-btn-warm layui-btn-sm" lay-event="detail">修改</button>' + '<button class="layui-btn layui-btn-warm layui-btn-sm" lay-event="authorization">授权</button>' + '<button class="layui-btn layui-btn-danger layui-btn-sm" lay-event="delete">删除</button>';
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

    $("#query").click(function () {

        reloadTable(tableObj);
    });

    $(".reset").click(function () {

        $("input[name='name']").val("");
        $("input[type='text']").val("");
    });

    //监听工具条
    table.on('tool(mainList)', function (obj) { //注：tool是工具条事件名，test是table原始容器的属性 lay-filter="对应的值"
        var data = obj.data //获得当前行数据
            , layEvent = obj.event; //获得 lay-event 对应的值

        if (layEvent === 'detail') {
            showDialogByGet({
                  title: '修改'
                , headers: {token: localStorage.getItem("token")}
                , template: '/admin/role/edit'
                , tableObj: tableObj
                , width: 500
                , height: 400
                , htmlData: data
                , yes: function (index, layero, layerInstance) {
                    var datas = $(".fsh-pop").parseForm();
                    console.log(datas);
                    $.ajax({
                        type: "PUT",
                        method: 'PUT',
                        headers: {token: localStorage.getItem("token")},
                        url: '/v1/admin/api/role',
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
        } else if (layEvent === 'authorization') {

            showDialogByGet({
                title: '授权'
                , template: '/admin/role/authorization'
                // , saveUrl: '/v1/admin/api/res/tree'
                , tableObj: tableObj
                , width: 400
                , height: 500
                , htmlData: data,
                yes: function (index, layero, layerInstance) {
                    var datas = $(".fsh-pop").parseForm();
                    console.log(datas)
                    $.ajax({
                        type: "POST",
                        method: 'post',
                        headers: {token: localStorage.getItem("token")},
                        url: '/v1/admin/api/role/authorization',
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
            })
        } else if(layEvent === 'delete') {
            showConfirm('确认删除么？', function () {
                $.ajax({
                    type: "DELETE",
                    headers: {token: localStorage.getItem("token")},
                    url: '/v1/admin/api/role/' + data.roleId,
                    success: function (result) {
                        if (result.code == 200) {
                            layer.msg("操作成功");
                            reloadTable(tableObjLeft);
                        } else {
                            layer.msg(result.msg);
                            reloadTable(tableObjLeft);
                        }
                    },
                    error: function (data) {

                        layer.msg(data.responseJSON.msg);
                    }
                })
            }, 0);
        }
    });

    // 添加角色
    $("#role_add").click(function () {
        showDialogByGet({
            title: '添加'
            , template: '/admin/role/add'
            , method: "get"
            , saveUrl: ''
            , tableObj: tableObj
            , width: 500
            , height: 400
            , yes: function (index, layero, layerInstance) {
                var datas = $(".fsh-pop").parseForm();
                console.log(datas)
                $.ajax({
                    type: "POST",
                    method: 'post',
                    headers: {token: localStorage.getItem("token")},
                    url: '/v1/admin/api/role',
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
        })
    });
});

