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
        url: '/v1/admin/api/getDataShow',
        headers: {token: localStorage.getItem("token")},
        toolbar: true,
        title: '数据报表',
        cols: [[
            {type: 'numbers', title: '序号', width: 80, sort: true, fixed: 'left'},
            {field: 'province', title: '省份', width: 80, sort: true, align:'center'},
            {field: 'hospitalName', title: '医院名称', width: 240, sort: true, align:'center'},
            {field: 'hospitalType', title: '医院类型', width: 120, sort: true, align:'center'},
            {field: 'outpatientName', title: '科室', width: 150, sort: true, align:'center'},
            {field: 'verifyDoctorNum', title: '认证医生数', width: 110, sort: true, align:'center'},
            {field: 'regConsumerNum', title: '注册患者数', width: 150, sort: true, align:'center'},
            {field: 'regConsumerNumPoor', title: '昨日新增注册患者数', width: 180, sort: true, align:'center'},
            {field: 'firstVerifyTime', title: '医生首次认证时间', width: 200, sort: true, align:'center'},
            {field: 'visitNum', title: '预约随访总数', width: 150, sort: true, align:'center'},
            {field: 'pushReportNum', title: '推送报告总数', width: 150, sort: true, align:'center'},
            {field: 'useWeightReportNum', title: '孕妇体重记录人数', width: 150, sort: true, align:'center'},
            {field: 'useBiochemicalNum', title: '孕妇生化指标人数', width: 150, sort: true, align:'center'}

        ]],
        request: {
            pageName: 'page',
            limitName: 'pageSize'
        }
        , page: true
        , limits: [10, 20, 30]
        , limit: 15 //每页默认显示的数量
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

    $("#reset").click(function () {
        $('input[name="hospitalName"]').val('');
        $('input[name="province"]').val('');
    });
});

