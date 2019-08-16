layui.use(['form','layer','jquery'],function(){
    var form = layui.form,
        layer = parent.layer === undefined ? layui.layer : top.layer
    $ = layui.jquery;

    //登录按钮
    form.on("submit(login)",function(data){

        $.ajax({
            url:"/v1/admin/api/login",
            type:'post',
            cache : false,
            dataType:'json',
            data:{
                username:$('#username').val(),
                password:$('#password').val(),
            },
            success: function (data) {
                console.log(data);
                if(data.code == 200) {

                    Cookies.set("token", data.content.token);
                    window.location.href = url2;
                }

            },
            error: function () {
                console.log('eee');
            }
        })

        return false;
    })

    //表单输入效果
    $(".loginBody .input-item").click(function(e){
        e.stopPropagation();
        $(this).addClass("layui-input-focus").find(".layui-input").focus();
    })
    $(".loginBody .layui-form-item .layui-input").focus(function(){
        $(this).parent().addClass("layui-input-focus");
    })
    $(".loginBody .layui-form-item .layui-input").blur(function(){
        $(this).parent().removeClass("layui-input-focus");
        if($(this).val() != ''){
            $(this).parent().addClass("layui-input-active");
        }else{
            $(this).parent().removeClass("layui-input-active");
        }
    })
})
