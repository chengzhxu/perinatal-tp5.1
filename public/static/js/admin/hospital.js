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
        url: '/v1/admin/api/hospital/list',
        headers: {token: localStorage.getItem("token")},
        toolbar: true,
        title: '医院数据',
        cols: [[
            {type: 'numbers', title: '序号', width: 80, sort: true, fixed: 'left',},
            {field: 'name', title: '医院名称', width: 200, sort: true, edit: 'text'},
            {field: 'province', title: '省份', width: 150, sort: true, edit: 'text'},
            {field: 'city', title: '城市', width: 150, sort: true},
            {field: 'area', title: '区域', width: 150, sort: true},
            {field: 'supHospitalId', title: '上级医院id', width: 150, sort: true },
            {field: 'qrcodeDoctorUrl', title: '邀请医生二维码', width: 150, sort: true},
            {field: 'qrcodeConsumerUrl', title: '邀请妈妈二维码', width: 150, sort: true}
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

    $("#search").click(function () {
        reloadTable(tableObj);
    });

    $(".reset").click(function () {

        $("input[name='name']").val("");
        $("input[type='text']").val("");
    });
});

