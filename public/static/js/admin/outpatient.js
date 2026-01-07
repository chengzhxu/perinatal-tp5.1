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
        url: '/v1/admin/api/outpatient/list',
        headers: {token: localStorage.getItem("token")},
        toolbar: true,
        title: '门诊数据',
        cols: [[
            {type: 'numbers', title: '序号', width: 80, fixed: 'left',},
            {field: 'outpatientName', title: '门诊名称', width: 200, sort: true},
            {
                field: 'outpatientLevel', title: '门诊类别', width: 150, sort: true, templet: function (d) {
                    if (d.outpatientLevel == 1) {

                        return "一般门诊";
                    } else if (d.outpatientLevel == 2) {

                        return "保健门诊";
                    } else if(d.outpatientLevel == 3){

                        return "急诊门诊";
                    }
                }
            },
            {
                field: 'lock', title: '操作', width: 200, templet: function (data) {
                    var b;
                    b = '<button class="layui-btn layui-btn-warm layui-btn-sm" lay-event="subEdit" >修改</button>';
                    d = '<button class="layui-btn  layui-btn-danger layui-btn-sm" lay-event="subDel" >删除</button>';
                    return b + d;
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

        $("#outpatientLevel").find('option[value=""]').prop("selected",true);
    });

    // 监听表格信息
    table.on('tool(mainList)', function (obj) { //注：tool是工具条事件名，mainList是table原始容器的属性 lay-filter="对应的值"
        var data = obj.data; //获得当前行数据
        var layEvent = obj.event; //获得 lay-event 对应的值

        if (layEvent == 'subEdit') {
            console.log(data)
            showDialogByGet({
                title: '修改门诊'
                , template: '/admin/outpatient/edit'
                , method: "get"
                , saveUrl: ''
                , tableObj: tableObj
                , width: 500
                , height: 400
                , htmlData: data
                , yes: function (index, layero, layerInstance) {
                    var datas = $(".fsh-pop").parseForm();
                    delete datas.subHospitalName;
                    console.log(datas)
                    $.ajax({
                        type: "PUT",
                        method: 'PUT',
                        headers: {token: localStorage.getItem("token")},
                        url: '/v1/admin/api/outpatient',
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
        } else if (layEvent = 'subDel') {
            // showConfirm('确认删除么？', function (index) {
            //     $.ajax({
            //         type: "DELETE",
            //         headers: {token: localStorage.getItem("token")},
            //         url: '/v1/admin/api/outpatient/' + data.id,
            //         success: function (result) {
            //             if (result.code == 200) {
            //                 layer.msg("操作成功");
            //                 layer.close(index);
            //                 reloadTable(tableObj);
            //             } else {
            //                 layer.msg(result.msg);
            //                 reloadTable(tableObj);
            //             }
            //         },
            //         error: function (data) {
            //
            //             layer.msg(data.responseJSON.msg);
            //         }
            //     })
            // }, 0);

            layer.confirm('确定删除么？', {
                btn: ['确定','取消'] //按钮
            }, function () {
                if (!$(".layui-layer-btn0").hasClass("layui-btn-disabled")) {
                    $(".layui-layer-btn0").addClass("layui-btn-disabled");
                    layer.close();
                    layer.msg('处理中...', {shade: [0.8, '#393D49'], time: 60 * 60 * 1000});
                    $.ajax({
                        type: "delete",
                        url: '/v1/admin/api/outpatient/' + data.id,
                        headers: {token: localStorage.getItem("token")},
                        success: function (result) {
                            if (result.code == 200) {
                                layer.msg("操作成功");
                                layer.close();
                                reloadTable(tableObj);
                            } else {
                                layer.msg(result.msg);
                                layer.close();
                                reloadTable(tableObj);
                            }
                        },
                        error: function (data) {

                            layer.msg(data.responseJSON.msg)
                        }
                    })
                }
                return
            }, function () {

            });
        }
    });

    // 顶部 [添加]和[删除]操作事件
    $("#outpatient_add").click(function () {
        var indexL = showDialogByGet({
            title: '添加医院'
            , template: '/admin/outpatient/add'
            , width: 500
            , height: 500,
            yes: function (index, layero, layerInstance) {
                var datas = $(".fsh-pop").parseForm();
                $.ajax({
                    type: "POST",
                    url: '/v1/admin/api/outpatientAdd',
                    headers: {token: localStorage.getItem("token")},
                    contentType: 'application/json',
                    dataType: "json",
                    data: JSON.stringify(datas),
                    success: function (result) {
                        if (result.code == 200) {
                            layer.msg("操作成功");
                            layerInstance.closeAll()
                            reloadTable(tableObj);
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
});

