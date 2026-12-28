<?php

class SubnivelEducacionDemoSeeder
{
    public function run(mysqli $mysqli): int
    {
        // Limpiar si ya existe un subnivel demo previo
        $mysqli->query("DELETE FROM sw_sub_nivel_educacion WHERE slug = 'subnivel-bachillerato-demo'");

        // Tomar un nivel_id válido activo (ej. Bachillerato)
        $resNivel = $mysqli->query("SELECT nivel_id FROM sw_sub_nivel_educacion WHERE deleted_at IS NULL LIMIT 1")->fetch_assoc();
        $nivelId = (int) ($resNivel['nivel_id'] ?? 1);

        $resOrden = $mysqli->query("SELECT IFNULL(MAX(orden), 0) + 1 AS sig FROM sw_sub_nivel_educacion")->fetch_assoc();
        $orden = (int) ($resOrden['sig'] ?? 1);

        $stmt = $mysqli->prepare(
            "INSERT INTO sw_sub_nivel_educacion (nivel_id, nombre, slug, es_bachillerato, orden) 
             VALUES (?, 'BACHILLERATO GENERAL UNIFICADO DEMO', 'subnivel-bachillerato-demo', 1, ?)"
        );
        $stmt->bind_param('ii', $nivelId, $orden);
        $stmt->execute();
        $id = $mysqli->insert_id;
        $stmt->close();

        return $id;
    }
}
