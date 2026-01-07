layui.use(['layer', 'table', 'form'], function () {
    var layer = layui.layer;
    var table = layui.table;
    var form = layui.form;
    var $ = layui.jquery;
    var dictId;
    var dictData;
    var tableObjRight;
    var changeObj,type;

    //表单重新渲染
    form.render();

    tableObjLeft = table.render({
        id: 'list_table_left',
        elem: '#list_table_left',
        url: '/v1/admin/api/dict/list',
        headers: {token: localStorage.getItem("token")},
        toolbar: true,
        title: '医生数据',
        cols: [[
            {type: 'numbers', title: "序号", width: 50, event: 'setSign'}
            , {field: 'name', title: '名称', width: 140, align: 'center', event: 'setSign'}
            , {field: 'code', title: '类型', width: 200, align: 'center', event: 'setSign'}
            , {field: 'description', title: '描述', width: 100, align: 'center', event: 'setSign'}
            , {
                field: 'lock', title: '操作', width: 150, templet: function (d) {
                    return '<button class="layui-btn layui-btn-warm layui-btn-sm" lay-event="edit">修改</button>' +
                        '<button class="layui-btn layui-btn-danger layui-btn-sm" lay-event="delete">删除</button>';
                }, unresize: true, align: 'center',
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
            dictId = res.data[0].id;
            dictData = {"dictId": dictId};
            dataRight(dictId, '');
            changeObj = $(".layui-table tr").eq(1);
            type = 0;
            changeObj.css('background-color', '#43BAE9');
        }
    });

    // 检索
    $("#searchleft").click(function () {

        reloadTable(tableObjLeft);
    });

    $("#searchright").click(function () {

        dataRight(dictId, $("#itemKey").val());
         // reloadTable(tableObjRight, $("#list_form_one").val());
    });

    //监听工具条
    table.on('tool(list_table_left)', function (obj) { //注：tool是工具条事件名，test是table原始容器的属性 lay-filter="对应的值"
        var data = obj.data //获得当前行数据
            , layEvent = obj.event; //获得 lay-event 对应的值
        //修改
        if (layEvent === 'edit') {
            var indexL = showDialogByGet({
                title: '修改'
                , template: '/admin/dict/edit'
                , width: 500
                , height: 500
                , htmlData: data,
                yes: function (index, layero) {
                    if ($("input[name=name]").val() == null || $("input[name=name]").val() == '') {
                        return layer.msg("请填写名称");
                    }
                    var datas = $(".myForm").parseForm();
                    $.ajax({
                        type: "PUT",
                        url: '/v1/admin/api/dict',
                        headers: {token: localStorage.getItem("token")},
                        contentType: 'application/json',
                        dataType: "json",
                        data: JSON.stringify(datas),
                        success: function (result) {
                            if (result.code == 200) {
                                layer.msg("操作成功");
                                layer.close(indexL);
                                reloadTable(tableObjLeft);
                            } else {
                                layer.msg(result.msg);
                            }
                        },
                        error: function () {
                            layer.msg("操作异常");
                        }
                    })
                }
            })
        }

        if (layEvent === 'delete') {
            // var data = {"id": data.id, "code": data.code};
            showConfirm('确认删除么？', function () {
                $.ajax({
                    type: "DELETE",
                    headers: {token: localStorage.getItem("token")},
                    url: '/v1/admin/api/dict/' + data.id,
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


        if (layEvent === 'setSign') {
            dictId = data.id;
            dictData = {"dictId": dictId};
            dataRight(dictId);

            if (type == 0) {
                changeObj.css('background-color', '#FFF');
                type = 1;
            } else {
                changeObj.tr.css('background-color', '#FFF');
            }
            changeObj = obj;
            obj.tr.css('background-color', '#43BAE9');
        }
    });

    table.on('tool(list_table_right)', function (obj) { //注：tool是工具条事件名，test是table原始容器的属性 lay-filter="对应的值"
        var data = obj.data //获得当前行数据
            , layEvent = obj.event; //获得 lay-event 对应的值
        if (layEvent === 'item-edit') {
            var indexR = showDialogByGet({
                title: '修改'
                , template: '/admin/dictItem/edit'
                , width: 800
                , height: 500
                , htmlData: data,
                yes: function (index, layero) {
                    if ($("input[name=itemKey]").val() == null || $("input[name=itemKey]").val() == '') {
                        return layer.msg("请填写标签");
                    }
                    if ($("input[name=itemValue]").val() == null || $("input[name=itemValue]").val() == '') {
                        return layer.msg("请填写键值");
                    }
                    if ($("input[name=sort]").val() == null || $("input[name=sort]").val() == '') {
                        return layer.msg("请填写排序");
                    }

                    var datas = $(".myForm").parseForm();
                    $.ajax({
                        type: "PUT",
                        url: '/v1/admin/api/dict/item',
                        headers: {token: localStorage.getItem("token")},
                        contentType: 'application/json',
                        dataType: "json",
                        data: JSON.stringify(datas),
                        success: function (result) {
                            if (result.code == 200) {
                                layer.msg("操作成功");
                                layer.close(indexR);
                                dataRight(dictId, '');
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
        ;

        if (layEvent === 'item-delete') {
            var data = {"id": data.id, "code": data.code};
            showConfirm('确认删除么？', function () {
                $.ajax({
                    type: "DELETE",
                    headers: {token: localStorage.getItem("token")},
                    url: '/v1/admin/api/dict/item/' + data.id ,
                    success: function (result) {
                        if (result.code == 200) {
                            layer.msg("操作成功");
                            dataRight(dictId, '');
                        } else {
                            layer.msg(result.msg);
                            dataRight(dictId, '');
                        }
                    },
                    error: function (data) {
                        layer.msg(data.responseJSON.msg);
                    }
                })
            }, 0);
        }
    });
    // 顶部 [添加]和[删除]操作事件
    $("#dict_new_add").click(function () {
        var indexL = showDialogByGet({
            title: '添加数据字典'
            , template: '/admin/dict/add'
            , width: 500
            , height: 500,
            yes: function (index, layero) {
                //校验
                if ($("input[name=name]").val() == null || $("input[name=name]").val() == '') {
                    return layer.msg("请填写名称");
                }
                    // if ($("input[name=code]").val() == null || $("input[name=code]").val() == '') {
                //                     //     return layer.msg("请填写类型");
                //                     // }
                var datas = $(".myForm").parseForm();
                $.ajax({
                    type: "POST",
                    url: '/v1/admin/api/dict',
                    headers: {token: localStorage.getItem("token")},
                    contentType: 'application/json',
                    dataType: "json",
                    data: JSON.stringify(datas),
                    success: function (result) {
                        if (result.code == 200) {
                            layer.msg("操作成功");
                            layer.close(indexL);
                            reloadTable(tableObjLeft);
                        } else {
                            layer.msg(result.msg);
                        }
                    },
                    error: function (data) {

                        layer.msg(data.responseJSON.msg);
                    }
                });
            }
        });
    });

    $("#dict_item_add").click(function () {
        var indexR = showDialogByGet({
            title: '添加键值'
            , template: '/admin/dictItem/add'
            , width: 800
            , height: 500
            , htmlData: dictData,
            yes: function (index, layero) {
                if ($("input[name=itemKey]").val() == null || $("input[name=itemKey]").val() == '') {
                    return layer.msg("请填写标签");
                }
                if ($("input[name=itemValue]").val() == null || $("input[name=itemValue]").val() == '') {
                    return layer.msg("请填写键值");
                }
                if ($("input[name=sort]").val() == null || $("input[name=sort]").val() == '') {
                    return layer.msg("请填写排序");
                }
                var datas = $(".myForm").parseForm();
                $.ajax({
                    type: "POST",
                    url: '/v1/admin/api/dict/item',
                    headers: {token: localStorage.getItem("token")},
                    contentType: 'application/json',
                    dataType: "json",
                    data: JSON.stringify(datas),
                    success: function (result) {
                        if (result.code == 200) {
                            layer.msg("操作成功");
                            layer.close(indexR);
                            dataRight(dictId, '');
                        } else {
                            layer.msg(result.msg);
                        }
                    },
                    error: function (data) {

                        layer.msg(data.responseJSON.msg);
                    }
                })
            }
        });
    });


    function dataRight(dictId, itemKey) {
        tableObjRight = table.render({
            id: 'list_table_right',
            elem: '#list_table_right'
            , url: '/v1/admin/api/dict/item/list'
            ,headers: {token: localStorage.getItem("token")}
            ,where:{'dictId':dictId,"code":itemKey}
            ,toolbar: true
            ,title: '医生数据'
            ,cols: [[
                  {type: 'numbers', title: "序号", width: 50}
                , {field: 'itemKey', title: '标签', width: 140, align: 'center'}
                , {field: 'itemValue', title: '键值', width: 200, align: 'center'}
                , {field: 'sort', title: '排序', width: 70, align: 'center'}
                , {
                    field: 'lock', title: '操作', width: 150, templet: function (d) {
                        return '<button class="layui-btn layui-btn-warm layui-btn-sm" lay-event="item-edit">修改</button>' +
                            '<button class="layui-btn layui-btn-danger layui-btn-sm" lay-event="item-delete">删除</button>';
                    }, unresize: true, align: 'center',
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
    }
});