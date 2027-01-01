@php
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
    $assetBase = preg_replace('#/(public|admin|usuarios|vistas).*$#', '', $scriptDir);
    $assetBase = rtrim($assetBase, '/');

    // Respaldo directo desde $_SESSION para evitar parámetros vacíos al volver a admin.php
    $idUsuarioEnc = $idUsuarioEnc ?? ($_SESSION['id_usuario_enc'] ?? '');
    $idPerfil = $idPerfil ?? ($_SESSION['id_perfil'] ?? '');

    $avatar = !empty($_SESSION['us_avatar']) ? $_SESSION['us_avatar'] : 'default.png';
    $userImage = $assetBase . '/public/uploads/' . ltrim($avatar, '/');
@endphp

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>SIAE | @yield('title')</title>
    <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">

    <link rel="icon" type="image/x-icon" href="{{ $assetBase }}/public/img/favicon.ico">

    <script src="{{ $assetBase }}/public/bower_components/jquery/dist/jquery.min.js"></script>
    <script>
        const base_url = "{{ $assetBase }}";
    </script>

    <link rel="stylesheet" href="{{ $assetBase }}/public/bower_components/bootstrap/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="{{ $assetBase }}/public/assets/template/jquery-ui/jquery-ui.css">
    <link rel="stylesheet" href="{{ $assetBase }}/public/bower_components/font-awesome/css/font-awesome.min.css">
    <link rel="stylesheet" href="{{ $assetBase }}/public/bower_components/Ionicons/css/ionicons.min.css">

    <!-- Select2 CSS -->
    <link rel="stylesheet" href="{{ $assetBase }}/public/assets/template/select2/select2.min.css">
    <link rel="stylesheet" href="{{ $assetBase }}/public/dist/css/AdminLTE.min.css">

    <link rel="stylesheet" href="{{ $assetBase }}/public/dist/css/skins/skin-blue.min.css">
    <link rel="stylesheet"
        href="{{ $assetBase }}/public/assets/plugins/node_modules/sweetalert2/dist/sweetalert2.min.css">
    <link rel="stylesheet" href="{{ $assetBase }}/public/assets/datatables/datatables.css">
    <link rel="stylesheet" href="{{ $assetBase }}/public/estilos.css">

    <style>
        /* Reduce el espacio vacío entre el contenido y el footer en AdminLTE 2 */
        .content-wrapper {
            min-height: calc(100vh - 101px) !important;
            padding-bottom: 15px;
        }

        .content {
            min-height: auto !important;
            padding-bottom: 0 !important;
        }

        .box {
            margin-bottom: 0 !important;
        }
    </style>

    <link rel="stylesheet"
        href="https://fonts.googleapis.com/css?family=Source+Sans Pro:300,400,600,700,300italic,400italic,600italic">

    @yield('styles')
</head>

