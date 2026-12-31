@extends('layout.app')

@section('title')
    {{ $title ?? 'Editar Perfil de Usuario' }}
@endsection

@section('content')
@php
    $apellidosVal = trim(($perfil['primer_apellido'] ?? '') . ' ' . ($perfil['segundo_apellido'] ?? ''));
    $nombresVal   = trim(($perfil['primer_nombre'] ?? '') . ' ' . ($perfil['segundo_nombre'] ?? ''));
    $fotoActual   = !empty($perfil['us_foto']) ? $perfil['us_foto'] : 'default.png';
    $rutaFoto     = $assetBase . '/public/uploads/' . ltrim($fotoActual, '/');
@endphp

<section class="content-header">
    <h1>Editar Perfil de Usuario</h1>
</section>

<section class="content">
    <div class="row">
        <div class="col-md-3">
            <div class="box box-primary">
                <div class="box-body box-profile">
                    <img class="profile-user-img img-responsive img-circle" id="sidebar_avatar_preview" src="{{ $rutaFoto }}" alt="Foto de perfil">
                    <h3 class="profile-username text-center">{{ $perfil['nombre_completo'] ?? $nombreUsuario }}</h3>
                    <p class="text-muted text-center">{{ $nombrePerfil }}</p>
                </div>
            </div>
        </div>

        <div class="col-md-9">
            <div class="nav-tabs-custom">
                <ul class="nav nav-tabs">
                    <li class="active"><a href="#datos" data-toggle="tab">Datos Personales</a></li>
                    <li><a href="#contrasenia" data-toggle="tab">Contraseña</a></li>
                </ul>

                <div class="tab-content">
                    <!-- PESTAÑA 1: DATOS PERSONALES -->
                    <div class="active tab-pane" id="datos">
                        <form id="form_update_perfil" action="{{ $assetBase }}/mi-perfil/actualizar-datos" method="post" enctype="multipart/form-data" autocomplete="off">
                            <div class="form-group row">
                                <label for="titulo" class="col-md-2 control-label text-right">Título <span class="text-danger">*</span></label>
                                <div class="col-md-3">
                                    <input type="text" class="form-control" id="titulo" name="titulo" placeholder="Ej: Lic., MSc." value="{{ $perfil['titulo'] ?? '' }}" required>
                                </div>
                                <div class="col-md-7">
                                    <input type="text" class="form-control" id="descripcion_titulo" name="descripcion_titulo" placeholder="Descripción del título..." value="{{ $perfil['descripcion_titulo'] ?? '' }}" required>
                                </div>
                            </div>

                            <div class="form-group row">
                                <label for="apellidos" class="col-md-2 control-label text-right">Apellidos <span class="text-danger">*</span></label>
                                <div class="col-md-10">
                                    <input type="text" class="form-control" id="apellidos" name="apellidos" value="{{ $apellidosVal }}" required>
                                </div>
                            </div>

                            <div class="form-group row">
                                <label for="nombres" class="col-md-2 control-label text-right">Nombres <span class="text-danger">*</span></label>
                                <div class="col-md-10">
                                    <input type="text" class="form-control" id="nombres" name="nombres" value="{{ $nombresVal }}" required>
                                </div>
                            </div>

                            <div class="form-group row">
                                <label for="genero" class="col-md-2 control-label text-right">Género <span class="text-danger">*</span></label>
                                <div class="col-md-3">
                                    <select class="form-control" id="genero" name="genero">
                                        <option value="Masculino" {{ ($perfil['genero'] ?? '') === 'Masculino' ? 'selected' : '' }}>Masculino</option>
                                        <option value="Femenino" {{ ($perfil['genero'] ?? '') === 'Femenino' ? 'selected' : '' }}>Femenino</option>
                                    </select>
                                </div>
                                <label for="email" class="col-md-1 control-label text-right">Email <span class="text-danger">*</span></label>
                                <div class="col-md-6">
                                    <input type="email" class="form-control" id="email" name="email" value="{{ $perfil['us_email'] ?? '' }}" required>
                                </div>
                            </div>

                            <div class="form-group row">
                                <label for="us_foto" class="col-md-2 control-label text-right">Imagen:</label>
                                <div class="col-md-3">
                                    <img id="preview_us_foto" class="img-thumbnail" width="80" src="{{ $rutaFoto }}" alt="Avatar">
                                </div>
                                <div class="col-md-7">
                                    <input type="file" name="us_foto" id="us_foto" accept="image/png, image/jpeg">
                                    <p class="help-block">Formatos JPG o PNG. Tamaño máximo: 1 MB.</p>
                                </div>
                            </div>

                            <div class="form-group row">
                                <div class="col-md-offset-2 col-md-10">
                                    <button type="submit" class="btn btn-success"><i class="fa fa-save"></i> Actualizar Datos</button>
                                </div>
                            </div>
                        </form>
                    </div>

                    <!-- PESTAÑA 2: CONTRASEÑA -->
                    <div class="tab-pane" id="contrasenia">
                        <div class="row">
                            <div class="col-md-6 col-md-offset-3">
                                <p class="text-center text-muted">Complete los campos para actualizar su contraseña de acceso.</p>
                                <form action="{{ $assetBase }}/mi-perfil/actualizar-clave" method="post" id="passwordForm">
                                    <div class="form-group">
                                        <input type="password" class="form-control input-lg" name="password_actual" id="password_actual" placeholder="Clave Actual" required>
                                    </div>

                                    <div class="form-group">
                                        <input type="password" class="form-control input-lg" name="password_nueva" id="password_nueva" placeholder="Clave Nueva" required>
                                        <div class="row" style="margin-top: 8px; font-size: 12px;">
                                            <div class="col-xs-6">
                                                <span id="8char" class="glyphicon glyphicon-remove" style="color:#FF0004;"></span> Mínimo 8 caracteres<br>
                                                <span id="ucase" class="glyphicon glyphicon-remove" style="color:#FF0004;"></span> Una mayúscula
                                            </div>
                                            <div class="col-xs-6">
                                                <span id="lcase" class="glyphicon glyphicon-remove" style="color:#FF0004;"></span> Una minúscula<br>
                                                <span id="num" class="glyphicon glyphicon-remove" style="color:#FF0004;"></span> Un número
                                            </div>
                                        </div>
                                    </div>

                                    <div class="form-group">
                                        <input type="password" class="form-control input-lg" name="password_confirma" id="password_confirma" placeholder="Confirme la Clave Nueva" required>
                                        <div style="margin-top: 6px; font-size: 12px;">
                                            <span id="pwmatch" class="glyphicon glyphicon-remove" style="color:#FF0004;"></span> Claves coincidentes
                                        </div>
                                    </div>

                                    <button type="submit" class="btn btn-primary btn-lg btn-block">Cambiar la Clave</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

