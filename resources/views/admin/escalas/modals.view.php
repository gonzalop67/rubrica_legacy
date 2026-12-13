<!-- MODAL: CREAR / EDITAR ESCALA (CABECERA) -->
<div class="modal fade" id="modalNuevaEscala" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <form id="formNuevaEscala" class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar">
                    <span aria-hidden="true">&times;</span>
                </button>
                <h4 class="modal-title" id="tituloModalEscala">
                    <i class="fa fa-plus-circle"></i> Nueva Escala de Calificación
                </h4>
            </div>
            <div class="modal-body">
                <div id="erroresCabecera" class="alert alert-danger hide"></div>
                <input type="hidden" id="edit_id_escala" name="id_escala" value="">

                <div class="form-group">
                    <label for="es_nombre">Nombre de la Escala <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="es_nombre" name="es_nombre" placeholder="Ej. Escala General EGB / Bachillerato" required>
                </div>

                <div class="form-group">
                    <label for="subnivel_id">Subnivel Educativo</label>
                    <select class="form-control" id="subnivel_id" name="subnivel_id">
                        <option value="">-- General / Todos los subniveles --</option>
                        @foreach ($subniveles as $sub)
                            <option value="{{ $sub['id'] }}">{{ $sub['nombre'] }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group">
                    <label for="es_tipo">Tipo de Escala <span class="text-danger">*</span></label>
                    <select class="form-control" id="es_tipo" name="es_tipo" required>
                        <option value="CUANTITATIVA">CUANTITATIVA</option>
                        <option value="CUALITATIVA">CUALITATIVA</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary" id="btnGuardarEscala">
                    <i class="fa fa-save"></i> Guardar Escala
                </button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL: CREAR / EDITAR RANGO (DETALLE) -->
<div class="modal fade" id="modalNuevoDetalle" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <form id="formNuevoDetalle" class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar">
                    <span aria-hidden="true">&times;</span>
                </button>
                <h4 class="modal-title" id="tituloModalDetalle">
                    <i class="fa fa-sliders"></i> Agregar Rango de Calificación
                </h4>
            </div>
            <div class="modal-body">
                <div id="erroresDetalle" class="alert alert-danger hide"></div>
                <input type="hidden" id="detalle_id_escala" name="id_escala">
                <input type="hidden" id="edit_id_escala_detalle" name="id_escala_detalle" value="">

                <div class="row">
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="ec_equivalencia">Equivalencia <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" style="text-transform: uppercase;" id="ec_equivalencia" name="ec_equivalencia" placeholder="Ej. DAR, A+" required>
                        </div>
                    </div>
                    <div class="col-md-8">
                        <div class="form-group">
                            <label for="ec_cualitativa">Descripción Cualitativa <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="ec_cualitativa" name="ec_cualitativa" placeholder="Ej. Domina los aprendizajes requeridos" required>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="ec_nota_minima">Nota Mínima <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" min="0" max="10" class="form-control" id="ec_nota_minima" name="ec_nota_minima" placeholder="0.00" required>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="ec_nota_maxima">Nota Máxima <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" min="0" max="10" class="form-control" id="ec_nota_maxima" name="ec_nota_maxima" placeholder="10.00" required>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="ec_orden">Orden</label>
                            <input type="number" min="1" class="form-control" id="ec_orden" name="ec_orden" value="1">
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-8">
                        <div class="form-group">
                            <label for="ec_cuantitativa">Etiqueta Cuantitativa (Opcional)</label>
                            <input type="text" class="form-control" id="ec_cuantitativa" name="ec_cuantitativa" placeholder="Se autogenera si se deja vacío">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="ec_color">Color Distintivo</label>
                            <input type="color" class="form-control" id="ec_color" name="ec_color" value="#00a65a">
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-success" id="btnGuardarDetalle">
                    <i class="fa fa-save"></i> Guardar Rango
                </button>
            </div>
        </form>
    </div>
</div>
