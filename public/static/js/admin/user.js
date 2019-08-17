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
        title: '医生数据',
        cols: [[
            {type: 'checkbox'},
             {type: 'numbers', title: '序号', width: 50},
            {field: 'userName', title: '账号', width: 120, edit: 'text'},
            {field: 'userNickname', title: '昵称', width: 150, edit: 'text'},
            {field: 'mobile', title: '手机号', width: 150, sort: true, totalRow: true},
            {
                field: 'lock', title: '操作', width: 230, templet: function (d) {
                    var a;
                    if( d.isSystem == 1 ){
                        a='<button class="layui-btn layui-btn-sm layui-btn-disabled" lay-event="edit" disabled>修改</button>' + '<button class="layui-btn layui-btn-sm layui-btn-disabled" lay-event="settingRoles" disabled>设置角色</button>';
                    }else {
                        a='<button class="layui-btn layui-btn-warm layui-btn-sm" lay-event="edit">修改</button>' + '<button class="layui-btn layui-btn-warm layui-btn-sm" lay-event="settingRoles">设置角色</button>';
                    }

                    return a;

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


    table.on('tool(mainList)', function (obj) { //注：tool是工具条事件名，mainList是table原始容器的属性 lay-filter="对应的值"
        layer.alert(22233);
        var data = obj.data; //获得当前行数据
        var layEvent = obj.event; //获得 lay-event 对应的值
        var title, template, url, tip;

        //修改
        if (layEvent === 'edit') {
            showDialog({
                title: '修改'
                , template: 'edit'
                , saveUrl: '/sys/user/save'
                , tableObj: tableObj
                , width: 500
                , height: 600
                , htmlData: data
            })
        }

        // 设置角色
        if (layEvent === 'settingRoles') {
            showDialog({
                title: '设置角色'
                , template: 'settingroles'
                , saveUrl: '/sys/user/setuserrole'
                , tableObj: tableObj
                , width: 400
                , height: 500
                , htmlData: data
            })
        }
    });

    // 添加
    $("#user_add").click(function () {
        showDialog({
            title: '添加'
            , template: '/admin/user/add.html'
            , saveUrl: '/v1/admin/api/user'
            , tableObj: tableObj
            , width: 500
            , height: 600
        })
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
});