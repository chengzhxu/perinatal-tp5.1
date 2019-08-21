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
            {field: 'roleName', title: '角色名称', width: 200, sort: true, align:'center', edit: 'text'},
            {
                field: 'roleState', title: '角色状态', width: 150, sort: true, align:'center', edit: 'text', templet: function (d) {
                    if (d.roleState == 0) {

                        return '禁用';
                    } else {

                        return '启用';
                    }
                }
            },
            {
                field: 'isSystem', title: '是否系统参数', width: 150, sort: true,align:'center', edit: 'text', templet: function (d) {
                    if (d.isSystem == 0) {

                        return '是';
                    } else {

                        return "是";
                    }
                }
            },
            {field: 'remark', title: '备注', width: 150, sort: true, edit: 'text'},
            {field: 'createUserId', title: '创建人', width: 150, sort: true,align:'center', edit: 'text'},
            {field: 'createTime', title: '创建时间', width: 200, sort: true, edit: 'text'},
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
                "count": res.content.page.totalPage, //解析数据长度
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
});

