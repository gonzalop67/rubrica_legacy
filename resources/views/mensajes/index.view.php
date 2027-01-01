@extends('layout.app')

@section('title')
    {{ $title ?? 'Mensajes' }}
@endsection

@section('content')
    <input type="hidden" id="receptor_url_id" value="{{ $receptorPreseleccionado }}">

    <section class="content-header">
        <h1>
            Mensajes
            <small>Chat interno institucional</small>
        </h1>
    </section>

    <section class="content">
        <form id="form-messages" action="{{ $assetBase }}/mensajes/enviar" method="post">
            <div class="box box-primary direct-chat direct-chat-primary">
                <div class="box-header with-border">
                    <h3 class="box-title"><i class="fa fa-user"></i> Destinatario</h3>
                    <div class="form-group" style="margin-top: 10px; margin-bottom: 0;">
                        <select id="receptor_id" class="form-control select2" style="width: 100%;">
                            <option value="">-- Seleccione un destinatario --</option>
                            @foreach ($usuarios as $u)
                                <option value="{{ $u['id_usuario'] }}">
                                    {{ $u['nombre_completo'] }}{{ !empty($u['perfiles']) ? ' (' . $u['perfiles'] . ')' : '' }}
                                </option>
                            @endforeach
                        </select>
                        <span class="help-block text-danger" id="error-receptor_id" style="display:none;">Debes seleccionar
                            un destinatario...</span>
                    </div>
                </div>

                <div class="box-body">
                    <div class="direct-chat-messages" id="chat-box" style="height: 360px;">
                        <div class="text-center text-muted" style="padding: 40px 10px;">
                            <i class="fa fa-hand-o-up fa-2x"></i>
                            <p style="margin-top: 8px;">Seleccione un destinatario para iniciar o ver la conversación.</p>
                        </div>
                    </div>
                </div>

                <div class="box-footer">
                    <div class="form-group" style="margin-bottom: 0;">
                        <div class="input-group">
                            <input type="text" name="mensaje" id="mensaje" placeholder="Escribir mensaje..."
                                class="form-control" autocomplete="off">
                            <span class="input-group-btn">
                                <button type="submit" id="enviar" class="btn btn-primary btn-flat">
                                    <i class="fa fa-paper-plane"></i> Enviar
                                </button>
                            </span>
                        </div>
                        <span class="help-block text-danger" id="error-mensaje" style="display:none;">Debes ingresar el
                            mensaje a enviar...</span>
                    </div>
                </div>
            </div>
        </form>
    </section>
@endsection

@section('scripts')
    <script>
        $(document).ready(function() {
            let chatInterval = null;

            $('#receptor_id').select2();

            // Evento al cambiar de destinatario
            $('#receptor_id').on('change', function() {
                const receptorId = $(this).val();
                clearInterval(chatInterval);

                if (!receptorId) {
                    $(this).closest('.form-group').addClass('has-error');
                    $('#error-receptor_id').fadeIn();
                    $('#chat-box').html('');
                    return;
                }

                $(this).closest('.form-group').removeClass('has-error');
                $('#error-receptor_id').fadeOut();

                cargarMensajes(receptorId);

                chatInterval = setInterval(function() {
                    cargarMensajes(receptorId);
                }, 3000);
            });

            // Preseleccionar destinatario si viene por parámetro ?id_receptor=X
            const receptorUrl = $('#receptor_url_id').val();
            if (receptorUrl !== '') {
                $('#receptor_id').val(receptorUrl).trigger('change');
            }

            // Enviar mensaje
            $('#form-messages').on('submit', function(e) {
                e.preventDefault();
                const mensaje = $('#mensaje').val().trim();
                const receptorId = $('#receptor_id').val();
                let valido = true;

                if (mensaje === '') {
                    $('#mensaje').closest('.form-group').addClass('has-error');
                    $('#error-mensaje').fadeIn();
                    valido = false;
                } else {
                    $('#mensaje').closest('.form-group').removeClass('has-error');
                    $('#error-mensaje').fadeOut();
                }

                if (!receptorId) {
                    $('#receptor_id').closest('.form-group').addClass('has-error');
                    $('#error-receptor_id').fadeIn();
                    valido = false;
                }

                if (!valido) return;

                $('#enviar').prop('disabled', true);

                const params = new URLSearchParams();
                params.append('receptor_id', receptorId);
                params.append('mensaje', mensaje);

                fetch(`${base_url}/mensajes/enviar`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: params
                    })
                    .then(res => res.json())
                    .then(resp => {
                        if (resp.status === 'success') {
                            $('#mensaje').val('');
                            cargarMensajes(receptorId);
                            if (typeof load_navbar_messages === 'function') {
                                load_navbar_messages();
                            }
                        } else {
                            Swal.fire('Error', resp.message || 'No se pudo enviar el mensaje.',
                                'error');
                        }
                    })
                    .finally(() => {
                        $('#enviar').prop('disabled', false);
                        $('#mensaje').focus();
                    });
            });

            function cargarMensajes(receptorId) {
                if (!receptorId) return;

                const params = new URLSearchParams();
                params.append('receptor_id', receptorId);

                fetch(`${base_url}/mensajes/conversacion`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: params
                    })
                    .then(res => res.text())
                    .then(html => {
                        const chatBox = $('#chat-box');
                        const currentScroll = chatBox.scrollTop();
                        const totalHeight = chatBox.prop('scrollHeight');
                        const boxHeight = chatBox.innerHeight();
                        const estaAlFinal = (totalHeight - currentScroll - boxHeight) < 150;

                        chatBox.html(html);

                        if (estaAlFinal || currentScroll === 0) {
                            chatBox.scrollTop(chatBox.prop('scrollHeight'));
                        }
                    });
            }
        });
    </script>
@endsection
