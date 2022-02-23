layui.use(['form', 'layer', 'laydate', 'table', 'laytpl', 'jquery'], function () {
    var form = layui.form,
        layer = parent.layer === undefined ? layui.layer : top.layer,
        $ = layui.jquery,
        table = layui.table;

    //表单重新渲染
    form.render();

    var userInfo = JSON.parse(localStorage.getItem("userInfo"));
    console.log(userInfo)

    var tableObj = table.render({
        id: 'mainList',
        elem: '#mainList',
        url: '/v1/admin/api/hospital/list',
        headers: {token: localStorage.getItem("token")},
        toolbar: true,
        title: '医院数据',
        cols: [[
            // {type: 'numbers', title: '序号', width: 80, sort: true, fixed: 'left', align: 'center'},
            {field: 'id', title: '医院ID', width: 100, sort: true, align: 'center'},
            {field: 'name', title: '医院名称', width: 200, sort: true, align: 'center'},
            {field: 'province', title: '省份', width: 150, sort: true, align: 'center'},
            {field: 'city', title: '城市', width: 150, sort: true, align: 'center'},
            {field: 'area', title: '区域', width: 150, sort: true, align: 'center'},
            {field: 'subName', title: '上级医院', width: 150, sort: true, align: 'center'},
            {field: 'roleName', title: '角色', width: 150, sort: true, align: 'center'},
            {
                field: 'lock', title: '操作', width: 600, templet: function (data) {
                    var b, c, d, e;
                    b = '<button class="layui-btn layui-btn-warm layui-btn-sm" lay-event="subEdit" >修改</button>';
                    c = '<button class="layui-btn  layui-btn-sm" lay-event="subAdd" >添加</button>';

                    f = '<button class="layui-btn layui-btn-sm" lay-event="selectRole" >选择角色</button>';
                    if (userInfo != null && data.id == userInfo.hospitalId) {

                        d = '<button class="layui-btn  layui-btn-danger layui-btn-sm layui-btn-disabled" lay-event="subDel" >删除</button>';
                    } else {

                        d = '<button class="layui-btn  layui-btn-danger layui-btn-sm" lay-event="subDel" >删除</button>';
                    }

                    e = '<button class="layui-btn layui-btn-sm" lay-event="selectOutpatient" >门诊选择</button>';

                    k = '<button class="layui-btn layui-btn-sm" lay-event="columnAuthorization" >列表授权</button>';

                    /*if (data.isUseCenter === 0) {
                        l = '<button class="layui-btn  layui-btn-danger layui-btn-sm layui-btn-disabled" disabled lay-event="timeLimit" >限时设置</button>';
                        p = '<button class="layui-btn layui-btn-sm" lay-event="startPermission" >启动配置权限</button>';
                    } else {
                        l = '<button class="layui-btn layui-btn-sm" lay-event="timeLimit" >限时设置</button>';
                        p = '<button class="layui-btn layui-btn-sm" lay-event="stopPermission" >关闭配置权限</button>';
                    }*/

                    return c + b + e + f + k + d;
                }, unresize: true, align: 'center'
            },
            {
                field: 'qrcodeDoctorUrl', title: '邀请医生二维码', width: 150, templet: function (d) {

                    return '<button class="layui-btn layui-btn-sm qrcodeDoctorUrl"  lay-event="qrcodeDoctorUrl">邀请医生二维码</button>';
                }
            }
            /*,
            {
                field: 'qrcodeConsumerUrl', title: '邀请妈妈二维码', width: 150, templet: function (d) {

                    return '<button class="layui-btn layui-btn-sm qrcodeConsumerUrl" lay-event="qrcodeConsumerUrl">邀请妈妈二维码</button>';
                }
            }*/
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
    });

    // 监听表格信息
    table.on('tool(mainList)', function (obj) { //注：tool是工具条事件名，mainList是table原始容器的属性 lay-filter="对应的值"
        var data = obj.data; //获得当前行数据
        var layEvent = obj.event; //获得 lay-event 对应的值

        if (layEvent === 'qrcodeDoctorUrl') {
            var obj = {"id": data.id, "type": "2"};
            console.log(obj)
            $.ajax({
                type: "PATCH",
                method: "PATCH",
                headers: {token: localStorage.getItem("token")},
                url: '/v1/admin/api/qrcode',
                dataType: "json",
                contentType: "application/json",
                data: JSON.stringify(obj),
                success: function (result) {
                    if (result.code == 200) {
                        var title = '邀请医生<br/>二维码';
                        var template = '/admin/doctor/qrcode?v=' + result.content.qrCode;
                        var url = '';
                        show(title, template, url, result.content.qrCode);
                    } else {
                        layer.msg(result.msg);
                    }
                },
                error: function (data) {
                    console.log(data)
                    layer.msg("二维码生成错误");
                }
            });
        } else if (layEvent === 'qrcodeConsumerUrl') {
            var obj = {"id": data.id, "type": "3"};
            $.ajax({
                type: "PATCH",
                method: "PATCH",
                headers: {token: localStorage.getItem("token")},
                url: '/v1/admin/api/qrcode',
                dataType: "json",
                contentType: "application/json",
                data: JSON.stringify(obj),
                success: function (result) {
                    if (result.code == 200) {
                        var title = '邀请妈妈<br/>二维码';
                        var template = '/admin/doctor/qrcode?v=' + result.content.qrCode;
                        var url = '';
                        show(title, template, url, result.content.qrCode);
                    } else {
                        layer.msg(result.msg);
                    }
                },
                error: function (data) {
                    console.log(data)
                    layer.msg("二维码生成错误");
                }
            });
        } else if (layEvent === 'subAdd') {
            showDialogByGet({
                title: '添加'
                , template: '/admin/hospital/subAdd'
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
                        type: "POST",
                        method: 'post',
                        headers: {token: localStorage.getItem("token")},
                        url: '/v1/admin/api/hospital',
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
        } else if (layEvent === 'subEdit') {
            showDialogByGet({
                title: '添加'
                , template: '/admin/hospital/edit'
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
                        url: '/v1/admin/api/hospital',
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
        } else if (layEvent === 'subDel') {
            showConfirm('确认删除么？', function (index) {
                $.ajax({
                    type: "DELETE",
                    headers: {token: localStorage.getItem("token")},
                    url: '/v1/admin/api/hospital/' + data.id,
                    success: function (result) {
                        if (result.code == 200) {
                            layer.msg("操作成功");
                            layer.close(index);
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
        } else if (layEvent === 'selectOutpatient') {
            showDialogByGet({
                title: '门诊选择'
                , template: '/admin/hospital/outpatientList'
                , tableObj: tableObj
                , width: 800
                , height: 600
                , htmlData: data,
                btn:['取消'],
                yes: function (index, layero, layerInstance) {
                    layerInstance.closeAll();
                    // var outpatientIds = "";
                    // var checkStatus = table.checkStatus('outpatientList')
                    //     ,
                    //     data = checkStatus.data;
                    // console.log(data)
                    // for (var i = 0; i < data.length; i++) {
                    //     outpatientIds += data[i]['id'] + ",";
                    // }
                    // $("#outpatientIds").val(outpatientIds)
                    // console.log(outpatientIds);
                    //
                    // console.log("aaaaa:" + $("#outpatientIds").val())
                    // var outpatientIds = $("input[name='outpatientIds']").val();
                    // data = {
                    //     "outpatientIds": outpatientIds,
                    //     "hospitalId": $("input[name='hospitalId']").val()
                    // };
                    // $.ajax({
                    //     type: "POST",
                    //     method: 'post',
                    //     headers: {token: localStorage.getItem("token")},
                    //     url: '/v1/admin/api/hospital/addOutpatient',
                    //     data: JSON.stringify(data),
                    //     contentType: 'application/json',
                    //     dataType: "json",
                    //     success: function (result) {
                    //         if (result.code == 200) {
                    //             layer.msg(result.msg);
                    //             layerInstance.closeAll()
                    //             reloadTable(tableObj);
                    //         } else {
                    //             layer.msg(result.msg);
                    //         }
                    //     },
                    //     error: function (data) {
                    //
                    //         layer.msg(data.responseJSON.msg);
                    //     }
                    // })
                },
            })
        } else if (layEvent === 'columnAuthorization') {
            showDialogByGet({
                title: '授权'
                , template: '/admin/column/template/authorization'
                , tableObj: tableObj
                , width: 400
                , height: 500
                , htmlData: data,
                yes: function (index, layero, layerInstance) {
                    var datas = $(".fsh-pop").parseForm();
                    console.log(datas);
                    $.ajax({
                        type: "POST",
                        method: 'post',
                        headers: {token: localStorage.getItem("token")},
                        url: '/v1/admin/api/assignHospitalPermissions',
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
        } else if (layEvent === 'selectRole') {
            showDialogByGet({
                title: '设置角色'
                , template: '/admin/hospital/sethospitalrole'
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
                        url: '/v1/admin/api/setHospitalRole',
                        data: JSON.stringify(datas),
                        contentType: 'application/json',
                        dataType: "json",
                        success: function (result) {
                            if (result.code == 200) {
                                layer.msg(result.msg);
                                layerInstance.closeAll();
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
        } else if (layEvent === 'timeLimit') {
            showDialogByGet({
                title: '授权'
                , template: '/admin/hospital/template/center'
                , tableObj: tableObj
                , width: 600
                , height: 500
                , htmlData: data,
                yes: function (index, layero, layerInstance) {
                    var datas = $(".fsh-center").parseForm();
                    datas.hospitalId = data.id;
                    console.log(datas);
                    $.ajax({
                        type: "POST",
                        method: 'post',
                        headers: {token: localStorage.getItem("token")},
                        url: '/v1/admin/api/centerPermissionLimit',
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
        } else if (layEvent === 'startPermission') {
            datas = {"hospitalId": data.id, "type": 1};

            layer.confirm('确认启用配置权限的功能吗？', {
                btn: ['确定','取消'] //按钮
            }, function () {
                if (!$(".layui-layer-btn0").hasClass("layui-btn-disabled")) {
                    $(".layui-layer-btn0").addClass("layui-btn-disabled");
                    layer.close();
                    layer.msg('处理中...', {shade: [0.8, '#393D49'], time: 60 * 60 * 1000});
                    $.ajax({
                        type: "PUT",
                        method: 'put',
                        headers: {token: localStorage.getItem("token")},
                        url: '/v1/admin/api/updatePermission',
                        data: JSON.stringify(datas),
                        contentType: 'application/json',
                        dataType: "json",
                        success: function (result) {
                            if (result.code == 200) {
                                layer.msg(result.msg);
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
                return
            }, function () {

            });
        } else if (layEvent === 'stopPermission') {
            datas = {"hospitalId": data.id, "type": 0};
            layer.confirm('确认关闭配置权限的功能吗？', {
                btn: ['确定','取消'] //按钮
            }, function () {
                if (!$(".layui-layer-btn0").hasClass("layui-btn-disabled")) {
                    $(".layui-layer-btn0").addClass("layui-btn-disabled");
                    layer.close();
                    layer.msg('处理中...', {shade: [0.8, '#393D49'], time: 60 * 60 * 1000});
                    $.ajax({
                        type: "PUT",
                        method: 'put',
                        headers: {token: localStorage.getItem("token")},
                        url: '/v1/admin/api/updatePermission',
                        data: JSON.stringify(datas),
                        contentType: 'application/json',
                        dataType: "json",
                        success: function (result) {
                            if (result.code == 200) {
                                layer.msg(result.msg);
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
                return
            }, function () {

            });
        }
    });

    // 顶部 [添加]和[删除]操作事件
    $("#hospital_add").click(function () {
        var indexL = showDialogByGet({
            title: '添加医院'
            , template: '/admin/hospital/add'
            , width: 500
            , height: 500,
            yes: function (index, layero, layerInstance) {
                var datas = $(".fsh-pop").parseForm();
                $.ajax({
                    type: "POST",
                    url: '/v1/admin/api/hospital',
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

    function show(title, template, url, data) {
        showDialogByGet({
            title: title,
            template: template,
            saveUrl: url,
            btn: null,
            width: 500,
            height: 500,
            htmlData: data
        })
    }
});

