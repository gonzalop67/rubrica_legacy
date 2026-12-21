@extends('layout.app')

@section('title')
    {{ $title }}
@endsection

@section('content')
    <style>
        #resultado-reporte {
            width: 100%;
            max-height: 500px;
            overflow: auto;
            border: 1px solid #AAA;
            position: relative;
        }

        #resultado-reporte table {
            font-family: Arial, sans-serif;
            font-size: 9pt;
            border-collapse: separate !important;
            border-spacing: 0;
            width: max-content;
        }

        #resultado-reporte th,
        #resultado-reporte td {
            border-right: 1px solid #AAA;
            border-bottom: 1px solid #AAA;
            padding: 6px;
            text-align: center;
            background-color: #FFF;
        }

        #resultado-reporte th {
            background-color: #F2F2F2;
        }

        #resultado-reporte th:first-child,
        #resultado-reporte td:first-child {
            border-left: 1px solid #AAA;
        }

        #resultado-reporte thead {
            position: -webkit-sticky;
            position: sticky !important;
            top: 0 !important;
            z-index: 20;
        }

        #resultado-reporte thead tr th {
            position: relative;
            border-top: 1px solid #AAA;
            background-color: #F2F2F2 !important;
            box-sizing: border-box;
        }

        #resultado-reporte th.col-fija-1,
        #resultado-reporte td.col-fija-1 {
            position: -webkit-sticky;
            position: sticky !important;
            left: 0 !important;
            z-index: 10;
            width: 45px !important;
            min-width: 45px !important;
            max-width: 45px !important;
            box-sizing: border-box;
            padding: 6px 2px !important;
        }

        #resultado-reporte th.col-fija-2,
        #resultado-reporte td.col-fija-2 {
            position: -webkit-sticky;
            position: sticky !important;
            left: 45px !important;
            z-index: 10;
            width: 260px !important;
            min-width: 260px !important;
            max-width: 260px !important;
            box-sizing: border-box;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        #resultado-reporte thead .col-fija-1,
        #resultado-reporte thead .col-fija-2 {
            z-index: 30 !important;
        }
    </style>

    <section class="content-header">
        <h1>
            Reportes
            <small>{{ $title }}</small>
        </h1>
    </section>

    <section class="content">
        <div class="box box-info">
            <div class="box-header with-border">
                <div class="row" style="margin-top: 8px;">
                    <div class="col-md-4">
                        <label for="selector-paralelo">Paralelo:</label>
                        <select id="selector-paralelo" class="form-control fuente9">
                            <option value="">-- Seleccione una opción --</option>
                            @if (!empty($paralelos))
                                @foreach ($paralelos as $p)
                                    <option value="{{ $p['id_paralelo'] }}">
                                        {{ $p['cu_nombre'] }} "{{ $p['pa_nombre'] }}" - {{ $p['es_figura'] }}{{ !empty($p['jo_nombre']) ? ' - ' . $p['jo_nombre'] : '' }}
                                    </option>
                                @endforeach
                            @endif
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label for="selector-asignatura">Asignatura:</label>
                        <select id="selector-asignatura" class="form-control fuente9" disabled>
                            <option value="">-- Seleccione primero un paralelo --</option>
                        </select>
                    </div>

                    <div class="col-md-4" style="padding-top: 25px;">
                        <a id="btn-excel-php" href="#" class="btn btn-success btn-sm" style="display: none;">
                            <i class="fa fa-file-excel-o"></i> Descargar Excel (.xlsx)
                        </a>
                        <span id="lbl-docente" class="text-muted" style="margin-left: 10px; font-weight: bold;"></span>
                    </div>
                </div>
            </div>

            <div class="box-body">
                <div id="img_loader" style="display: none; text-align: center; padding: 15px;">
                    <i class="fa fa-spinner fa-spin fa-2x text-primary"></i>
                    <p>Procesando calificaciones...</p>
                </div>

                <div id="resultado-reporte">
                    <p style="color: #666; text-align: center; padding: 20px;">
                        Seleccione un paralelo y una asignatura para ver las calificaciones.
                    </p>
                </div>
            </div>
        </div>
    </section>
