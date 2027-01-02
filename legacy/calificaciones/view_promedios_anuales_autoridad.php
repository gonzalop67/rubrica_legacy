<div class="content-wrapper">
    <div id="reporteParcialesAutoridad" class="col-sm-12">
        <br>
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h4>
                    <?php echo "REPORTE " . $_SESSION['titulo_pagina'] ?>
                </h4>
            </div>
            <div class="panel-body">
                <form id="formulario_periodo" action="php_excel/reporte_anual_autoridad.php" method="post" target="_self">
                    <div class="row" style="margin-top: 4px">
                        <div class="col-sm-2 text-right">
                            <label class="control-label" style="position:relative; top:7px;">Paralelo:</label>
                        </div>
                        <div class="col-sm-10">
                            <select class="form-control fuente9" id="cboParalelos" required>
                                <option value="">Seleccione...</option>
                            </select>
                            <span class="help-desk error" id="mensaje3"></span>
                        </div>
                    </div>
                    <div class="row" style="margin-top: 4px">
                        <div class="col-sm-2">
                            &nbsp;
                        </div>
                        <div id="ver_reporte" class="col-sm-10">
                            <input id="id_paralelo" name="id_paralelo" type="hidden" />
                            <button type="submit" class="btn btn-primary">Ver Reporte</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    $(document).ready(function() {
        cargarParalelos();

        $("#cboParalelos").change(function(e) {
			var id_paralelo = $(this).val();
			document.getElementById("id_paralelo").value = id_paralelo;
			if (id_paralelo == "") 
				$("#ver_reporte").hide();
			else
				$("#ver_reporte").show();
		});
    });

    function cargarParalelos() {
        $.get("scripts/cargar_paralelos_especialidad.php", {},
            function(resultado) {
                if (resultado == false) {
                    alert("Error");
                } else {
                    $("#cboParalelos").append(resultado);
                }
            }
        );
    }
</script>