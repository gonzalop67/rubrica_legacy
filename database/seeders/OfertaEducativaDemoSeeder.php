<?php

class OfertaEducativaDemoSeeder
{
    public function run(mysqli $mysqli): int
    {
        // Limpiar si ya existe una oferta demo previa
        $mysqli->query("DELETE FROM sw_ofertas_educativas WHERE slug = 'oferta-educativa-demo'");

        $resOrden = $mysqli->query("SELECT IFNULL(MAX(orden), 0) + 1 AS sig FROM sw_ofertas_educativas")->fetch_assoc();
        $orden = (int) ($resOrden['sig'] ?? 1);

        $stmt = $mysqli->prepare(
            "INSERT INTO sw_ofertas_educativas (nombre, slug, activo, orden, intensivo) 
             VALUES ('EDUCACIÓN SEMIPRESENCIAL DEMO', 'oferta-educativa-demo', 1, ?, 1)"
        );
        $stmt->bind_param('i', $orden);
        $stmt->execute();
        $id = $mysqli->insert_id;
        $stmt->close();

        return $id;
    }
}
