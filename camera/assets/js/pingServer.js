
		ping_interval = 10
        timeout_duration = 30

        start_time = new Date();
		session_id = null
		last_ping_time = start_time

        ping_interval = 10;
        timeout_duration = 30;

        start_time = new Date();
        session_id = null;
        last_ping_time = start_time;

        token = "";
        token_status = "";

        function getCamBaseUrl() {
            return window.CAM_BASE_URL || '/camera/index.php/';
        }

        $(document).ready(function () {
            token = $('#token').val();
            token_status = $('#token_status').val();

            if (token_status != "1") return;

            getSessionId();

            setInterval(function () {
                if (session_id == null) {
                    getSessionId();
                } else {
                    sendPingRequest();
                }
            }, ping_interval * 1000);
        });


        function getSessionId() {
            payload = {
                "token": token,
                "start_time": timeFormat(start_time)
            };
            $.ajax({
                type: 'POST',
                url: getCamBaseUrl() + 'no_view_receive',
                data: payload,
                dataType: 'json',
                success: function (data) {
                    try {
                        var response = data.result;
                        if (typeof response === 'string') {
                            response = JSON.parse(response);
                        }
                        if (response && response.result && response.result.session_id) {
                            session_id = response.result.session_id;
                            console.log("Session ID:", session_id);
                        } else {
                            console.error('Invalid response structure:', response);
                        }
                    } catch (err) {
                        console.error('Parse error:', err);
                    }
                },
                error: function (xhr, status, error) {
                    console.error('AJAX Error:', status, error);
                }
            });
        }

        function sendPingRequest() {

            if (document.hidden) {
                // console.log("Document hidden")
                return
            }
            current_ping_time = new Date()
			// console.log(current_ping_time - last_ping_time)
            if (((current_ping_time - last_ping_time) / 1000) > timeout_duration) { //30 Secods of inactivity start a new session
                start_time = new Date()
                last_ping_time = start_time
                getSessionId()
                return
            }
			
			last_ping_time = current_ping_time
          
            payload = {
                "token": token,
                "start_time": timeFormat(start_time),
                "end_time": timeFormat(current_ping_time),
                "session_id": session_id
            };

            $.ajax({
                type: 'POST',
                url: getCamBaseUrl() + 'no_view_receive_update',
                data: payload,
                success: function (data) {
                    var res = (typeof data.result === 'string') ? JSON.parse(data.result) : data.result;
                    if (!res || !res.result) { return; }
                    new_status = res.result.action;
                    last_status = $("#last_status").val();
                    if (last_status != new_status) {
                        if(new_status == 'live'){
                            $("#play_all").trigger('click')
                            if($("#alert-box").hasClass('alert-warning')){
                                $("#alert-box").removeClass('alert-warning')
                            }
                            if($("#alert-box").hasClass('alert-success')){
                                $("#alert-box").removeClass('alert-success')
                            }
                            $("#alert-box").addClass('alert-secondary');
                            $("#msg").html("<strong>"+ new_status+"</strong> "+ res['result']['message'])
                            $("#alert-box").attr("style", "display:block");
                        }
                        if(new_status == 'hold'){
                            $("#pause_all").trigger('click', ['auto']);
                            if($("#alert-box").hasClass('alert-secondary')){
                                $("#alert-box").removeClass('alert-secondary')
                            }
                            if($("#alert-box").hasClass('alert-success')){
                                $("#alert-box").removeClass('alert-success')
                            }
                            $("#alert-box").addClass('alert-warning')
                            $(".overlay-message").html("<strong>"+ new_status+"</strong> "+ res['result']['message'])
                        }
                        if(new_status == 'completed'){
                            $("#pause_all").trigger('click');
                            if($("#alert-box").hasClass('alert-secondary')){
                                $("#alert-box").removeClass('alert-secondary')
                            }
                            if($("#alert-box").hasClass('alert-warning')){
                                $("#alert-box").removeClass('alert-warning')
                            }
                            $("#alert-box").addClass('alert-success')
                            $("#msg").html("<strong>"+ new_status+"</strong> "+ res['result']['message'])
                            $("#alert-box").attr("style", "display:block");
                        }
                        

                        setTimeout(() => {
                            $("#alert-box").attr("style", "display:none")
                        }, 5000);
                    }
                    last_status = $("#last_status").val(new_status)
                    session_id = res['result']['session_id']; 
                    // console.log(session_id)
                },
                // contentType: "application/json",
                dataType: 'json'
            });
        }

        function pad2(n) { return n < 10 ? '0' + n : '' + n; }
        function timeFormat(input_time) {
            if (input_time == null) input_time = new Date();
            var d = input_time.getFullYear() + '-' + pad2(input_time.getMonth() + 1) + '-' + pad2(input_time.getDate());
            var t = pad2(input_time.getHours()) + ':' + pad2(input_time.getMinutes()) + ':' + pad2(input_time.getSeconds());
            return d + ' ' + t;
        }