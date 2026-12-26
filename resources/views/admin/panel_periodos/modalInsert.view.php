<!-- Modal Nuevo Año Lectivo (admin/panel_periodos/modalInsert.php) -->
<div class="modal fade" id="nuevoPeriodoLectivoModal" tabindex="-1" role="dialog" aria-labelledby="tituloModalLectivo">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form id="form-nuevo-lectivo" method="POST">
                <div class="modal-header bg-primary">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                    <h4 class="modal-title" id="tituloModalLectivo">
                        <i class="fa fa-calendar-plus-o"></i> Nuevo Periodo Lectivo
                    </h4>
                </div>
                <div class="modal-body">
                    <!-- Campo oculto que recibe el subnivel_id desde el filtro principal -->
                    <input type="hidden" name="subnivel_id" id="modal_lectivo_subnivel_id" required>
                    <input type="hidden" name="id_periodo_lectivo" id="modal_lectivo_id">

                    <div class="alert alert-info" style="padding: 8px 12px; margin-bottom: 15px;">
                        <i class="fa fa-info-circle"></i> Subnivel seleccionado:
                        <strong id="modal_lectivo_subnivel_nombre">--</strong>
                    </div>

                    <div class="form-group">
                        <label for="lectivo_oferta_id">Oferta Educativa *</label>
                        <select class="form-control" id="lectivo_oferta_id" name="oferta_educativa_id" required>
                            <option value="">-- Seleccione una Oferta Educativa --</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="lectivo_nombre">Nombre del Año Lectivo *</label>
                        <input type="text" class="form-control" id="lectivo_nombre" name="nombre"
                            placeholder="Ej: 2026 - 2027" required>
                    </div>

                    <div class="row">
                        <div class="col-sm-6">
                            <div class="form-group">
                                <label for="lectivo_fecha_inicio">Fecha de Inicio *</label>
                                <input type="date" class="form-control" id="lectivo_fecha_inicio" name="fecha_inicio"
                                    required>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="form-group">
                                <label for="lectivo_fecha_fin">Fecha de Finalización *</label>
                                <input type="date" class="form-control" id="lectivo_fecha_fin" name="fecha_fin"
                                    required>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="lectivo_estado">Estado Inicial *</label>
                        <select class="form-control" id="lectivo_estado" name="estado" required>
                            <option value="A" selected>Actual (Vigente)</option>
                            <option value="T">Terminado / Cerrado</option>
                        </select>
                    </div>

                    <div class="form-group" style="margin-bottom: 0; background-color: #f9f9f9; padding: 10px 12px; border: 1px solid #e3e3e3; border-radius: 4px;">
                        <div class="checkbox" style="margin: 0;">
                            <label style="font-weight: 600; color: #333;">
                                <input type="checkbox" id="lectivo_insumos_por_asignatura" name="pe_insumos_por_asignatura" value="1">
                                Generar insumos de evaluación independientes por asignatura
                            </label>
                        </div>
                        <small class="text-muted" style="display: block; margin-top: 4px;">
                            Actívelo únicamente para nuevos períodos donde cada asignatura de la malla tendrá sus propios insumos (ej. TAR, LEC).
                        </small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fa fa-save"></i> Guardar Año Lectivo
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