@endsection

@section('scripts')
    <script>
        document.addEventListener("DOMContentLoaded", () => {
            const selParalelo   = document.getElementById("selector-paralelo");
            const selAsignatura = document.getElementById("selector-asignatura");
            const loader        = document.getElementById("img_loader");
            const resultado     = document.getElementById("resultado-reporte");
            const btnExcel      = document.getElementById("btn-excel-php");
            const lblDocente    = document.getElementById("lbl-docente");
            const baseUrl       = "{{ $assetBase }}/reporte-asignaturas";

            selParalelo.addEventListener("change", () => {
                const idParalelo = selParalelo.value;

                selAsignatura.innerHTML = '<option value="">-- Seleccione primero un paralelo --</option>';
                selAsignatura.disabled = true;
                btnExcel.style.display = "none";
                lblDocente.textContent = "";
                resultado.innerHTML = '<p style="color: #666; text-align: center; padding: 20px;">Seleccione un paralelo y una asignatura para ver las calificaciones.</p>';

                if (!idParalelo) return;

                loader.style.display = "block";
                resultado.innerHTML = "";

                fetch(`${baseUrl}/asignaturas`, {
                    method: "POST",
                    headers: { "Content-Type": "application/x-www-form-urlencoded" },
                    body: `id_paralelo=${encodeURIComponent(idParalelo)}`
                })
                .then(res => res.json())
                .then(data => {
                    if (!data.ok) throw new Error(data.mensaje || "Error cargando asignaturas");

                    let opciones = '<option value="">-- Seleccione una asignatura --</option>';
                    data.asignaturas.forEach(asig => {
                        opciones += `<option value="${asig.id_asignatura}" data-docente="${asig.docente}">${asig.as_nombre}</option>`;
                    });

                    selAsignatura.innerHTML = opciones;
                    selAsignatura.disabled = false;
                })
                .catch(err => {
                    console.error(err);
                    Swal.fire('Error', 'No se pudieron cargar las asignaturas del paralelo.', 'error');
                })
                .finally(() => {
                    loader.style.display = "none";
                });
            });

            selAsignatura.addEventListener("change", () => {
                const idParalelo   = selParalelo.value;
                const idAsignatura = selAsignatura.value;
                const optSel       = selAsignatura.options[selAsignatura.selectedIndex];

                if (!idParalelo || !idAsignatura) {
                    btnExcel.style.display = "none";
                    lblDocente.textContent = "";
                    resultado.innerHTML = '<p style="color: #666; text-align: center; padding: 20px;">Seleccione un paralelo y una asignatura para ver las calificaciones.</p>';
                    return;
                }

                lblDocente.textContent = optSel && optSel.dataset.docente ? `Docente: ${optSel.dataset.docente}` : "";
                loader.style.display = "block";
                btnExcel.style.display = "none";
                resultado.innerHTML = "";

                const params = new URLSearchParams();
                params.append('id_paralelo', idParalelo);
                params.append('id_asignatura', idAsignatura);

                fetch(`${baseUrl}/tabla`, {
                    method: "POST",
                    headers: { "Content-Type": "application/x-www-form-urlencoded" },
                    body: params
                })
                .then(res => {
                    if (!res.ok) throw new Error(`Error HTTP ${res.status}`);
                    return res.text();
                })
                .then(htmlTabla => {
                    resultado.innerHTML = htmlTabla;

                    if (resultado.querySelector("table")) {
                        btnExcel.href = `${baseUrl}/excel?id_paralelo=${encodeURIComponent(idParalelo)}&id_asignatura=${encodeURIComponent(idAsignatura)}`;
                        btnExcel.style.display = "inline-block";
                    }
                })
                .catch(err => {
                    console.error(err);
                    resultado.innerHTML = '<p style="color: #dd4b39; text-align: center; padding: 20px;">Error al generar el reporte de la asignatura.</p>';
                })
                .finally(() => {
                    loader.style.display = "none";
                });
            });
        });
    </script>
@endsection
