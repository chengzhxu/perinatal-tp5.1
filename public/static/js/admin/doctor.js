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
            {type: 'numbers', title: '序号', width: 50},
            {field: 'name', title: '姓名', width: 120},
            {field: 'department', title: '部门', width: 150},
            {field: 'hospitalName', title: '医院名称', width: 150, sort: true},
            {field: 'positional', title: '职称', width: 150, sort: true},
            {field: 'subscribeTime', title: '关注时间', width: 150, sort: true},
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
                    if (d.sex == 1) {
                        content = "男"
                    } else if (d.sex == 2) {
                        content = "女"
                    } else {
                        content = "保密"
                    }

                    return content;
                }
            },
            {field: 'mobile', title: '手机号', width: 150, sort: true},
            {
                field: 'lock', title: '操作', width: 470, templet: function (d) {
                    var b, c, e, p;
                    if (d.status == 2) {

                        b = '<button class="layui-btn layui-btn-sm" lay-event="verify" >确认通过</button>';
                        c = '<button class="layui-btn layui-btn-sm" lay-event="refuse" >确认拒绝</button>';
                    } else {
                        b = '<button class="layui-btn layui-btn-sm layui-btn-disabled" disabled >确认通过</button>';
                        c = '<button class="layui-btn layui-btn-sm layui-btn-disabled" disabled >确认拒绝</button>';
                    }

                    if(d.status == 3) {

                         e ='<button class="layui-btn layui-btn-sm confirm" lay-event="cusQrcode" >邀请妈妈二维码</button>';
                    } else {
                         e = '<button class="layui-btn layui-btn-sm layui-btn-disabled" disabled >邀请妈妈二维码</button>';
                    }

                    p = '<button class="layui-btn layui-btn-sm confirm" lay-event="resetPassword" >重置密码</button>';
                    return  b + c + e + p;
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


    $("#search").click(function () {
        reloadTable(tableObj);
    });

    $(".reset").click(function () {

        $("input[name='name']").val("");
        $("input[type='text']").val("");
    });

    // 监听表格信息
    table.on('tool(mainList)', function (obj) { //注：tool是工具条事件名，mainList是table原始容器的属性 lay-filter="对应的值"
        var data = obj.data; //获得当前行数据
        var layEvent = obj.event; //获得 lay-event 对应的值
        var title, template, url, tip;
        if (layEvent === 'verify') {
            tip = '确认通过？';
            url = '/v1/admin/api/doctor/pass';
            confirm_doctor(tip, url, data.id);
        }
        if (layEvent === 'refuse') {
            var title = '拒绝';
            var template = '/admin/doctor/refuse';
            url = '/v1/admin/api/doctor/refused';
            var btn = ['确认', '取消'];
            doctor_edit(title, template, url, data, btn);
        }

        if (layEvent === 'cusQrcode') {
            var obj = {"id":data.id,"type":"1"};
            $.ajax({
                type: "PATCH",
                method:"PATCH",
                headers: {token: localStorage.getItem("token")},
                url: '/v1/admin/api/qrcode',
                dataType:"json",
                contentType: "application/json",
                data: JSON.stringify(obj),
                success: function (result) {
                    if (result.code == 200) {
                        var title='邀请妈妈<br/>二维码';
                        var template='/admin/doctor/qrcode?v='+  result.content.qrCode;
                        var url='';
                        show(title,template,url,result.content.qrCode);
                    }else {
                        layer.msg(result.msg);
                    }
                },
                error: function (data) {
                    console.log(data)
                    layer.msg("二维码生成错误");
                }
            });
        }

        // 重置密码
        if (layEvent === 'resetPassword') {
            tip = '确认重置密码为：123456？';
            url = '/v1/admin/api/doctor/reset';
            confirm_doctor(tip, url, data.id);
        }
    });

    /**
     *
     * @param tip
     * @param url
     * @param id
     */
    function confirm_doctor(tip, url, id) {

        layer.confirm(tip, {
            btn: ['确定','取消'] //按钮
        }, function () {
            if (!$(".layui-layer-btn0").hasClass("layui-btn-disabled")) {
                $(".layui-layer-btn0").addClass("layui-btn-disabled");
                layer.close();
                layer.msg('处理中...', {shade: [0.8, '#393D49'], time: 60 * 60 * 1000});
                $.ajax({
                    type: "PUT",
                    url: url,
                    headers: {token: localStorage.getItem("token")},
                    data: {"doctorId": id},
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

        // showConfirm2(tip, function () {
        //     if (!$(".layui-layer-btn0").hasClass("layui-btn-disabled")) {
        //         $(".layui-layer-btn0").addClass("layui-btn-disabled");
        //         layer.close();
        //         layer.msg('处理中...', {shade: [0.8, '#393D49'], time: 60 * 60 * 1000});
        //         $.ajax({
        //             type: "PUT",
        //             url: url,
        //             headers: {token: localStorage.getItem("token")},
        //             data: {"doctorId": id},
        //             success: function (result) {
        //                 if (result.code == 200) {
        //                     layer.msg("操作成功");
        //                     layer.close();
        //                     reloadTable(tableObj);
        //                 } else {
        //                     layer.msg(result.msg);
        //                     layer.close();
        //                     reloadTable(tableObj);
        //                 }
        //             },
        //             error: function (data) {
        //
        //                 layer.msg(data.responseJSON.msg)
        //             }
        //         })
        //     }
        //     return
        // })

        // var idex = showConfirm(tip, function (index, layer) {
        //     if (!$(".layui-layer-btn0").hasClass("layui-btn-disabled")) {
        //         $(".layui-layer-btn0").addClass("layui-btn-disabled");
        //         // layer.close(index);
        //         layer.msg('处理中...', {shade: [0.8, '#393D49'], time: 60 * 60 * 1000});
        //         $.ajax({
        //             type: "PUT",
        //             url: url,
        //             headers: {token: localStorage.getItem("token")},
        //             data: {"doctorId": id},
        //             success: function (result) {
        //                 if (result.code == 200) {
        //                     layer.msg("操作成功");
        //                     layer.close(index);
        //                     reloadTable(tableObj);
        //                 } else {
        //                     layer.msg(result.msg);
        //                     layer.close(index);
        //                     reloadTable(tableObj);
        //                 }
        //             },
        //             error: function (data) {
        //
        //                 layer.msg(data.responseJSON.msg)
        //             }
        //         })
        //     }
        // }, 0);
        //
        // layer.close(idex);
    }


    function doctor_edit(title, template, url, data, btn) {
        showDialogByGet({
            title: title,
            template: template,
            tableObj: tableObj,
            yes: function (index, layero, layerInstance) {
                if ($("#reDoc").val() == null || $("#reDoc").val() == '') {

                    return layer.msg("拒绝原因不能为空！");
                }

                $.ajax({
                    type: "POST",
                    headers: {token: localStorage.getItem("token")},
                    method:'put',
                    url: url,
                    data: {"doctorId": data.id, "refusedString": $("#reDoc").val()},
                    success: function (result) {
                        if (result.code == 200) {
                            layer.msg("操作成功");
                            layerInstance.close(index);
                            reloadTable(tableObj);
                        } else {
                            layer.msg(result.msg);
                        }
                    },
                    error: function () {
                        layer.msg("操作异常");
                    }
                })
            },
            width: 500,
            height: 400,
            htmlData: data
        })
    }

    function show(title,template,url,data) {
        showDialogByGet({
            title:title,
            template: template,
            saveUrl: url,
            btn:null,
            width: 500,
            height: 500,
            htmlData:data
        })
    }
})