<body class="hold-transition skin-blue sidebar-mini">
    <div class="wrapper">

        <!-- Header -->
        <header class="main-header">
            <a href="{{ $assetBase }}/admin.php?id_usuario={{ $idUsuarioEnc }}&id_perfil={{ $idPerfil }}&enlace=dashboard.php&nivel=0"
                class="logo">
                <span class="logo-mini"><b>SIAE</b></span>
                <span class="logo-lg"><b>SIAE {{ $aniosPeriodoLectivo }}</b></span>
            </a>

            <nav class="navbar navbar-static-top" role="navigation">
                <a href="#" class="sidebar-toggle" data-toggle="push-menu" role="button">
                    <span class="sr-only">Toggle navigation</span>
                </a>
                <div class="navbar-custom-menu">
                    <ul class="nav navbar-nav">
                        <li class="dropdown messages-menu" id="navbar-messages-container"></li>
                        <!-- ================================================================= -->
                        <!-- NUEVO: ACCESO DIRECTO PARA CAMBIAR PERIODO LECTIVO -->
                        <!-- ================================================================= -->
                        <li class="dropdown tasks-menu" data-toggle="tooltip" data-placement="bottom"
                            title="Cambiar Periodo Lectivo">
                            <a
                                href="{{ $assetBase }}/admin.php?id_usuario={{ $idUsuarioEnc }}&id_perfil={{ $idPerfil }}&enlace=calificaciones/view_cambiar_periodo_lectivo.php&nivel=0">
                                <i class="fa fa-calendar"></i>
                            </a>
                        </li>

                        <li class="dropdown user user-menu">
                            <a href="#" class="dropdown-toggle" data-toggle="dropdown">
                                <img src="{{ $userImage }}" class="user-image" alt="User Image">
                                <span class="hidden-xs">{{ $nombreUsuario }}</span>
                                <b class="caret"></b>
                            </a>
                            <ul class="dropdown-menu">
                                <li>
                                    <a href="{{ $assetBase }}/mi-perfil">
                                        <i class="fa fa-cogs" aria-hidden="true"></i> Editar Perfil de Usuario
                                    </a>
                                </li>
                                <li>
                                    <a href="{{ $assetBase }}/mensajes">
                                        <i class="fa fa-comments-o" aria-hidden="true"></i> Mensajes
                                    </a>
                                </li>

                                @php
                                    $listaParalelosTutor =
                                        $lista_paralelos_tutor ?? ($_SESSION['lista_paralelos_tutor'] ?? []);
                                    $totalParalelosTutor = count($listaParalelosTutor);
                                    $idParaleloTutor = $id_paralelo_tutor ?? ($_SESSION['id_paralelo_tutor'] ?? 0);
                                @endphp

                                @if (($nombrePerfil ?? '') === 'TUTOR' && $totalParalelosTutor > 1)
                                    <li role="separator" class="divider"></li>
                                    <li class="dropdown-header"
                                        style="padding-left: 20px; font-weight: bold; color: #777;">
                                        <i class="fa fa-exchange" aria-hidden="true"></i> Cambiar de Paralelo
                                    </li>
                                    @foreach ($listaParalelosTutor as $par)
                                        @php
                                            $esActivo = $par['id_paralelo'] == $idParaleloTutor;
                                            $estiloActivo = $esActivo ? 'font-weight: bold; color: #3c8dbc;' : '';
                                            $iconoCheck = $esActivo
                                                ? 'fa fa-check text-blue'
                                                : 'fa fa-circle-o text-gray';
                                        @endphp
                                        <li>
                                            <a href="{{ $assetBase }}/admin.php?id_usuario={{ $idUsuarioEnc }}&id_perfil={{ $idPerfil }}&enlace=dashboard.php&nivel=0&cambiar_id_paralelo={{ $par['id_paralelo'] }}"
                                                style="{{ $estiloActivo }}">
                                                <i class="{{ $iconoCheck }}"></i> {{ $par['cu_shortname'] }} -
                                                {{ $par['pa_nombre'] }}
                                            </a>
                                        </li>
                                    @endforeach
                                    <li role="separator" class="divider"></li>
                                @endif

                                @if (isset($_SESSION['perfiles_asociados']) && is_array($_SESSION['perfiles_asociados']))
                                    @foreach ($_SESSION['perfiles_asociados'] as $perfilAsoc)
                                        @if ($perfilAsoc['id_perfil'] != $idPerfil)
                                            <li>
                                                <a
                                                    href="{{ $assetBase }}/admin.php?id_usuario={{ $idUsuarioEnc }}&id_perfil={{ $perfilAsoc['id_perfil'] }}&enlace=dashboard.php&nivel=0">
                                                    <i class="fa fa-user-secret" aria-hidden="true"></i> Cambiar a
                                                    {{ $perfilAsoc['nombre_perfil'] }}
                                                </a>
                                            </li>
                                        @endif
                                    @endforeach
                                @endif

                                <li>
                                    <a
                                        href="{{ $assetBase }}/admin.php?id_usuario={{ $idUsuarioEnc }}&id_perfil={{ $idPerfil }}&enlace=calificaciones/view_cambiar_periodo_lectivo.php&nivel=0">
                                        <i class="fa fa-calendar-check-o" aria-hidden="true"></i> Cambiar Periodo
                                    </a>
                                </li>
                                <li role="separator" class="divider"></li>
                                <li>
                                    <a href="{{ $assetBase }}/logout.php" class="btn-logout">
                                        <i class="fa fa-sign-out" aria-hidden="true"></i> Salir
                                    </a>
                                </li>
                            </ul>
                        </li>
                    </ul>
                </div>
            </nav>
        </header>

        <!-- Sidebar dinámico (convive con rutas legacy y rutas nuevas MVC) -->
        <aside class="main-sidebar">
            <section class="sidebar">
                <div class="user-panel">
                    <div class="pull-left image">
                        <img src="{{ $userImage }}" class="img-circle" alt="User Image">
                    </div>
                    <div class="pull-left info">
                        <p>{{ $nombrePerfil }}</p>
                        <small>{{ $nombreOfertaEducativa }}</small>
                    </div>
                </div>

                <ul class="sidebar-menu" data-widget="tree">
                    <li class="header" style="font-size: 1.2rem; text-align: center; color: white; padding-top: 4px">
                        <?php echo $nombrePeriodoLectivo; ?>
                    </li>

                    <li>
                        <a
                            href="{{ $assetBase }}/admin.php?id_usuario={{ $idUsuarioEnc }}&id_perfil={{ $idPerfil }}&enlace=dashboard.php&nivel=0">
                            <i class="fa fa-home"></i> <span>Dashboard</span>
                        </a>
                    </li>

                    @foreach ($menusSidebar as $menu)
                        @if (count($menu['submenus']) > 0)
                            <li class="treeview">
                                <a href="#">
                                    <i class="{{ $menu['mnu_icono'] ?: 'fa fa-link' }}"></i>
                                    <span>{{ $menu['mnu_texto'] }}</span>
                                    <span class="pull-right-container"><i
                                            class="fa fa-angle-left pull-right"></i></span>
                                </a>
                                <ul class="treeview-menu">
                                    @foreach ($menu['submenus'] as $sub)
                                        @php
                                            $enlaceSub = (string) ($sub['mnu_enlace'] ?? '');
                                            $urlSub = str_starts_with($enlaceSub, '/')
                                                ? $assetBase . $enlaceSub
                                                : $assetBase .
                                                    "/admin.php?id_usuario={$idUsuarioEnc}&id_perfil={$idPerfil}&id_menu={$sub['id_menu']}&nivel={$sub['mnu_nivel']}";
                                        @endphp
                                        <li>
                                            <a href="{{ $urlSub }}">
                                                <i class="fa fa-circle-o"></i> {{ $sub['mnu_texto'] }}
                                            </a>
                                        </li>
                                    @endforeach
                                </ul>
                            </li>
                        @else
                            @php
                                $enlaceMenu = (string) ($menu['mnu_enlace'] ?? '');
                                $urlMenu = str_starts_with($enlaceMenu, '/')
                                    ? $assetBase . $enlaceMenu
                                    : $assetBase .
                                        "/admin.php?id_usuario={$idUsuarioEnc}&id_perfil={$idPerfil}&id_menu={$menu['id_menu']}&nivel={$menu['mnu_nivel']}";
                            @endphp
                            <li>
                                <a href="{{ $urlMenu }}">
                                    <i class="{{ $menu['mnu_icono'] ?: 'fa fa-link' }}"></i>
                                    <span>{{ $menu['mnu_texto'] }}</span>
                                </a>
                            </li>
                        @endif
                    @endforeach
                </ul>
            </section>
        </aside>

        <!-- Contenido dinámico de cada módulo MVC -->
        <div class="content-wrapper">
            @yield('content')
        </div>

        <footer class="main-footer">
            <strong>{{ date('Y') }} &copy; SIAE Web.</strong> Todos los derechos reservados.
        </footer>

    </div>

    <script src="{{ $assetBase }}/public/bower_components/bootstrap/dist/js/bootstrap.min.js"></script>
    <script src="{{ $assetBase }}/public/assets/template/jquery-ui/jquery-ui.min.js"></script>
    <script src="{{ $assetBase }}/public/dist/js/adminlte.min.js"></script>
    <script src="{{ $assetBase }}/public/assets/plugins/node_modules/sweetalert2/dist/sweetalert2.all.min.js"></script>
    <script src="{{ $assetBase }}/public/assets/datatables/datatables.js"></script>
    <script src="{{ $assetBase }}/public/assets/template/select2/select2.min.js"></script>

    <!-- Persistencia de estado activo del menú lateral AdminLTE 2 -->
    <script>
        $(document).ready(function() {
            // 1. Guardar la URL del enlace clicado en localStorage
            $('.sidebar-menu').on('click', 'a', function() {
                var href = $(this).attr('href');
                if (href && href !== '#' && !href.startsWith('javascript:')) {
                    localStorage.setItem('activeMenuUrl', href);
                }
            });

            // 2. Recuperar y buscar el enlace activo (AQUÍ VA EL BLOQUE)
            var currentPath = window.location.pathname;
            var savedUrl = localStorage.getItem('activeMenuUrl');

            // Búsqueda 1: Por ruta actual exacta
            var $activeLink = $('.sidebar-menu a[href="' + currentPath + '"]');

            // Búsqueda 2: Por URL guardada exacta
            if (!$activeLink.length && savedUrl) {
                $activeLink = $('.sidebar-menu a[href="' + savedUrl + '"]');
            }

            // Búsqueda 3 (Respaldo Legacy): Si termina con la ruta relativa guardada
            if (!$activeLink.length && savedUrl) {
                $activeLink = $('.sidebar-menu a[href$="' + savedUrl + '"]');
            }

            if ($activeLink.length) {
                $('.sidebar-menu .active').removeClass('active menu-open');
                $('.sidebar-menu .treeview-menu').hide();

                $activeLink.first().closest('li').addClass('active');

                $activeLink.first().parents('.treeview').each(function() {
                    $(this).addClass('active menu-open');
                    $(this).children('.treeview-menu').show();
                });
            }

            // 3. Limpiar localStorage al cerrar sesión
            $(document).on('click', '.btn-logout', function() {
                localStorage.removeItem('activeMenuUrl');
            });

            function load_navbar_messages() {
                fetch(`${base_url}/mensajes/navbar`, {
                        method: 'POST',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    })
                    .then(res => res.text())
                    .then(html => {
                        $('#navbar-messages-container').html(html);
                    });
            }

            load_navbar_messages();
            // setInterval(load_navbar_messages, 10000);
        });
    </script>

    @yield('scripts')
</body>

</html>
