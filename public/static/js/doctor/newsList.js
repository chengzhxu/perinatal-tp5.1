layui.use(['form', 'layer', 'laydate', 'table', 'laytpl'], function () {
    var form = layui.form,
    layer = parent.layer === undefined ? layui.layer : top.layer,
    $ = layui.jquery,
    laydate = layui.laydate,
    laytpl = layui.laytpl,
    table = layui.table;

    var tableIns = table.render({
        id: 'list_table',
        elem: '#newsList',
        url: '/v1/admin/api/docinfo',
        headers: {token: token},
        align: "center",
        limit: 15,
        limits: [15, 20, 30, 50],
        cols: [[ //表头
            {type: 'checkbox'},
            {field: 'id', title: 'ID', width: 80},
            {field: 'name', title: '姓名', width: 222, align: 'center'},
            {
                field: 'lock', title: '操作', width: 370, templet: function (d) {
                    var a = '<button class="layui-btn layui-btn-sm edit" lay-event="look">查看</button>';
                    var b = '<button class="layui-btn layui-btn-sm" lay-event="edit" >编辑</button>';
                    var c = '<button class="layui-btn layui-btn-sm" lay-event="close" >人工关闭</button>';
                    if (d.isClose == '1') {
                        c = '<button class="layui-btn layui-btn-sm layui-btn-disabled" disabled="disabled" >人工关闭</button>';
                    }

                    return a + b + c;
                }, unresize: true, align: 'center'
            }
        ]],
        parseData: function (res) { //res 即为原始返回的数据
            console.log(res.content.data)
            return {
                "code": res.code, //解析接口状态
                "msg": res.msg, //解析提示文本
                "count": res.content.page.total, //解析数据长度
                "data": res.content.data //解析数据列表
            }
        },
        done: function (res, curr, count) {
            $(".layui-table th").css("font-weight", "bold");// 设定表格标题字体加粗
            $(".layui-table th").css('background-color', '#BCBCBC');//设定表格标题背景色

        }
    });

    // //新闻列表
    // var tableIns = table.render({
    //     elem: '#newsList',
    //     // url : '../../static/json/newsList.json',
    //     url: '/v1/admin/api/docinfo',
    //     headers: {token: token},
    //     cellMinWidth: 95,
    //     page: true,
    //     height: "full-125",
    //     limit: 20,
    //     limits: [10, 15, 20, 25],
    //     id: "doctorListTable",
    //     request: {
    //         pageName: 'page', //页码的参数名称，默认：page
    //         limitName: 'pageSize', //每页数据量的参数名，默认：limit
    //     },
    //     cols: [[
    //         {type: "checkbox", fixed: "left", width: 50},
    //         {field: 'id', title: 'ID', width: 60, align: "center"},
    //         {field: 'name', title: '姓名', width: 350,},
    //         {field: 'vocation', title: '发布状态', align: 'center'},
    //         {field: 'positionalId', title: '浏览权限', align: 'center'},
    //         {field: 'mobile', title: '手机号', align: 'center'},
    //         {field: 'hospital', title: '医院', align: 'center'},
    //         {title: '操作', width: 170, templet: '#newsListBar', fixed: "right", align: "center"}
    //     ]],
    //     response: {
    //         "code": 0,
    //         "msg": "",
    //         "count": 1000,
    //         "data": []
    //     },
    //     parseData: function (res) { //res 即为原始返回的数据
    //         console.log(res.content.data)
    //         return {
    //             "code": res.code, //解析接口状态
    //             "msg": res.msg, //解析提示文本
    //             "count": res.content.page.total, //解析数据长度
    //             "data": res.content.data //解析数据列表
    //         }
    //     }
    //});

    //是否置顶
    form.on('switch(newsTop)', function (data) {
        var index = layer.msg('修改中，请稍候', {icon: 16, time: false, shade: 0.8});
        setTimeout(function () {
            layer.close(index);
            if (data.elem.checked) {
                layer.msg("置顶成功！");
            } else {
                layer.msg("取消置顶成功！");
            }
        }, 500);
    })

    //搜索【此功能需要后台配合，所以暂时没有动态效果演示】
    $(".search_btn").on("click", function () {
        if ($(".searchVal").val() != '') {
            table.reload("newsListTable", {
                page: {
                    curr: 1 //重新从第 1 页开始
                },
                where: {
                    key: $(".searchVal").val()  //搜索的关键字
                }
            })
        } else {
            layer.msg("请输入搜索的内容");
        }
    });

    //添加文章
    function addNews(edit) {
        var index = layui.layer.open({
            title: "添加文章",
            type: 2,
            content: "newsAdd.html",
            success: function (layero, index) {
                var body = layui.layer.getChildFrame('body', index);
                if (edit) {
                    body.find(".newsName").val(edit.newsName);
                    body.find(".abstract").val(edit.abstract);
                    body.find(".thumbImg").attr("src", edit.newsImg);
                    body.find("#news_content").val(edit.content);
                    body.find(".newsStatus select").val(edit.newsStatus);
                    body.find(".openness input[name='openness'][title='" + edit.newsLook + "']").prop("checked", "checked");
                    body.find(".newsTop input[name='newsTop']").prop("checked", edit.newsTop);
                    form.render();
                }
                setTimeout(function () {
                    layui.layer.tips('点击此处返回文章列表', '.layui-layer-setwin .layui-layer-close', {
                        tips: 3
                    });
                }, 500)
            }
        })
        layui.layer.full(index);
        //改变窗口大小时，重置弹窗的宽高，防止超出可视区域（如F12调出debug的操作）
        $(window).on("resize", function () {
            layui.layer.full(index);
        })
    }

    $(".addNews_btn").click(function () {
        addNews();
    })

    //批量删除
    $(".delAll_btn").click(function () {
        var checkStatus = table.checkStatus('newsListTable'),
            data = checkStatus.data,
            newsId = [];
        if (data.length > 0) {
            for (var i in data) {
                newsId.push(data[i].newsId);
            }
            layer.confirm('确定删除选中的文章？', {icon: 3, title: '提示信息'}, function (index) {
                // $.get("删除文章接口",{
                //     newsId : newsId  //将需要删除的newsId作为参数传入
                // },function(data){
                tableIns.reload();
                layer.close(index);
                // })
            })
        } else {
            layer.msg("请选择需要删除的文章");
        }
    })

    //列表操作
    table.on('tool(newsList)', function (obj) {
        var layEvent = obj.event,
            data = obj.data;

        if (layEvent === 'edit') { //编辑
            addNews(data);
        } else if (layEvent === 'del') { //删除
            layer.confirm('确定删除此文章？', {icon: 3, title: '提示信息'}, function (index) {
                // $.get("删除文章接口",{
                //     newsId : data.newsId  //将需要删除的newsId作为参数传入
                // },function(data){
                tableIns.reload();
                layer.close(index);
                // })
            });
        } else if (layEvent === 'look') { //预览
            layer.alert("此功能需要前台展示，实际开发中传入对应的必要参数进行文章内容页面访问")
        }
    });

})