(function ($) {
    'use strict';

    $(function () {
        const btnEvent = $('#notificationDropdown');
        const evController = $(".inner-body-card-notify");
        window.BASE_URL = window.BASE_URL || "";
        
        function scrollNotifyHandler() {
            var $el = evController;
            // Detecta si el scroll está al fondo (con tolerancia de 1px)
            if ($el[0].scrollHeight - $el.scrollTop() - $el.outerHeight() <= 1) {
                Checknotify($el[0].scrollHeight);
                $el.off('scroll', scrollNotifyHandler);
            }
        }

        evController.on('scroll', scrollNotifyHandler);
        function Checknotify(LastScroll)
        {
            // e.preventDefault();
            $(`<div class="dropdown-body loadMoreSpinNotify"><a href="javascript:;" class="dropdown-item"><div class="icon"><i data-feather="alert-circle"></i></div><div class="content"><p class="loading-name"></p><p class="sub-text text-muted loading-time"></p></div></a></div>`).appendTo(".inner-body-card-notify");
            $(`<div class="dropdown-body loadMoreSpinNotify"><a href="javascript:;" class="dropdown-item"><div class="icon"><i data-feather="alert-circle"></i></div><div class="content"><p class="loading-name"></p><p class="sub-text text-muted loading-time"></p></div></a></div>`).appendTo(".inner-body-card-notify");
            $(`<div class="dropdown-body loadMoreSpinNotify"><a href="javascript:;" class="dropdown-item"><div class="icon"><i data-feather="alert-circle"></i></div><div class="content"><p class="loading-name"></p><p class="sub-text text-muted loading-time"></p></div></a></div>`).appendTo(".inner-body-card-notify");
           
            var allElements = $('a.card-notify-list').length || 0;
            var url_pagination = window.BASE_URL + '/notifications';

            $.ajax({
                url: url_pagination,
                data: { skip: allElements},
            }).done(function (data) { 
                data = $.trim(data);
                if(data){
                    $('.loadMoreSpinNotify').remove();
                    $(data).appendTo(".inner-body-card-notify");
                    evController.scrollTop(LastScroll - 350);
                    if (window.feather) feather.replace(); 

                    setTimeout(function() { // Si tu carga es asíncrona, pon esto en el callback de éxito
                        evController.on('scroll', scrollNotifyHandler);
                    }, 100);
                }else{
                    $('.loadMoreSpinNotify').remove();
                    if ($('.card-notify-list').length === 0) {
                        let emptyNotify = `
                            <a href="javascript:;" class="dropdown-item wrap_no_notifications">
                                <div class="icon">
                                    <i data-feather="alert-circle"></i>
                                </div>
                                <div class="content">
                                    <p>Sin Notificaciones</p>
                                    <p class="sub-text text-muted">
                                       No tienes notificaciones pendientes
                                    </p>
                                </div>
                            </a>
                        `;
                        $(emptyNotify).appendTo(".inner-body-card-notify");
                        if (window.feather) feather.replace();
                    }
                }
            }).fail(function (jqXHR, ajaxOptions, thrownError) {
                console.log("Eror Ajax More Notify => ",thrownError);
            });//<--- AJAX	
        }

        btnEvent.on('click', function (ev) {
            if (evController[0].classList.contains('show')) {
                // Si ya está abierto, el click lo cerraría, así que prevenimos la acción
                ev.preventDefault();
                ev.stopPropagation();
                // No haces nada más
            }else {
                // Si no está abierto, el click lo abrirá normalmente
                $(".card-notify-list").remove(); // Eliminamos todas las notificaciones
                $('.wrap_no_notifications').remove(); // Eliminamos todos los nulls
                Checknotify(0);
                $('.indicator').hide();
            }
        });


        // Obtenemos cantidad de notificaciones
        var lastNotifyCount = null;
        function countNotify(){ 
            $.ajax({
                url: window.BASE_URL + '/notifications/count',
                type: 'GET',
                success: function (data) { 
                    if(data.count > 0){
                        // Reproducir sonido solo la primera vez o cuando aumentan nuevas alertas (evita bucle cada 10s)
                        if (lastNotifyCount === null || data.count > lastNotifyCount) {
                            var audio = new Audio(window.BASE_URL + '/assets/audios/notify.mp3');
                            audio.play().catch(function() {});
                        }
                        $('.indicator').show();
                    }else{
                        $('.indicator').hide();
                    }
                    lastNotifyCount = data.count;
                }
            });
        }

        $(document).on('click', '#markAllNotificationsRead', function(e) {
            e.preventDefault();
            e.stopPropagation();
            $.ajax({
                url: window.BASE_URL + '/notifications/mark-all-read',
                type: 'POST',
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                success: function () {
                    lastNotifyCount = 0;
                    $('.indicator').hide();
                    $('.card-notify-list').css('background-color', '');
                }
            });
        });

        countNotify();
        // Sera un Timer de 10 segundos para obtener la cantidad de notificaciones
        setInterval(function() {
            countNotify();
        }, 10000);
    });
})(jQuery);