@section('scripts')
<script>
$(document).ready(function() {
    // Vista previa de imagen
    $('#us_foto').on('change', function() {
        if (this.files && this.files[0]) {
            const reader = new FileReader();
            reader.onload = function(e) {
                $('#preview_us_foto').attr('src', e.target.result);
                $('#sidebar_avatar_preview').attr('src', e.target.result);
            };
            reader.readAsDataURL(this.files[0]);
        }
    });

    // Enviar actualización de datos personales
    $('#form_update_perfil').on('submit', function(e) {
        e.preventDefault();
        const formData = new FormData(this);

        fetch($(this).attr('action'), {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(res => res.json())
        .then(data => {
            if (data.ok) {
                Swal.fire({
                    icon: 'success',
                    title: '¡Actualizado!',
                    text: data.mensaje
                });
            } else {
                Swal.fire('Atención', data.mensaje || 'No se pudo actualizar el perfil.', 'warning');
            }
        })
        .catch(() => Swal.fire('Error', 'Error de conexión con el servidor.', 'error'));
    });

    // Validación visual en tiempo real de contraseña nueva
    $('#password_nueva, #password_confirma').on('keyup', function() {
        const pwd1 = $('#password_nueva').val();
        const pwd2 = $('#password_confirma').val();

        const toggleCheck = (selector, ok) => {
            $(selector)
                .toggleClass('glyphicon-ok', ok)
                .toggleClass('glyphicon-remove', !ok)
                .css('color', ok ? '#00A41E' : '#FF0004');
        };

        toggleCheck('#8char', pwd1.length >= 8);
        toggleCheck('#ucase', /[A-Z]/.test(pwd1));
        toggleCheck('#lcase', /[a-z]/.test(pwd1));
        toggleCheck('#num', /[0-9]/.test(pwd1));
        toggleCheck('#pwmatch', pwd1 !== '' && pwd1 === pwd2);
    });

    // Enviar cambio de contraseña
    $('#passwordForm').on('submit', function(e) {
        e.preventDefault();
        const formData = new FormData(this);

        fetch($(this).attr('action'), {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(res => res.json())
        .then(data => {
            if (data.ok) {
                $('#passwordForm')[0].reset();
                $('.glyphicon-ok').removeClass('glyphicon-ok').addClass('glyphicon-remove').css('color', '#FF0004');
                Swal.fire({
                    icon: 'success',
                    title: '¡Contraseña cambiada!',
                    text: data.mensaje
                });
            } else {
                Swal.fire('Error', data.mensaje || 'No se pudo cambiar la contraseña.', 'error');
            }
        })
        .catch(() => Swal.fire('Error', 'Error de conexión con el servidor.', 'error'));
    });
});
</script>
@endsection
