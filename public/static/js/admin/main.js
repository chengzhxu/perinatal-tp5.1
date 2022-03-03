console.log(111)
layui.use(['form', 'layer', 'laydate', 'table', 'laytpl', 'jquery'], function () {
    var form = layui.form,
        layer = parent.layer === undefined ? layui.layer : top.layer,
        $ = layui.jquery,
        table = layui.table;

    var laydate = layui.laydate;

    laydate.render({
        elem: '#recordDate'
        , type: 'date'
        , range: true
        , format: 'yyyy-MM-dd'
        , value: localDate() + ' - ' + localDate()
    });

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
            {field: 'hospitalId', title: '医院ID', width: 80, sort: true, align:'center'},
            {field: 'recordDate', title: '日期', width: 105, sort: true, align:'center'},
            {field: 'province', title: '省份', width: 80, sort: true, align:'center'},
            {field: 'hospitalName', title: '医院名称', width: 240, sort: true, align:'center'},
            {field: 'hospitalType', title: '医院类型', width: 120, sort: true, align:'center'},
            {field: 'outpatientName', title: '科室', width: 150, sort: true, align:'center'},
            {field: 'verifyDoctorNum', title: '认证医生数', width: 110, sort: true, align:'center'},
            {field: 'regConsumerNum', title: '注册患者数', width: 150, sort: true, align:'center'},
            {field: 'increaseConsumerNum', title: '昨日新增注册患者数', width: 180, sort: true, align:'center'},
            {field: 'firstVerifyTime', title: '医生首次认证时间', width: 200, sort: true, align:'center'},
            {field: 'increaseVisitNum', title: '昨日预约随访人数', width: 150, sort: true, align:'center'},
            {field: 'visitNum', title: '预约随访总数', width: 150, sort: true, align:'center'},
            {field: 'increaseReportNum', title: '昨日生成报告份数', width: 150, sort: true, align:'center'},
            {field: 'reportTotal', title: '生成报告总份数', width: 150, sort: true, align:'center'},
            {field: 'ffqNumProgestation', title: '孕前FFQ报告生成总份数', width: 150, sort: true, align:'center'},
            {field: 'interventionNumProgestation', title: '孕前高危筛查报告生成总份数', width: 150, sort: true, align:'center'},
            {field: 'ffqNumPregnant', title: '孕期FFQ报告生成总份数', width: 150, sort: true, align:'center'},
            {field: 'interventionNumPregnant', title: '孕期GDM报告生成总份数', width: 150, sort: true, align:'center'},
            {field: 'accurateNum', title: '孕期24小时膳食报告生成总份数', width: 150, sort: true, align:'center'},
            {field: 'riskNum', title: '孕期高危筛查报告生成总份数', width: 150, sort: true, align:'center'},
            {field: 'weightNum', title: '孕期体重增长干预报告生成总份数', width: 150, sort: true, align:'center'}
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
        setTimeout(function () {
            reloadTable(tableObj);
        }, 100);
    });

    $("#query").click(function () {
        reloadTable(tableObj);
    });

    $("#reset").click(function () {
        $('input[name="hospitalName"]').val('');
        $('input[name="province"]').val('');
        $('input[name="outpatientName"]').val('');
        $('input[name="recordDate"]').val(localDate() + ' - ' + localDate());
    });

    $("#export").click(function () {
        var recordDate = $('input[name="recordDate"]').val();
        var province = $('input[name="province"]').val();
        var hospitalName = $('input[name="hospitalName"]').val();
        var select = document.getElementById("hospitalType");
        var hospitalType = select.options[select.selectedIndex].value;
        var outpatientName = $('input[name="outpatientName"]').val();
        $.ajax({
            type: "GET",
            method: 'get',
            headers: {token: localStorage.getItem("token")},
            url: '/v1/admin/api/dataShow/export?recordDate=' + recordDate + '&province=' + province + '&hospitalName=' + hospitalName + '&hospitalType=' + hospitalType + '&outpatientName=' + outpatientName,
            data: '',
            success: function (result) {
                if (result.code == 200) {
                    window.location.href = result.content.exportUrl;
                } else {
                    layer.msg(result.msg);
                }
            },
            error: function (data) {

                layer.msg(data.responseJSON.msg);
            }
        })
    });

    function localDate() {
        var nowDate = new Date();
        nowDate.setTime(nowDate.getTime() - 24 * 60 * 60 * 1000);
        var year = nowDate.getFullYear();
        var month = nowDate.getMonth() + 1 < 10 ? "0" + (nowDate.getMonth() + 1)
            : nowDate.getMonth() + 1;
        var day = nowDate.getDate() < 10 ? "0" + nowDate.getDate() : nowDate
            .getDate();

        return year + "-" + month + "-" + day;
    }
});

