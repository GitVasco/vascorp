<?php

require_once "conexion.php";

class ModeloProduccion
{

  /* 
	* MOSTRAR PRODUCCION
	*/
  static public function mdlMostrarQuincenas($valor)
  {

    if ($valor != null) {

      $stmt = Conexion::conectar()->prepare("SELECT 
                                                            q.id,
                                                            q.ano,
                                                            m.mes,
                                                            q.mes AS nmes,
                                                            q.quincena AS nquincena,
                                                            CASE
                                                            WHEN q.quincena = '1' 
                                                            THEN '1ra Quincena' 
                                                            ELSE '2da Quincena' 
                                                            END AS quincena,
                                                            q.inicio,
                                                            q.fin,
                                                            u.nombre,
                                                            q.fecha_creacion 
                                                        FROM
                                                            quincenasjf q 
                                                            LEFT JOIN usuariosjf u 
                                                            ON q.usuario = u.id 
                                                            LEFT JOIN 
                                                            (SELECT DISTINCT 
                                                                codigo,
                                                                descripcion AS mes 
                                                            FROM
                                                                meses) AS m 
                                                            ON q.mes = m.codigo 
                                                        WHERE q.id = :valor
                                                        AND YEAR(q.fecha_creacion) = YEAR(NOW()) ");

      $stmt->bindParam(":valor", $valor, PDO::PARAM_STR);

      $stmt->execute();

      return $stmt->fetch();
    } else {

      $stmt = Conexion::conectar()->prepare("SELECT 
                                            q.id,
                                            q.ano,
                                            CASE
                                              WHEN q.mes = '1' 
                                              THEN 'Enero' 
                                              WHEN q.mes = '2' 
                                              THEN 'Febrero' 
                                              WHEN q.mes = '3' 
                                              THEN 'Marzo' 
                                              WHEN q.mes = '4' 
                                              THEN 'Abril' 
                                              WHEN q.mes = '5' 
                                              THEN 'Mayo' 
                                              WHEN q.mes = '6' 
                                              THEN 'Junio' 
                                              WHEN q.mes = '7' 
                                              THEN 'Julio' 
                                              WHEN q.mes = '8' 
                                              THEN 'Agosto' 
                                              WHEN q.mes = '9' 
                                              THEN 'Septiembre' 
                                              WHEN q.mes = '10' 
                                              THEN 'Octubre' 
                                              WHEN q.mes = '11' 
                                              THEN 'Noviembre' 
                                              ELSE 'Diciembre' 
                                            END AS mes,
                                            q.mes AS nmes,
                                            q.quincena AS nquincena,
                                            CASE
                                              WHEN q.quincena = '1' 
                                              THEN '1ra Quincena' 
                                              ELSE '2da Quincena' 
                                            END AS quincena,
                                            q.inicio,
                                            q.fin,
                                            u.nombre,
                                            q.fecha_creacion 
                                          FROM
                                            quincenasjf q 
                                            LEFT JOIN usuariosjf u 
                                              ON q.usuario = u.id
                                              where q.ano  = YEAR(NOW()) ");

      $stmt->execute();

      return $stmt->fetchAll();
    }

    $stmt->close();

    $stmt = null;
  }

  /*
	* CREAR QUINCENA
	*/
  static public function mdlCrearQuincenas($datos)
  {

    $stmt = Conexion::conectar()->prepare("INSERT INTO quincenasjf (
                                                ano,
                                                mes,
                                                quincena,
                                                inicio,
                                                fin,
                                                pago_todo,
                                                usuario
                                            ) 
                                            VALUES
                                                (
                                                :ano,
                                                :mes,
                                                :quincena,
                                                :inicio,
                                                :fin,
                                                1,
                                                :usuario
                                                )");

    $stmt->bindParam(":ano", $datos["ano"], PDO::PARAM_STR);
    $stmt->bindParam(":mes", $datos["mes"], PDO::PARAM_STR);
    $stmt->bindParam(":quincena", $datos["quincena"], PDO::PARAM_STR);
    $stmt->bindParam(":inicio", $datos["inicio"], PDO::PARAM_STR);
    $stmt->bindParam(":fin", $datos["fin"], PDO::PARAM_STR);
    $stmt->bindParam(":usuario", $datos["usuario"], PDO::PARAM_STR);

    if ($stmt->execute()) {

      return "ok";
    } else {

      return "error";
    }

    $stmt->close();
    $stmt = null;
  }

  static public function mdlEditarQuincenas($datos)
  {

    $stmt = Conexion::conectar()->prepare("UPDATE 
                                                    quincenasjf 
                                                SET
                                                    ano = :ano,
                                                    mes = :mes,
                                                    quincena = :quincena,
                                                    inicio = :inicio,
                                                    fin = :fin,
                                                    usuario = :usuario 
                                                WHERE id = :id");

    $stmt->bindParam(":id", $datos["id"], PDO::PARAM_INT);
    $stmt->bindParam(":ano", $datos["ano"], PDO::PARAM_STR);
    $stmt->bindParam(":mes", $datos["mes"], PDO::PARAM_STR);
    $stmt->bindParam(":quincena", $datos["quincena"], PDO::PARAM_STR);
    $stmt->bindParam(":inicio", $datos["inicio"], PDO::PARAM_STR);
    $stmt->bindParam(":fin", $datos["fin"], PDO::PARAM_STR);
    $stmt->bindParam(":usuario", $datos["usuario"], PDO::PARAM_STR);

    if ($stmt->execute()) {

      return "ok";
    } else {

      return "error";
    }

    $stmt->close();
    $stmt = null;
  }

  /*
	* Método para la eficiencia por mes
	*/
  static public function mdlMostrarEficiencia($inicio, $fin, $nquincena, $id, $sector)
  {
    if ($sector != "null") {

      if ($nquincena == "1") {

        $sql = "SELECT 
          et.trabajador,
          CONCAT(t.nom_tra,' ', t.ape_pat_tra) AS nom_tra,
          SUM(
            CASE
              WHEN DAY(fecha_terminado) = '1' 
              THEN et.total_tiempo / asi.minutos * 100 
              ELSE 0 
            END
          ) AS d1,
          SUM(
            CASE
              WHEN DAY(fecha_terminado) = '2' 
              THEN et.total_tiempo / asi.minutos * 100 
              ELSE 0 
            END
          ) AS d2,
          SUM(
            CASE
              WHEN DAY(fecha_terminado) = '3' 
              THEN et.total_tiempo / asi.minutos * 100 
              ELSE 0 
            END
          ) AS d3,
          SUM(
            CASE
              WHEN DAY(fecha_terminado) = '4' 
              THEN et.total_tiempo / asi.minutos * 100 
              ELSE 0 
            END
          ) AS d4,
          SUM(
            CASE
              WHEN DAY(fecha_terminado) = '5' 
              THEN et.total_tiempo / asi.minutos * 100 
              ELSE 0 
            END
          ) AS d5,
          SUM(
            CASE
              WHEN DAY(fecha_terminado) = '6' 
              THEN et.total_tiempo / asi.minutos * 100 
              ELSE 0 
            END
          ) AS d6,
          SUM(
            CASE
              WHEN DAY(fecha_terminado) = '7' 
              THEN et.total_tiempo / asi.minutos * 100 
              ELSE 0 
            END
          ) AS d7,
          SUM(
            CASE
              WHEN DAY(fecha_terminado) = '8' 
              THEN et.total_tiempo / asi.minutos * 100 
              ELSE 0 
            END
          ) AS d8,
          SUM(
            CASE
              WHEN DAY(fecha_terminado) = '9' 
              THEN et.total_tiempo / asi.minutos * 100 
              ELSE 0 
            END
          ) AS d9,
          SUM(
            CASE
              WHEN DAY(fecha_terminado) = '10' 
              THEN et.total_tiempo / asi.minutos * 100 
              ELSE 0 
            END
          ) AS d10,
          SUM(
            CASE
              WHEN DAY(fecha_terminado) = '11' 
              THEN et.total_tiempo / asi.minutos * 100 
              ELSE 0 
            END
          ) AS d11,
          SUM(
            CASE
              WHEN DAY(fecha_terminado) = '12' 
              THEN et.total_tiempo / asi.minutos * 100 
              ELSE 0 
            END
          ) AS d12,
          SUM(
            CASE
              WHEN DAY(fecha_terminado) = '13' 
              THEN et.total_tiempo / asi.minutos * 100 
              ELSE 0 
            END
          ) AS d13,
          SUM(
            CASE
              WHEN DAY(fecha_terminado) = '14' 
              THEN et.total_tiempo / asi.minutos * 100 
              ELSE 0 
            END
          ) AS d14,
          SUM(
            CASE
              WHEN DAY(fecha_terminado) = '15' 
              THEN et.total_tiempo / asi.minutos * 100 
              ELSE 0 
            END
          ) AS d15,
          SUM(
            CASE
              WHEN DAY(fecha_terminado) = '16' 
              THEN et.total_tiempo / asi.minutos * 100 
              ELSE 0 
            END
          ) AS d16,
          SUM(
            CASE
              WHEN DAY(fecha_terminado) = '27' 
              THEN et.total_tiempo / asi.minutos * 100 
              ELSE 0 
            END
          ) AS d27,
          SUM(
            CASE
              WHEN DAY(fecha_terminado) = '28' 
              THEN et.total_tiempo / asi.minutos * 100 
              ELSE 0 
            END
          ) AS d28,
          SUM(
            CASE
              WHEN DAY(fecha_terminado) = '29' 
              THEN et.total_tiempo / asi.minutos * 100 
              ELSE 0 
            END
          ) AS d29,
          SUM(
            CASE
              WHEN DAY(fecha_terminado) = '30' 
              THEN et.total_tiempo / asi.minutos * 100 
              ELSE 0 
            END
          ) AS d30,
          SUM(
            CASE
              WHEN DAY(fecha_terminado) = '31' 
              THEN et.total_tiempo / asi.minutos * 100 
              ELSE 0 
            END
          ) AS d31 
        FROM
          entallerjf et 
          LEFT JOIN 
            (SELECT DISTINCT 
                    et.trabajador,
                    DATE(a.fecha) AS fecha,
                    a.minutos 
                  FROM
                    asistenciasjf a 
                    LEFT JOIN entallerjf et 
                      ON a.id_trabajador = et.trabajador 
                      AND DATE(a.fecha) = DATE(et.fecha_terminado) 
                  WHERE et.trabajador IS NOT NULL
                  AND (a.fecha BETWEEN :inicio
                  AND :fin
                  )) AS asi 
            ON et.trabajador = asi.trabajador 
            AND DATE(fecha_terminado) = asi.fecha 
          LEFT JOIN trabajadorjf t 
            ON et.trabajador = t.cod_tra,
          (SELECT 
            inicio,
            fin 
          FROM
            quincenasjf q 
          WHERE q.id = :id) AS q 
        WHERE DATE(et.fecha_terminado) BETWEEN :inicio
          AND :fin
        AND t.sector = '" . $sector . "'
        GROUP BY et.trabajador";

        $stmt = Conexion::conectar()->prepare($sql);

        $stmt->bindParam(":inicio", $inicio, PDO::PARAM_STR);
        $stmt->bindParam(":fin", $fin, PDO::PARAM_STR);
        $stmt->bindParam(":id", $id, PDO::PARAM_STR);

        $stmt->execute();

        return $stmt->fetchAll();
      } else {

        $sql = "SELECT 
          et.trabajador,
          CONCAT(t.nom_tra,' ', t.ape_pat_tra) AS nom_tra,
          SUM(
            CASE
              WHEN DAY(fecha_terminado) = '1' 
              THEN et.total_tiempo / asi.minutos * 100 
              ELSE 0 
            END
          ) AS d1,
          SUM(
            CASE
              WHEN DAY(fecha_terminado) = '12' 
              THEN et.total_tiempo / asi.minutos * 100 
              ELSE 0 
            END
          ) AS d12,
          SUM(
            CASE
              WHEN DAY(fecha_terminado) = '13' 
              THEN et.total_tiempo / asi.minutos * 100 
              ELSE 0 
            END
          ) AS d13,
          SUM(
            CASE
              WHEN DAY(fecha_terminado) = '14' 
              THEN et.total_tiempo / asi.minutos * 100 
              ELSE 0 
            END
          ) AS d14,
          SUM(
            CASE
              WHEN DAY(fecha_terminado) = '15' 
              THEN et.total_tiempo / asi.minutos * 100 
              ELSE 0 
            END
          ) AS d15,
          SUM(
            CASE
              WHEN DAY(fecha_terminado) = '16' 
              THEN et.total_tiempo / asi.minutos * 100 
              ELSE 0 
            END
          ) AS d16,
          SUM(
            CASE
              WHEN DAY(fecha_terminado) = '17' 
              THEN et.total_tiempo / asi.minutos * 100 
              ELSE 0 
            END
          ) AS d17,
          SUM(
            CASE
              WHEN DAY(fecha_terminado) = '18' 
              THEN et.total_tiempo / asi.minutos * 100 
              ELSE 0 
            END
          ) AS d18,
          SUM(
            CASE
              WHEN DAY(fecha_terminado) = '19' 
              THEN et.total_tiempo / asi.minutos * 100 
              ELSE 0 
            END
          ) AS d19,
          SUM(
            CASE
              WHEN DAY(fecha_terminado) = '20' 
              THEN et.total_tiempo / asi.minutos * 100 
              ELSE 0 
            END
          ) AS d20,
          SUM(
            CASE
              WHEN DAY(fecha_terminado) = '21' 
              THEN et.total_tiempo / asi.minutos * 100 
              ELSE 0 
            END
          ) AS d21,
          SUM(
            CASE
              WHEN DAY(fecha_terminado) = '22' 
              THEN et.total_tiempo / asi.minutos * 100 
              ELSE 0 
            END
          ) AS d22,
          SUM(
            CASE
              WHEN DAY(fecha_terminado) = '23' 
              THEN et.total_tiempo / asi.minutos * 100 
              ELSE 0 
            END
          ) AS d23,
          SUM(
            CASE
              WHEN DAY(fecha_terminado) = '24' 
              THEN et.total_tiempo / asi.minutos * 100 
              ELSE 0 
            END
          ) AS d24,
          SUM(
            CASE
              WHEN DAY(fecha_terminado) = '25' 
              THEN et.total_tiempo / asi.minutos * 100 
              ELSE 0 
            END
          ) AS d25,
          SUM(
            CASE
              WHEN DAY(fecha_terminado) = '26' 
              THEN et.total_tiempo / asi.minutos * 100 
              ELSE 0 
            END
          ) AS d26,
          SUM(
            CASE
              WHEN DAY(fecha_terminado) = '27' 
              THEN et.total_tiempo / asi.minutos * 100 
              ELSE 0 
            END
          ) AS d27,
          SUM(
            CASE
              WHEN DAY(fecha_terminado) = '28' 
              THEN et.total_tiempo / asi.minutos * 100 
              ELSE 0 
            END
          ) AS d28,
          SUM(
            CASE
              WHEN DAY(fecha_terminado) = '29' 
              THEN et.total_tiempo / asi.minutos * 100 
              ELSE 0 
            END
          ) AS d29,
          SUM(
            CASE
              WHEN DAY(fecha_terminado) = '30' 
              THEN et.total_tiempo / asi.minutos * 100 
              ELSE 0 
            END
          ) AS d30,
          SUM(
            CASE
              WHEN DAY(fecha_terminado) = '31' 
              THEN et.total_tiempo / asi.minutos * 100 
              ELSE 0 
            END
          ) AS d31 
        FROM
          entallerjf et 
          LEFT JOIN 
            (SELECT DISTINCT 
                    et.trabajador,
                    DATE(a.fecha) AS fecha,
                    a.minutos 
                  FROM
                    asistenciasjf a 
                    LEFT JOIN entallerjf et 
                      ON a.id_trabajador = et.trabajador 
                      AND DATE(a.fecha) = DATE(et.fecha_terminado) 
                  WHERE et.trabajador IS NOT NULL
                  AND (a.fecha BETWEEN :inicio
                  AND :fin
                  )) AS asi 
            ON et.trabajador = asi.trabajador 
            AND DATE(fecha_terminado) = asi.fecha 
          LEFT JOIN trabajadorjf t 
            ON et.trabajador = t.cod_tra,
          (SELECT 
            inicio,
            fin 
          FROM
            quincenasjf q 
          WHERE q.id = :id) AS q 
        WHERE DATE(et.fecha_terminado) BETWEEN :inicio 
          AND :fin 
        AND t.sector = '" . $sector . "'
        GROUP BY et.trabajador";

        $stmt = Conexion::conectar()->prepare($sql);

        $stmt->bindParam(":inicio", $inicio, PDO::PARAM_STR);
        $stmt->bindParam(":fin", $fin, PDO::PARAM_STR);
        $stmt->bindParam(":id", $id, PDO::PARAM_STR);

        $stmt->execute();

        return $stmt->fetchAll();
      }
    } else {

      if ($nquincena == "1") {

        $sql = "SELECT 
          et.trabajador,
          CONCAT(t.nom_tra,' ', t.ape_pat_tra) AS nom_tra,
          SUM(
            CASE
              WHEN DAY(fecha_terminado) = '1' 
              THEN et.total_tiempo / asi.minutos * 100 
              ELSE 0 
            END
          ) AS d1,
          SUM(
            CASE
              WHEN DAY(fecha_terminado) = '2' 
              THEN et.total_tiempo / asi.minutos * 100 
              ELSE 0 
            END
          ) AS d2,
          SUM(
            CASE
              WHEN DAY(fecha_terminado) = '3' 
              THEN et.total_tiempo / asi.minutos * 100 
              ELSE 0 
            END
          ) AS d3,
          SUM(
            CASE
              WHEN DAY(fecha_terminado) = '4' 
              THEN et.total_tiempo / asi.minutos * 100 
              ELSE 0 
            END
          ) AS d4,
          SUM(
            CASE
              WHEN DAY(fecha_terminado) = '5' 
              THEN et.total_tiempo / asi.minutos * 100 
              ELSE 0 
            END
          ) AS d5,
          SUM(
            CASE
              WHEN DAY(fecha_terminado) = '6' 
              THEN et.total_tiempo / asi.minutos * 100 
              ELSE 0 
            END
          ) AS d6,
          SUM(
            CASE
              WHEN DAY(fecha_terminado) = '7' 
              THEN et.total_tiempo / asi.minutos * 100 
              ELSE 0 
            END
          ) AS d7,
          SUM(
            CASE
              WHEN DAY(fecha_terminado) = '8' 
              THEN et.total_tiempo / asi.minutos * 100 
              ELSE 0 
            END
          ) AS d8,
          SUM(
            CASE
              WHEN DAY(fecha_terminado) = '9' 
              THEN et.total_tiempo / asi.minutos * 100 
              ELSE 0 
            END
          ) AS d9,
          SUM(
            CASE
              WHEN DAY(fecha_terminado) = '10' 
              THEN et.total_tiempo / asi.minutos * 100 
              ELSE 0 
            END
          ) AS d10,
          SUM(
            CASE
              WHEN DAY(fecha_terminado) = '11' 
              THEN et.total_tiempo / asi.minutos * 100 
              ELSE 0 
            END
          ) AS d11,
          SUM(
            CASE
              WHEN DAY(fecha_terminado) = '12' 
              THEN et.total_tiempo / asi.minutos * 100 
              ELSE 0 
            END
          ) AS d12,
          SUM(
            CASE
              WHEN DAY(fecha_terminado) = '13' 
              THEN et.total_tiempo / asi.minutos * 100 
              ELSE 0 
            END
          ) AS d13,
          SUM(
            CASE
              WHEN DAY(fecha_terminado) = '14' 
              THEN et.total_tiempo / asi.minutos * 100 
              ELSE 0 
            END
          ) AS d14,
          SUM(
            CASE
              WHEN DAY(fecha_terminado) = '15' 
              THEN et.total_tiempo / asi.minutos * 100 
              ELSE 0 
            END
          ) AS d15,
          SUM(
            CASE
              WHEN DAY(fecha_terminado) = '16' 
              THEN et.total_tiempo / asi.minutos * 100 
              ELSE 0 
            END
          ) AS d16,
          SUM(
            CASE
              WHEN DAY(fecha_terminado) = '27' 
              THEN et.total_tiempo / asi.minutos * 100 
              ELSE 0 
            END
          ) AS d27,
          SUM(
            CASE
              WHEN DAY(fecha_terminado) = '28' 
              THEN et.total_tiempo / asi.minutos * 100 
              ELSE 0 
            END
          ) AS d28,
          SUM(
            CASE
              WHEN DAY(fecha_terminado) = '29' 
              THEN et.total_tiempo / asi.minutos * 100 
              ELSE 0 
            END
          ) AS d29,
          SUM(
            CASE
              WHEN DAY(fecha_terminado) = '30' 
              THEN et.total_tiempo / asi.minutos * 100 
              ELSE 0 
            END
          ) AS d30,
          SUM(
            CASE
              WHEN DAY(fecha_terminado) = '31' 
              THEN et.total_tiempo / asi.minutos * 100 
              ELSE 0 
            END
          ) AS d31 
        FROM
          entallerjf et 
          LEFT JOIN 
            (SELECT DISTINCT 
                    et.trabajador,
                    DATE(a.fecha) AS fecha,
                    a.minutos 
                  FROM
                    asistenciasjf a 
                    LEFT JOIN entallerjf et 
                      ON a.id_trabajador = et.trabajador 
                      AND DATE(a.fecha) = DATE(et.fecha_terminado) 
                  WHERE et.trabajador IS NOT NULL
                  AND (a.fecha BETWEEN :inicio
                  AND :fin
                  )) AS asi 
            ON et.trabajador = asi.trabajador 
            AND DATE(fecha_terminado) = asi.fecha 
          LEFT JOIN trabajadorjf t 
            ON et.trabajador = t.cod_tra,
          (SELECT 
            inicio,
            fin 
          FROM
            quincenasjf q 
          WHERE q.id = :id) AS q 
        WHERE DATE(et.fecha_terminado) BETWEEN :inicio
          AND :fin
        GROUP BY et.trabajador";

        $stmt = Conexion::conectar()->prepare($sql);

        $stmt->bindParam(":inicio", $inicio, PDO::PARAM_STR);
        $stmt->bindParam(":fin", $fin, PDO::PARAM_STR);
        $stmt->bindParam(":id", $id, PDO::PARAM_STR);

        $stmt->execute();

        return $stmt->fetchAll();
      } else {

        $sql = "SELECT 
          et.trabajador,
          CONCAT(t.nom_tra,' ', t.ape_pat_tra) AS nom_tra,
          SUM(
            CASE
              WHEN DAY(fecha_terminado) = '1' 
              THEN et.total_tiempo / asi.minutos * 100 
              ELSE 0 
            END
          ) AS d1,
          SUM(
            CASE
              WHEN DAY(fecha_terminado) = '12' 
              THEN et.total_tiempo / asi.minutos * 100 
              ELSE 0 
            END
          ) AS d12,
          SUM(
            CASE
              WHEN DAY(fecha_terminado) = '13' 
              THEN et.total_tiempo / asi.minutos * 100 
              ELSE 0 
            END
          ) AS d13,
          SUM(
            CASE
              WHEN DAY(fecha_terminado) = '14' 
              THEN et.total_tiempo / asi.minutos * 100 
              ELSE 0 
            END
          ) AS d14,
          SUM(
            CASE
              WHEN DAY(fecha_terminado) = '15' 
              THEN et.total_tiempo / asi.minutos * 100 
              ELSE 0 
            END
          ) AS d15,
          SUM(
            CASE
              WHEN DAY(fecha_terminado) = '16' 
              THEN et.total_tiempo / asi.minutos * 100 
              ELSE 0 
            END
          ) AS d16,
          SUM(
            CASE
              WHEN DAY(fecha_terminado) = '17' 
              THEN et.total_tiempo / asi.minutos * 100 
              ELSE 0 
            END
          ) AS d17,
          SUM(
            CASE
              WHEN DAY(fecha_terminado) = '18' 
              THEN et.total_tiempo / asi.minutos * 100 
              ELSE 0 
            END
          ) AS d18,
          SUM(
            CASE
              WHEN DAY(fecha_terminado) = '19' 
              THEN et.total_tiempo / asi.minutos * 100 
              ELSE 0 
            END
          ) AS d19,
          SUM(
            CASE
              WHEN DAY(fecha_terminado) = '20' 
              THEN et.total_tiempo / asi.minutos * 100 
              ELSE 0 
            END
          ) AS d20,
          SUM(
            CASE
              WHEN DAY(fecha_terminado) = '21' 
              THEN et.total_tiempo / asi.minutos * 100 
              ELSE 0 
            END
          ) AS d21,
          SUM(
            CASE
              WHEN DAY(fecha_terminado) = '22' 
              THEN et.total_tiempo / asi.minutos * 100 
              ELSE 0 
            END
          ) AS d22,
          SUM(
            CASE
              WHEN DAY(fecha_terminado) = '23' 
              THEN et.total_tiempo / asi.minutos * 100 
              ELSE 0 
            END
          ) AS d23,
          SUM(
            CASE
              WHEN DAY(fecha_terminado) = '24' 
              THEN et.total_tiempo / asi.minutos * 100 
              ELSE 0 
            END
          ) AS d24,
          SUM(
            CASE
              WHEN DAY(fecha_terminado) = '25' 
              THEN et.total_tiempo / asi.minutos * 100 
              ELSE 0 
            END
          ) AS d25,
          SUM(
            CASE
              WHEN DAY(fecha_terminado) = '26' 
              THEN et.total_tiempo / asi.minutos * 100 
              ELSE 0 
            END
          ) AS d26,
          SUM(
            CASE
              WHEN DAY(fecha_terminado) = '27' 
              THEN et.total_tiempo / asi.minutos * 100 
              ELSE 0 
            END
          ) AS d27,
          SUM(
            CASE
              WHEN DAY(fecha_terminado) = '28' 
              THEN et.total_tiempo / asi.minutos * 100 
              ELSE 0 
            END
          ) AS d28,
          SUM(
            CASE
              WHEN DAY(fecha_terminado) = '29' 
              THEN et.total_tiempo / asi.minutos * 100 
              ELSE 0 
            END
          ) AS d29,
          SUM(
            CASE
              WHEN DAY(fecha_terminado) = '30' 
              THEN et.total_tiempo / asi.minutos * 100 
              ELSE 0 
            END
          ) AS d30,
          SUM(
            CASE
              WHEN DAY(fecha_terminado) = '31' 
              THEN et.total_tiempo / asi.minutos * 100 
              ELSE 0 
            END
          ) AS d31 
        FROM
          entallerjf et 
          LEFT JOIN 
            (SELECT DISTINCT 
                    et.trabajador,
                    DATE(a.fecha) AS fecha,
                    a.minutos 
                  FROM
                    asistenciasjf a 
                    LEFT JOIN entallerjf et 
                      ON a.id_trabajador = et.trabajador 
                      AND DATE(a.fecha) = DATE(et.fecha_terminado) 
                  WHERE et.trabajador IS NOT NULL
                  AND (a.fecha BETWEEN :inicio
                  AND :fin
                  )) AS asi 
            ON et.trabajador = asi.trabajador 
            AND DATE(fecha_terminado) = asi.fecha 
          LEFT JOIN trabajadorjf t 
            ON et.trabajador = t.cod_tra,
          (SELECT 
            inicio,
            fin 
          FROM
            quincenasjf q 
          WHERE q.id = :id) AS q 
        WHERE DATE(et.fecha_terminado) BETWEEN :inicio 
          AND :fin 
        GROUP BY et.trabajador";

        $stmt = Conexion::conectar()->prepare($sql);

        $stmt->bindParam(":inicio", $inicio, PDO::PARAM_STR);
        $stmt->bindParam(":fin", $fin, PDO::PARAM_STR);
        $stmt->bindParam(":id", $id, PDO::PARAM_STR);

        $stmt->execute();

        return $stmt->fetchAll();
      }
    }

    $stmt = null;
  }

  /*
	* Bonos trusas por monto producido (misma escala en vista /pagos y Excel)
	*/
  static public function mdlCalcularBonoTrusasProduccion($produccion)
  {
    $p = (float) $produccion;
    if ($p >= 631) {
      return 160;
    }
    if ($p >= 581) {
      return 140;
    }
    if ($p >= 566) {
      return 125;
    }
    if ($p >= 500) {
      return 50;
    }
    return 0;
  }

  static public function mdlCalcularRangoTrusasProduccion($produccion)
  {
    $p = (float) $produccion;
    if ($p >= 631) {
      return 'A';
    }
    if ($p >= 581) {
      return 'B';
    }
    if ($p >= 566) {
      return 'C';
    }
    if ($p >= 500) {
      return 'D';
    }
    return '-';
  }

  static private function enriquecerFilasPagosTrusas($filas)
  {
    foreach ($filas as &$row) {
      $prod = round((float) $row['total'], 2);
      $row['total'] = $prod;
      $row['bono'] = self::mdlCalcularBonoTrusasProduccion($prod);
      $row['total_pagar'] = $prod + $row['bono'];
      $row['rango'] = self::mdlCalcularRangoTrusasProduccion($prod);
    }
    unset($row);
    return $filas;
  }

  static private function diasPagosQuincena($nquincena)
  {
    if ($nquincena == "1") {
      return array(27, 28, 29, 30, 31, 1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15, 16);
    }
    return array(12, 13, 14, 15, 16, 17, 18, 19, 20, 21, 22, 23, 24, 25, 26, 27, 28, 29, 30, 31, 1);
  }

  /*
   * $pagoTodo = false → histórico (excluye BRASIER/SEAMLESS salvo 10411-10413)
   * $pagoTodo = true  → paga toda la producción del periodo (sin filtro de tipo)
   */
  static private function sqlFromWherePagosTrusas($sector, $pagoTodo = false)
  {
    $sql = "FROM entallerjf et
              INNER JOIN trabajadorjf t ON et.trabajador = t.cod_tra AND t.cod_tip_tra IN (1, 2)";

    if (!$pagoTodo) {
      $sql .= "
              LEFT JOIN (
                SELECT DISTINCT a.articulo
                FROM articulojf a
                INNER JOIN modelojf m ON a.modelo = m.modelo
                WHERE m.tipo IN ('BRASIER', 'SEAMLESS')
                  AND m.modelo NOT IN ('10411', '10412', '10413')
              ) ex ON ex.articulo = et.articulo";
    }

    $sql .= "
            WHERE et.fecha_terminado >= :inicio
              AND et.fecha_terminado < DATE_ADD(:fin, INTERVAL 1 DAY)";

    if (!$pagoTodo) {
      $sql .= "
              AND ex.articulo IS NULL";
    }

    if ($sector != "null" && $sector !== null && $sector !== '') {
      $sql .= " AND t.sector = '" . addslashes($sector) . "'";
    }

    return $sql;
  }

  static public function mdlObtenerPagoTodoQuincena($id)
  {
    $id = (int) $id;
    if ($id <= 0) {
      return 0;
    }
    try {
      $stmt = Conexion::conectar()->prepare(
        "SELECT IFNULL(pago_todo, 0) AS pago_todo FROM quincenasjf WHERE id = :id LIMIT 1"
      );
      $stmt->bindParam(":id", $id, PDO::PARAM_INT);
      $stmt->execute();
      $row = $stmt->fetch(PDO::FETCH_ASSOC);
      return $row ? (int) $row["pago_todo"] : 0;
    } catch (Exception $e) {
      /* Columna aún no migrada → modo histórico */
      return 0;
    }
  }

  static public function mdlActualizarPagoTodoQuincena($id, $pagoTodo)
  {
    $id = (int) $id;
    $pagoTodo = ((int) $pagoTodo) ? 1 : 0;
    if ($id <= 0) {
      return "error";
    }
    try {
      $stmt = Conexion::conectar()->prepare(
        "UPDATE quincenasjf SET pago_todo = :pago_todo WHERE id = :id"
      );
      $stmt->bindParam(":pago_todo", $pagoTodo, PDO::PARAM_INT);
      $stmt->bindParam(":id", $id, PDO::PARAM_INT);
      if ($stmt->execute()) {
        return "ok";
      }
    } catch (Exception $e) {
      return "error";
    }
    return "error";
  }

  static private function normalizarPagoTodoFlag($pagoTodo)
  {
    return ($pagoTodo === true || $pagoTodo === 1 || $pagoTodo === "1");
  }

  static private function pivotFilasPagosQuincena($filasDia, $nquincena)
  {
    $dias = self::diasPagosQuincena($nquincena);
    $diaSet = array_flip($dias);
    $filasMap = array();

    foreach ($filasDia as $row) {
      $cod = $row['trabajador'];
      if (!isset($filasMap[$cod])) {
        $base = array(
          'trabajador' => $cod,
          'nom_tra' => $row['nom_tra'],
          'total' => 0,
        );
        foreach ($dias as $d) {
          $base['d' . $d] = 0;
        }
        $filasMap[$cod] = $base;
      }

      $dia = (int) $row['dia'];
      $monto = (float) $row['monto'];
      if (isset($diaSet[$dia])) {
        $filasMap[$cod]['d' . $dia] += $monto;
      }
      $filasMap[$cod]['total'] += $monto;
    }

    foreach ($filasMap as $cod => &$fila) {
      $fila['total'] = round($fila['total'], 2);
      /* Mismo criterio que el resumen/detalle Excel: solo trabajadores con total > 0 */
      if ($fila['total'] <= 0) {
        unset($filasMap[$cod]);
      }
    }
    unset($fila);

    return array_values($filasMap);
  }

  /*
	* Método para los pagos por mes
	*/
  static public function mdlMostrarPagos($inicio, $fin, $nquincena, $id, $sector)
  {
    $pagoTodo = self::normalizarPagoTodoFlag(self::mdlObtenerPagoTodoQuincena($id));

    $sql = "SELECT 
              et.trabajador,
              CONCAT(t.nom_tra, ' ', t.ape_pat_tra) AS nom_tra,
              DAY(et.fecha_terminado) AS dia,
              SUM(et.total_precio) AS monto
            " . self::sqlFromWherePagosTrusas($sector, $pagoTodo) . "
            GROUP BY et.trabajador, t.nom_tra, t.ape_pat_tra, DAY(et.fecha_terminado)";

    $stmt = Conexion::conectar()->prepare($sql);
    $stmt->bindParam(":inicio", $inicio, PDO::PARAM_STR);
    $stmt->bindParam(":fin", $fin, PDO::PARAM_STR);
    $stmt->execute();

    $filas = self::pivotFilasPagosQuincena($stmt->fetchAll(PDO::FETCH_ASSOC), $nquincena);

    return self::enriquecerFilasPagosTrusas($filas);
  }

  /*
   * Total S/ de una quincena (misma columna Total de /pagos: solo producción, sin bono).
   * Retorna mapa [cod_tra => total].
   * $pagoTodo: null = resolver por fechas de quincena; true/false fuerza el modo.
   */
  static public function mdlPromedioDiarioPagoQuincena($inicio, $fin, $sector = null, $pagoTodo = null)
  {
    if ($pagoTodo === null) {
      $pagoTodo = self::mdlResolverPagoTodoPorFechas($inicio, $fin);
    } else {
      $pagoTodo = self::normalizarPagoTodoFlag($pagoTodo);
    }

    $sql = "SELECT
              et.trabajador AS cod_tra,
              ROUND(SUM(et.total_precio), 2) AS produccion
            " . self::sqlFromWherePagosTrusas($sector, $pagoTodo) . "
            GROUP BY et.trabajador
            HAVING SUM(et.total_precio) > 0";

    $stmt = Conexion::conectar()->prepare($sql);
    $stmt->bindParam(":inicio", $inicio, PDO::PARAM_STR);
    $stmt->bindParam(":fin", $fin, PDO::PARAM_STR);
    $stmt->execute();

    $map = array();
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
      $cod = (int) $row["cod_tra"];
      $prod = round((float) $row["produccion"], 2);
      if ($cod <= 0 || $prod <= 0) {
        continue;
      }
      $map[$cod] = $prod;
    }

    return $map;
  }

  static public function mdlResolverPagoTodoPorFechas($inicio, $fin)
  {
    try {
      $stmt = Conexion::conectar()->prepare(
        "SELECT IFNULL(pago_todo, 0) AS pago_todo
         FROM quincenasjf
         WHERE inicio = :inicio AND fin = :fin
         ORDER BY id DESC
         LIMIT 1"
      );
      $stmt->bindParam(":inicio", $inicio, PDO::PARAM_STR);
      $stmt->bindParam(":fin", $fin, PDO::PARAM_STR);
      $stmt->execute();
      $row = $stmt->fetch(PDO::FETCH_ASSOC);
      return $row ? self::normalizarPagoTodoFlag($row["pago_todo"]) : false;
    } catch (Exception $e) {
      return false;
    }
  }

  /*
   * Compara modo histórico vs pagar todo (para el modal de diferencia).
   */
  static public function mdlDiferenciaPagosModos($inicio, $fin, $sector = null)
  {
    $mapHist = self::mdlPromedioDiarioPagoQuincena($inicio, $fin, $sector, false);
    $mapTodo = self::mdlPromedioDiarioPagoQuincena($inicio, $fin, $sector, true);

    $nombres = array();
    $cods = array_unique(array_merge(array_keys($mapHist), array_keys($mapTodo)));
    if (count($cods) > 0) {
      $placeholders = implode(",", array_fill(0, count($cods), "?"));
      $stmtN = Conexion::conectar()->prepare(
        "SELECT cod_tra, CONCAT(nom_tra, ' ', ape_pat_tra) AS nom_tra
         FROM trabajadorjf
         WHERE cod_tra IN ($placeholders)"
      );
      foreach (array_values($cods) as $i => $cod) {
        $stmtN->bindValue($i + 1, $cod, PDO::PARAM_INT);
      }
      $stmtN->execute();
      foreach ($stmtN->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $nombres[(int) $r["cod_tra"]] = $r["nom_tra"];
      }
    }

    $trabajadores = array();
    $totalHist = 0;
    $totalTodo = 0;
    $bonoHist = 0;
    $bonoTodo = 0;
    $afectados = 0;

    foreach ($cods as $cod) {
      $h = isset($mapHist[$cod]) ? round((float) $mapHist[$cod], 2) : 0;
      $t = isset($mapTodo[$cod]) ? round((float) $mapTodo[$cod], 2) : 0;
      $delta = round($t - $h, 2);
      $bh = self::mdlCalcularBonoTrusasProduccion($h);
      $bt = self::mdlCalcularBonoTrusasProduccion($t);
      $totalHist += $h;
      $totalTodo += $t;
      $bonoHist += $bh;
      $bonoTodo += $bt;
      if (abs($delta) < 0.005) {
        continue;
      }
      $afectados++;
      $trabajadores[] = array(
        "trabajador" => $cod,
        "nom_tra" => isset($nombres[$cod]) ? $nombres[$cod] : "",
        "historico" => $h,
        "todo" => $t,
        "delta" => $delta,
        "bono_historico" => $bh,
        "bono_todo" => $bt,
      );
    }

    usort($trabajadores, function ($a, $b) {
      if ($a["delta"] == $b["delta"]) {
        return 0;
      }
      return ($a["delta"] < $b["delta"]) ? 1 : -1;
    });

    $detalle = self::mdlDetalleProduccionExcluidaPorTipo($inicio, $fin, $sector);

    return array(
      "resumen" => array(
        "total_historico" => round($totalHist, 2),
        "total_todo" => round($totalTodo, 2),
        "delta" => round($totalTodo - $totalHist, 2),
        "bono_historico" => round($bonoHist, 2),
        "bono_todo" => round($bonoTodo, 2),
        "delta_bono" => round($bonoTodo - $bonoHist, 2),
        "trabajadores_afectados" => $afectados,
        "monto_excluido" => round(self::sumarCampoFilas($detalle, "monto"), 2),
      ),
      "trabajadores" => $trabajadores,
      "detalle_excluido" => $detalle,
    );
  }

  static private function sumarCampoFilas($filas, $campo)
  {
    $sum = 0;
    foreach ($filas as $f) {
      if (isset($f[$campo])) {
        $sum += (float) $f[$campo];
      }
    }
    return $sum;
  }

  /*
   * Producción que el modo histórico deja fuera (BRASIER/SEAMLESS salvo excepciones).
   */
  static public function mdlDetalleProduccionExcluidaPorTipo($inicio, $fin, $sector = null)
  {
    $sql = "SELECT
              et.trabajador,
              CONCAT(t.nom_tra, ' ', t.ape_pat_tra) AS nom_tra,
              IFNULL(m.tipo, '') AS tipo,
              IFNULL(m.modelo, '') AS modelo,
              IFNULL(a.nombre, et.articulo) AS articulo,
              IFNULL(o.nombre, et.cod_operacion) AS operacion,
              ROUND(SUM(et.cantidad), 2) AS cantidad,
              ROUND(SUM(et.total_precio), 2) AS monto
            FROM entallerjf et
              INNER JOIN trabajadorjf t ON et.trabajador = t.cod_tra AND t.cod_tip_tra IN (1, 2)
              INNER JOIN articulojf a ON a.articulo = et.articulo
              INNER JOIN modelojf m ON a.modelo = m.modelo
                AND m.tipo IN ('BRASIER', 'SEAMLESS')
                AND m.modelo NOT IN ('10411', '10412', '10413')
              LEFT JOIN operacionesjf o ON o.codigo = et.cod_operacion
            WHERE et.fecha_terminado >= :inicio
              AND et.fecha_terminado < DATE_ADD(:fin, INTERVAL 1 DAY)
              AND IFNULL(et.total_precio, 0) <> 0";

    if ($sector != "null" && $sector !== null && $sector !== '') {
      $sql .= " AND t.sector = '" . addslashes($sector) . "'";
    }

    $sql .= "
            GROUP BY et.trabajador, t.nom_tra, t.ape_pat_tra, m.tipo, m.modelo, a.nombre, et.articulo, o.nombre, et.cod_operacion
            HAVING SUM(et.total_precio) <> 0
            ORDER BY monto DESC, et.trabajador";

    $stmt = Conexion::conectar()->prepare($sql);
    $stmt->bindParam(":inicio", $inicio, PDO::PARAM_STR);
    $stmt->bindParam(":fin", $fin, PDO::PARAM_STR);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }

  /* 
	* BORRAR QUINCENA
	*/
  static public function mdlEliminarQuincena($id)
  {

    $stmt = Conexion::conectar()->prepare("DELETE FROM quincenasjf WHERE id = :id ");

    $stmt->bindParam(":id", $id, PDO::PARAM_STR);

    if ($stmt->execute()) {

      return "ok";
    } else {

      return "error";
    }

    $stmt->close();

    $stmt = null;
  }

  /* 
	* ACTUALIZAR QUINCENA
	*/
  static public function mdlActualizarPrecioTiempo($inicio, $fin)
  {

    $stmt = Conexion::conectar()->prepare("UPDATE 
    entallerjf e 
    LEFT JOIN articulojf a 
      ON e.articulo = a.articulo 
    LEFT JOIN operaciones_detallejf od 
      ON e.cod_operacion = od.cod_operacion 
      AND a.modelo = od.modelo SET e.total_precio = (e.cantidad / 12) * precio_doc 
  WHERE DATE(e.fecha_terminado) BETWEEN :inicio
    AND :fin ");

    $stmt->bindParam(":inicio", $inicio, PDO::PARAM_STR);
    $stmt->bindParam(":fin", $fin, PDO::PARAM_STR);

    if ($stmt->execute()) {

      return "ok";
    } else {

      return "error";
    }

    $stmt->close();

    $stmt = null;
  }


  /* 
	* MOSTRAR PRODUCCION
	*/
  static public function mdlMostrarAvances($inicio, $fin)
  {

    $stmt = Conexion::conectar()->prepare("SELECT 
    a.id_trabajador,
    CONCAT(t.nom_tra, ' ', t.ape_pat_tra) AS nombre,
    FORMAT(ROUND(et.produccion, 2), 2) AS produccion,
    FORMAT(ROUND(et.sueldo_quincena, 2), 2) AS sueldo,
    FORMAT(ROUND(et.diferencia, 2), 2) AS diferencia,
    FORMAT(ROUND(et.incentivo, 2), 2) AS incentivo,
    FORMAT(
      CASE
        WHEN et.produccion > et.sueldo_quincena 
        THEN ROUND(et.produccion + et.incentivo, 2) 
        ELSE ROUND(et.sueldo_quincena, 2) 
      END,
      2
    ) AS total 
  FROM
    asistenciasjf a 
    LEFT JOIN 
      (SELECT 
        et.trabajador,
        SUM(total_precio) AS produccion,
        (t.sueldo_total / 2) AS sueldo_quincena,
        CASE
          WHEN SUM(total_precio) >= 600 
          THEN 'A' 
          WHEN SUM(total_precio) >= 550 
          AND SUM(total_precio) < 600 
          THEN 'B' 
          WHEN SUM(total_precio) >= 501 
          AND SUM(total_precio) < 550 
          THEN 'C' 
          WHEN SUM(total_precio) >= 475 
          AND SUM(total_precio) <= 500 
          THEN 'D' 
          WHEN SUM(total_precio) >= 450 
          AND SUM(total_precio) < 475 
          THEN 'E' 
          WHEN SUM(total_precio) >= 0 
          AND SUM(total_precio) < 450 
          THEN 'F' 
        END AS categoria,
        CASE
          WHEN SUM(total_precio) > (t.sueldo_total / 2) 
          THEN 0 
          WHEN SUM(total_precio) < (t.sueldo_total / 2) 
          THEN ROUND(
            SUM(total_precio) - (t.sueldo_total / 2),
            2
          ) 
        END AS diferencia,
        CASE
          WHEN SUM(total_precio) > (t.sueldo_total / 2) 
          AND (SUM(total_precio) >= 600) 
          THEN 110 
          WHEN SUM(total_precio) > (t.sueldo_total / 2) 
          AND (
            SUM(total_precio) >= 550 
            AND SUM(total_precio) < 600
          ) 
          THEN 110 
          WHEN SUM(total_precio) > (t.sueldo_total / 2) 
          AND (
            SUM(total_precio) >= 500 
            AND SUM(total_precio) < 550
          ) 
          THEN 100 
          WHEN SUM(total_precio) > (t.sueldo_total / 2) 
          AND (
            SUM(total_precio) >= 475 
            AND SUM(total_precio) < 500
          ) 
          THEN 85 
          WHEN SUM(total_precio) > (t.sueldo_total / 2) 
          AND (
            SUM(total_precio) >= 450 
            AND SUM(total_precio) < 475
          ) 
          THEN 70 
          WHEN SUM(total_precio) > (t.sueldo_total / 2) 
          AND (
            SUM(total_precio) >= 0 
            AND SUM(total_precio) < 450
          ) 
          THEN 55 
          ELSE 0 
        END AS incentivo 
      FROM
        entallerjf et 
        LEFT JOIN trabajadorjf t 
          ON et.trabajador = t.cod_tra 
        LEFT JOIN articulojf a 
          ON et.articulo = a.articulo 
        LEFT JOIN modelojf m 
          ON a.modelo = m.modelo 
      WHERE (
          DATE(et.fecha_terminado) BETWEEN '" . $inicio . "' 
      AND '" . $fin . "'
        ) 
        AND (m.tipo NOT IN ('BRASIER','SEAMLESS') OR m.modelo IN ('10411', '10412', '10413')) 
      GROUP BY et.trabajador) AS et 
      ON a.id_trabajador = et.trabajador 
    LEFT JOIN trabajadorjf t 
      ON a.id_trabajador = t.cod_tra 
    LEFT JOIN tipo_trabajadorjf tt 
      ON t.cod_tip_tra = tt.cod_tip_tra 
  WHERE (
      DATE(a.fecha) BETWEEN '" . $inicio . "' 
      AND '" . $fin . "'
    ) 
    AND tt.cod_tip_tra = '1' 
    AND et.produccion > 0 
    AND a.estado = 'asistio' 
  GROUP BY a.id_trabajador 
  ORDER BY 
    CASE
      WHEN et.produccion > et.sueldo_quincena 
      THEN ROUND(et.produccion + et.incentivo, 2) 
      ELSE ROUND(et.sueldo_quincena, 2) 
    END DESC");


    $stmt->execute();

    return $stmt->fetchAll();


    $stmt->close();

    $stmt = null;
  }

  /* 
	* MOSTRAR PRODUCCION
	*/
  static public function mdlMostrarTrabTaller($taller)
  {

    $stmt = Conexion::conectar()->prepare("SELECT 
              t.cod_tra,
              CONCAT(
                t.nom_tra,
                ' ',
                ape_pat_tra,
                ' ',
                ape_mat_tra
              ) AS trabajador,
              t.configuracion,
              t.usuario 
            FROM
              trabajadorjf t 
            WHERE t.sector = :taller
              AND t.estado = 'Activo'");

    $stmt->bindParam(":taller", $taller, PDO::PARAM_STR);

    $stmt->execute();

    return $stmt->fetchAll();

    $stmt->close();

    $stmt = null;
  }

  /* 
	* MOSTRAR PRODUCCION
	*/
  static public function mdlTablaEficienciaGlobal($taller)
  {

    if ($taller == "null") {

      $stmt = Conexion::conectar()->prepare("SELECT 
                                        t.sector,
                                        t.cod_tra,
                                        CONCAT(t.nom_tra, ' ', t.ape_pat_tra) AS nom_tra,
                                        SUM(
                                            CASE
                                            WHEN q.id = '27' 
                                            THEN q.total_tiempo / q.minutos 
                                            ELSE 0 
                                            END
                                        ) AS q27,
                                        SUM(
                                            CASE
                                            WHEN q.id = '28' 
                                            THEN q.total_tiempo / q.minutos 
                                            ELSE 0 
                                            END
                                        ) AS q28,
                                        SUM(
                                            CASE
                                            WHEN q.id = '29' 
                                            THEN q.total_tiempo / q.minutos 
                                            ELSE 0 
                                            END
                                        ) AS q29,
                                        SUM(
                                            CASE
                                            WHEN q.id = '30' 
                                            THEN q.total_tiempo / q.minutos 
                                            ELSE 0 
                                            END
                                        ) AS q30,
                                        SUM(
                                            CASE
                                            WHEN q.id = '31' 
                                            THEN q.total_tiempo / q.minutos 
                                            ELSE 0 
                                            END
                                        ) AS q31,
                                        SUM(
                                            CASE
                                            WHEN q.id = '32' 
                                            THEN q.total_tiempo / q.minutos 
                                            ELSE 0 
                                            END
                                        ) AS q32,
                                        SUM(
                                            CASE
                                            WHEN q.id = '33' 
                                            THEN q.total_tiempo / q.minutos 
                                            ELSE 0 
                                            END
                                        ) AS q33,
                                        SUM(
                                            CASE
                                            WHEN q.id = '34' 
                                            THEN q.total_tiempo / q.minutos 
                                            ELSE 0 
                                            END
                                        ) AS q34,
                                        SUM(
                                            CASE
                                            WHEN q.id = '35' 
                                            THEN q.total_tiempo / q.minutos 
                                            ELSE 0 
                                            END
                                        ) AS q35,
                                        SUM(
                                            CASE
                                            WHEN q.id = '36' 
                                            THEN q.total_tiempo / q.minutos 
                                            ELSE 0 
                                            END
                                        ) AS q36,
                                        SUM(
                                            CASE
                                            WHEN q.id = '37' 
                                            THEN q.total_tiempo / q.minutos 
                                            ELSE 0 
                                            END
                                        ) AS q37,
                                        SUM(
                                            CASE
                                            WHEN q.id = '38' 
                                            THEN q.total_tiempo / q.minutos 
                                            ELSE 0 
                                            END
                                        ) AS q38,
                                        SUM(
                                            CASE
                                            WHEN q.id = '39' 
                                            THEN q.total_tiempo / q.minutos 
                                            ELSE 0 
                                            END
                                        ) AS q39,
                                        SUM(
                                            CASE
                                            WHEN q.id = '40' 
                                            THEN q.total_tiempo / q.minutos 
                                            ELSE 0 
                                            END
                                        ) AS q40,
                                        SUM(
                                            CASE
                                            WHEN q.id = '41' 
                                            THEN q.total_tiempo / q.minutos 
                                            ELSE 0 
                                            END
                                        ) AS q41,
                                        SUM(
                                            CASE
                                            WHEN q.id = '42' 
                                            THEN q.total_tiempo / q.minutos 
                                            ELSE 0 
                                            END
                                        ) AS q42,
                                        SUM(
                                            CASE
                                            WHEN q.id = '43' 
                                            THEN q.total_tiempo / q.minutos 
                                            ELSE 0 
                                            END
                                        ) AS q43,
                                        SUM(
                                            CASE
                                            WHEN q.id = '44' 
                                            THEN q.total_tiempo / q.minutos 
                                            ELSE 0 
                                            END
                                        ) AS q44,
                                        SUM(
                                            CASE
                                            WHEN q.id = '45' 
                                            THEN q.total_tiempo / q.minutos 
                                            ELSE 0 
                                            END
                                        ) AS q45,
                                        SUM(
                                            CASE
                                            WHEN q.id = '46' 
                                            THEN q.total_tiempo / q.minutos 
                                            ELSE 0 
                                            END
                                        ) AS q46,
                                        SUM(
                                            CASE
                                            WHEN q.id = '47' 
                                            THEN q.total_tiempo / q.minutos 
                                            ELSE 0 
                                            END
                                        ) AS q47,
                                        SUM(
                                            CASE
                                            WHEN q.id = '38' 
                                            THEN q.total_tiempo / q.minutos 
                                            ELSE 0 
                                            END
                                        ) AS q38,
                                        SUM(
                                            CASE
                                            WHEN q.id = '48' 
                                            THEN q.total_tiempo / q.minutos 
                                            ELSE 0 
                                            END
                                        ) AS q48,
                                        SUM(
                                            CASE
                                            WHEN q.id = '49' 
                                            THEN q.total_tiempo / q.minutos 
                                            ELSE 0 
                                            END
                                        ) AS q49,
                                        SUM(
                                            CASE
                                            WHEN q.id = '50' 
                                            THEN q.total_tiempo / q.minutos 
                                            ELSE 0 
                                            END
                                        ) AS q50 
                                        FROM
                                        trabajadorjf t 
                                        LEFT JOIN 
                                            (SELECT 
                                            q.id,
                                            e.trabajador,
                                            SUM(e.total_tiempo) AS total_tiempo,
                                            a.minutos 
                                            FROM
                                            entallerjf e 
                                            LEFT JOIN quincenasjf q 
                                                ON DATE(e.fecha_terminado) BETWEEN q.inicio 
                                                AND q.fin 
                                            LEFT JOIN 
                                                (SELECT 
                                                q.id,
                                                a.id_trabajador,
                                                SUM(a.minutos) AS minutos 
                                                FROM
                                                asistenciasjf a 
                                                LEFT JOIN quincenasjf q 
                                                    ON DATE(a.fecha) BETWEEN q.inicio 
                                                    AND q.fin 
                                                WHERE q.id IN (
                                                    '27',
                                                    '28',
                                                    '29',
                                                    '30',
                                                    '31',
                                                    '32',
                                                    '33',
                                                    '34',
                                                    '35',
                                                    '36',
                                                    '37',
                                                    '38',
                                                    '39',
                                                    '40',
                                                    '41',
                                                    '42',
                                                    '43',
                                                    '44',
                                                    '45',
                                                    '46',
                                                    '47',
                                                    '48',
                                                    '49',
                                                    '50'
                                                ) 
                                                GROUP BY q.id,
                                                a.id_trabajador) AS a 
                                                ON q.id = a.id 
                                                AND e.trabajador = a.id_trabajador 
                                            WHERE e.estado = 3 
                                            AND q.id IN (
                                                '27',
                                                '28',
                                                '29',
                                                '30',
                                                '31',
                                                '32',
                                                '33',
                                                '34',
                                                '35',
                                                '36',
                                                '37',
                                                '38',
                                                '39',
                                                '40',
                                                '41',
                                                '42',
                                                '43',
                                                '44',
                                                '45',
                                                '46',
                                                '47',
                                                '48',
                                                '49',
                                                '50'
                                            ) 
                                            GROUP BY q.id,
                                            e.trabajador) AS q 
                                            ON t.cod_tra = q.trabajador 
                                        WHERE t.estado = 'activo' 
                                        AND t.cod_tra NOT IN ('24', '79') 
                                        GROUP BY q.trabajador");

      $stmt->execute();

      return $stmt->fetchAll();
    } else {

      $stmt = Conexion::conectar()->prepare("SELECT 
      t.sector,
      t.cod_tra,
      CONCAT(t.nom_tra, ' ', t.ape_pat_tra) AS nom_tra,
      SUM(
          CASE
          WHEN q.id = '27' 
          THEN q.total_tiempo / q.minutos 
          ELSE 0 
          END
      ) AS q27,
      SUM(
          CASE
          WHEN q.id = '28' 
          THEN q.total_tiempo / q.minutos 
          ELSE 0 
          END
      ) AS q28,
      SUM(
          CASE
          WHEN q.id = '29' 
          THEN q.total_tiempo / q.minutos 
          ELSE 0 
          END
      ) AS q29,
      SUM(
          CASE
          WHEN q.id = '30' 
          THEN q.total_tiempo / q.minutos 
          ELSE 0 
          END
      ) AS q30,
      SUM(
          CASE
          WHEN q.id = '31' 
          THEN q.total_tiempo / q.minutos 
          ELSE 0 
          END
      ) AS q31,
      SUM(
          CASE
          WHEN q.id = '32' 
          THEN q.total_tiempo / q.minutos 
          ELSE 0 
          END
      ) AS q32,
      SUM(
          CASE
          WHEN q.id = '33' 
          THEN q.total_tiempo / q.minutos 
          ELSE 0 
          END
      ) AS q33,
      SUM(
          CASE
          WHEN q.id = '34' 
          THEN q.total_tiempo / q.minutos 
          ELSE 0 
          END
      ) AS q34,
      SUM(
          CASE
          WHEN q.id = '35' 
          THEN q.total_tiempo / q.minutos 
          ELSE 0 
          END
      ) AS q35,
      SUM(
          CASE
          WHEN q.id = '36' 
          THEN q.total_tiempo / q.minutos 
          ELSE 0 
          END
      ) AS q36,
      SUM(
          CASE
          WHEN q.id = '37' 
          THEN q.total_tiempo / q.minutos 
          ELSE 0 
          END
      ) AS q37,
      SUM(
          CASE
          WHEN q.id = '38' 
          THEN q.total_tiempo / q.minutos 
          ELSE 0 
          END
      ) AS q38,
      SUM(
          CASE
          WHEN q.id = '39' 
          THEN q.total_tiempo / q.minutos 
          ELSE 0 
          END
      ) AS q39,
      SUM(
          CASE
          WHEN q.id = '40' 
          THEN q.total_tiempo / q.minutos 
          ELSE 0 
          END
      ) AS q40,
      SUM(
          CASE
          WHEN q.id = '41' 
          THEN q.total_tiempo / q.minutos 
          ELSE 0 
          END
      ) AS q41,
      SUM(
          CASE
          WHEN q.id = '42' 
          THEN q.total_tiempo / q.minutos 
          ELSE 0 
          END
      ) AS q42,
      SUM(
          CASE
          WHEN q.id = '43' 
          THEN q.total_tiempo / q.minutos 
          ELSE 0 
          END
      ) AS q43,
      SUM(
          CASE
          WHEN q.id = '44' 
          THEN q.total_tiempo / q.minutos 
          ELSE 0 
          END
      ) AS q44,
      SUM(
          CASE
          WHEN q.id = '45' 
          THEN q.total_tiempo / q.minutos 
          ELSE 0 
          END
      ) AS q45,
      SUM(
          CASE
          WHEN q.id = '46' 
          THEN q.total_tiempo / q.minutos 
          ELSE 0 
          END
      ) AS q46,
      SUM(
          CASE
          WHEN q.id = '47' 
          THEN q.total_tiempo / q.minutos 
          ELSE 0 
          END
      ) AS q47,
      SUM(
          CASE
          WHEN q.id = '38' 
          THEN q.total_tiempo / q.minutos 
          ELSE 0 
          END
      ) AS q38,
      SUM(
          CASE
          WHEN q.id = '48' 
          THEN q.total_tiempo / q.minutos 
          ELSE 0 
          END
      ) AS q48,
      SUM(
          CASE
          WHEN q.id = '49' 
          THEN q.total_tiempo / q.minutos 
          ELSE 0 
          END
      ) AS q49,
      SUM(
          CASE
          WHEN q.id = '50' 
          THEN q.total_tiempo / q.minutos 
          ELSE 0 
          END
      ) AS q50 
      FROM
      trabajadorjf t 
      LEFT JOIN 
          (SELECT 
          q.id,
          e.trabajador,
          SUM(e.total_tiempo) AS total_tiempo,
          a.minutos 
          FROM
          entallerjf e 
          LEFT JOIN quincenasjf q 
              ON DATE(e.fecha_terminado) BETWEEN q.inicio 
              AND q.fin 
          LEFT JOIN 
              (SELECT 
              q.id,
              a.id_trabajador,
              SUM(a.minutos) AS minutos 
              FROM
              asistenciasjf a 
              LEFT JOIN quincenasjf q 
                  ON DATE(a.fecha) BETWEEN q.inicio 
                  AND q.fin 
              WHERE q.id IN (
                  '27',
                  '28',
                  '29',
                  '30',
                  '31',
                  '32',
                  '33',
                  '34',
                  '35',
                  '36',
                  '37',
                  '38',
                  '39',
                  '40',
                  '41',
                  '42',
                  '43',
                  '44',
                  '45',
                  '46',
                  '47',
                  '48',
                  '49',
                  '50'
              ) 
              GROUP BY q.id,
              a.id_trabajador) AS a 
              ON q.id = a.id 
              AND e.trabajador = a.id_trabajador 
          WHERE e.estado = 3 
          AND q.id IN (
              '27',
              '28',
              '29',
              '30',
              '31',
              '32',
              '33',
              '34',
              '35',
              '36',
              '37',
              '38',
              '39',
              '40',
              '41',
              '42',
              '43',
              '44',
              '45',
              '46',
              '47',
              '48',
              '49',
              '50'
          ) 
          GROUP BY q.id,
          e.trabajador) AS q 
          ON t.cod_tra = q.trabajador 
      WHERE t.estado = 'activo' 
      AND t.cod_tra NOT IN ('24', '79') 
      AND t.sector = :taller
      GROUP BY q.trabajador");

      $stmt->bindParam(":taller", $taller, PDO::PARAM_STR);

      $stmt->execute();

      return $stmt->fetchAll();
    }

    $stmt->close();

    $stmt = null;
  }

  static public function mdlVerIngresos($documento, $articulo, $idcierre = null)
  {

    $sql = "SELECT *
            FROM movimientosjf_2026
            WHERE documento = :documento
              AND articulo = :articulo";

    if ($idcierre !== null && $idcierre !== '') {
      $sql .= " AND idcierre = :idcierre";
    }

    $sql .= " LIMIT 1";

    $stmt = Conexion::conectar()->prepare($sql);
    $stmt->bindParam(":documento", $documento, PDO::PARAM_STR);
    $stmt->bindParam(":articulo", $articulo, PDO::PARAM_STR);

    if ($idcierre !== null && $idcierre !== '') {
      $idcierreInt = (int) $idcierre;
      $stmt->bindParam(":idcierre", $idcierreInt, PDO::PARAM_INT);
    }

    $stmt->execute();

    return $stmt->fetch();
  }

  // traemos los datos de los articulos segun el tipo de prehormado
  static public function mdlMostrarArticulosBrasier()
  {

    $stmt = Conexion::conectar()->prepare("SELECT
                    a.articulo ,
                    a.marca ,
                    a.modelo ,
                    a.nombre ,
                    a.cod_color ,
                    a.color ,
                    a.cod_talla ,
                    a.talla 
                FROM
                    articulojf a
                WHERE
                    a.estado = 'Activo'
                    and a.linea = 'Brasier'");



    $stmt->execute();

    return $stmt->fetchAll();

    $stmt = null;
  }

  static public function mdlCrearPrehormado($datos)
  {

    $stmt = Conexion::conectar()->prepare("INSERT INTO 
                prehormado
                (tipo, 
                fecha_registro, 
                articulo, 
                cantidad, 
                usureg,
                fecreg,
                pcreg) 
                VALUES 
                (:tipo, 
                :fecha_registro, 
                :articulo, 
                :cantidad, 
                :usureg,
                :fecreg,
                :pcreg)");

    $stmt->bindParam(":tipo", $datos["tipo"], PDO::PARAM_STR);
    $stmt->bindParam(":fecha_registro", $datos["fecha_registro"], PDO::PARAM_STR);
    $stmt->bindParam(":articulo", $datos["articulo"], PDO::PARAM_STR);
    $stmt->bindParam(":cantidad", $datos["cantidad"], PDO::PARAM_STR);
    $stmt->bindParam(":usureg", $datos["usureg"], PDO::PARAM_STR);
    $stmt->bindParam(":fecreg", $datos["fecreg"], PDO::PARAM_STR);
    $stmt->bindParam(":pcreg", $datos["pcreg"], PDO::PARAM_STR);

    if ($stmt->execute()) {

      return "ok";
    } else {

      return $stmt;
    }

    $stmt = null;
  }

  public static function mdlCrearPrehormadoMasivo($lista)
  {
    if (empty($lista)) return "vacio";

    $pdo = null;
    $stmt = null;
    try {
      $pdo = Conexion::conectar();
      $pdo->beginTransaction();

      $sql = "INSERT INTO prehormado
                (tipo, fecha_registro, articulo, cantidad, usureg, fecreg, pcreg)
                VALUES
                (:tipo, :fecha_registro, :articulo, :cantidad, :usureg, :fecreg, :pcreg)";
      $stmt = $pdo->prepare($sql);

      foreach ($lista as $datos) {
        $stmt->bindValue(":tipo",           $datos["tipo"],           PDO::PARAM_STR);
        $stmt->bindValue(":fecha_registro", $datos["fecha_registro"], PDO::PARAM_STR);
        $stmt->bindValue(":articulo",       $datos["articulo"],       PDO::PARAM_STR);
        $stmt->bindValue(":cantidad",       (int)$datos["cantidad"],  PDO::PARAM_INT);
        $stmt->bindValue(":usureg",         $datos["usureg"],         PDO::PARAM_STR);
        $stmt->bindValue(":fecreg",         $datos["fecreg"],         PDO::PARAM_STR);
        $stmt->bindValue(":pcreg",          $datos["pcreg"],          PDO::PARAM_STR);

        if (!$stmt->execute()) {
          $pdo->rollBack();
          $stmt = null;
          $pdo = null;
          return "error";
        }
      }

      $pdo->commit();
      $stmt = null;
      $pdo = null;
      return "ok";
    } catch (Exception $e) {
      if ($pdo && $pdo->inTransaction()) {
        $pdo->rollBack();
      }
      $stmt = null;
      $pdo = null;
      return "error";
    }
  }


  static public function mdlMostrarPrehormados()
  {

    $stmt = Conexion::conectar()->prepare("SELECT
                    p.id,
                    p.tipo,
                    a.articulo,
                    concat(a.modelo, ' - ', a.nombre) as producto,
                    a.color,
                    a.talla,
                    p.cantidad,
                    p.fecha_registro
                from
                    prehormado p
                join articulojf a on
                    p.articulo = a.articulo
                where
                    p.tipo = 'producto'
                union all
                select
                    p.id,
                    p.tipo,
                    p1.codpro,
                    concat(p1.codpro, ' - ', p1.codfab, ' - ', p1.despro) as producto,
                    p1.color,
                    p1.talla,
                    p.cantidad,
                    p.fecha_registro
                from
                    prehormado p
                left join (
                    select
                        distinct 
                            pro.codpro,
                            pro.codfab,
                            pro.despro,
                            pro.CodAlm01 as stock,
                            TbUnd.Des_Corta as unidad,
                            pro.colpro,
                            TbCol.Des_Larga as color,
                            pro.talpro,
                            TbTal.Des_larga as talla,
                            pro.cuadro,
                            (
                        select 
                                despro
                        from
                                producto
                        where
                            codpro = pro.cuadro) as cuadro_nom,
                            pro.usureg,
                            left(pro.fampro,
                        3) as fam
                    from
                            Producto pro
                    inner join Tabla_M_Detalle as TbUnd 
                            on
                        pro.UndPro = TbUnd.Cod_Argumento
                        and (TbUnd.Cod_Tabla = 'TUND')
                    inner join Tabla_M_Detalle as TbCol 
                            on
                        pro.ColPro = TbCol.Cod_Argumento
                            and (TbCol.Cod_Tabla = 'TCOL')
                        inner join Tabla_M_Detalle as TbTal 
                            on
                            pro.TalPro = TbTal.Cod_Argumento
                                and (TbTal.Cod_Tabla = 'TTAL')
                            where
                                pro.estpro = '1'
                                and left(pro.fampro,
                                3) = 'cop'
                            order by
                                pro.codfab asc) as p1
                    on
                    p.articulo = p1.codpro
                where
                    p.tipo <> 'producto'
                order by
                    fecha_registro desc,
                    tipo,
                    articulo");

    $stmt->execute();

    return $stmt->fetchAll();

    $stmt = null;
  }

  static public function verPrehormado($id)
  {
    $stmt = Conexion::conectar()->prepare("SELECT * FROM prehormado p WHERE p.id=$id");

    $stmt->execute();

    return $stmt->fetch();

    $stmt = null;
  }

  static public function mdlEditarPrehormado($datos)
  {
    $stmt = Conexion::conectar()->prepare("UPDATE
                prehormado
            set
                tipo =:tipo,
                fecha_registro =:fecha_registro ,
                articulo =:articulo ,
                cantidad =:cantidad
            where
                id = :id ");

    $stmt->bindParam(":id", $datos["id"], PDO::PARAM_STR);
    $stmt->bindParam(":tipo", $datos["tipo"], PDO::PARAM_STR);
    $stmt->bindParam(":fecha_registro", $datos["fecha_registro"], PDO::PARAM_STR);
    $stmt->bindParam(":articulo", $datos["articulo"], PDO::PARAM_STR);
    $stmt->bindParam(":cantidad", $datos["cantidad"], PDO::PARAM_STR);

    if ($stmt->execute()) {

      return "ok";
    } else {

      return $stmt;
    }

    $stmt = null;
  }

  static public function mdlEliminarPrehormado($id)
  {
    $stmt = Conexion::conectar()->prepare("DELETE FROM prehormado WHERE id = :id");
    $stmt->bindParam(":id", $id, PDO::PARAM_INT);

    if ($stmt->execute()) {
      return "ok";
    } else {
      return $stmt->errorInfo();
    }
    $stmt = null;
  }

  /*=============================================
  REPORTE EXCEL: pagos trusas por monto producido total_precio (bonos por rango)
  =============================================*/

  static public function mdlRptPagosTrusasProduccionQuincena($id)
  {
    $stmt = Conexion::conectar()->prepare(
      "SELECT inicio, fin, IFNULL(pago_todo, 0) AS pago_todo FROM quincenasjf WHERE id = :id LIMIT 1"
    );
    $stmt->bindParam(":id", $id, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetch(PDO::FETCH_ASSOC);
  }

  static public function mdlRptPagosTrusasProduccionCabecera($inicio, $fin)
  {
    $pdo = Conexion::conectar();
    $pdo->exec("SET lc_time_names = 'es_ES'");
    $stmt = $pdo->prepare("SELECT 
                            MIN(DATE(t.fecha)) AS i,
                            MAX(DATE(t.fecha)) AS f,
                            CONCAT(
                              'PRODUCCIÓN DE DESTAJEROS DEL ',
                              DATE_FORMAT(MIN(DATE(t.fecha)), '%d'),
                              ' DE ',
                              UPPER(DATE_FORMAT(MIN(DATE(t.fecha)), '%M')),
                              ' AL ',
                              DATE_FORMAT(MAX(DATE(t.fecha)), '%d'),
                              ' DE ',
                              UPPER(DATE_FORMAT(MAX(DATE(t.fecha)), '%M')),
                              ' DEL ',
                              DATE_FORMAT(MIN(DATE(t.fecha)), '%Y')
                            ) AS titulo 
                            FROM totalesjf t 
                            WHERE DATE(t.fecha) BETWEEN :inicio AND :fin");
    $stmt->bindParam(":inicio", $inicio, PDO::PARAM_STR);
    $stmt->bindParam(":fin", $fin, PDO::PARAM_STR);
    $stmt->execute();
    return $stmt->fetch(PDO::FETCH_ASSOC);
  }

  static public function mdlRptPagosTrusasProduccionDetalle($inicio, $fin, $sector = null, $pagoTodo = null)
  {
    if ($pagoTodo === null) {
      $pagoTodo = self::mdlResolverPagoTodoPorFechas($inicio, $fin);
    } else {
      $pagoTodo = self::normalizarPagoTodoFlag($pagoTodo);
    }

    $sql = "SELECT 
	et.trabajador AS id_trabajador,
	CONCAT(
		t.nom_tra,
		' ',
		t.ape_pat_tra,
		' ',
		t.ape_mat_tra) AS nombre,
	t.nro_doc_tra AS dni,
	COUNT(DISTINCT DATE(et.fecha_terminado)) AS dias,
	ROUND(SUM(et.total_precio), 2) AS produccion
  " . self::sqlFromWherePagosTrusas($sector, $pagoTodo) . "
  GROUP BY et.trabajador
  HAVING SUM(et.total_precio) > 0
  ORDER BY produccion DESC";

    $stmt = Conexion::conectar()->prepare($sql);
    $stmt->bindParam(":inicio", $inicio, PDO::PARAM_STR);
    $stmt->bindParam(":fin", $fin, PDO::PARAM_STR);
    $stmt->execute();
    $filas = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($filas as &$row) {
      $prod = (float) $row['produccion'];
      $row['rango'] = self::mdlCalcularRangoTrusasProduccion($prod);
      $row['bono'] = self::mdlCalcularBonoTrusasProduccion($prod);
    }
    unset($row);

    return $filas;
  }

  /*=============================================
  REPORTE EXCEL: detalle de producción por trabajador (día a día)
  =============================================*/

  static public function mdlRptDetalleProduccionTrabajadorInfo($inicio, $fin, $trabajador, $pagoTodo = null)
  {
    $stmt = Conexion::conectar()->prepare("SELECT 
        CONCAT(t.nom_tra, ' ', t.ape_pat_tra, ' ', t.ape_mat_tra) AS nombre,
        t.sector,
        ROUND(t.sueldo_total / 2, 2) AS sueldo_quincena
      FROM trabajadorjf t
      WHERE t.cod_tra = :trabajador
      LIMIT 1");

    $stmt->bindParam(":trabajador", $trabajador, PDO::PARAM_STR);
    $stmt->execute();
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$row) {
      return null;
    }

    $detalle = self::mdlRptDetalleProduccionTrabajadorDetalle($inicio, $fin, $trabajador, $pagoTodo);
    $prod = 0;
    foreach ($detalle as $fila) {
      $prod += (float) $fila['soles'];
    }
    $prod = round($prod, 2);

    $row['total_produccion'] = $prod;
    $row['bono'] = self::mdlCalcularBonoTrusasProduccion($prod);
    $row['rango'] = self::mdlCalcularRangoTrusasProduccion($prod);
    $row['pendiente'] = round($prod - (float) $row['sueldo_quincena'], 2);

    return $row;
  }

  static public function mdlRptDetalleProduccionTrabajadorDetalle($inicio, $fin, $trabajador, $pagoTodo = null)
  {
    if ($pagoTodo === null) {
      $pagoTodoFlag = self::mdlResolverPagoTodoPorFechas($inicio, $fin) ? 1 : 0;
    } else {
      $pagoTodoFlag = self::normalizarPagoTodoFlag($pagoTodo) ? 1 : 0;
    }

    $sql = "SELECT 
        mes_tbl.descripcion AS mes,
        DAY(et.fecha_terminado) AS dd,
        et.trabajador AS cod_trab,
        t.sector,
        CONCAT(t.nom_tra, ' ', t.ape_pat_tra, ' ', t.ape_mat_tra) AS trabajador,
        et.cod_operacion AS op,
        MAX((SELECT od.precio_doc FROM operaciones_detallejf od WHERE od.cod_operacion = et.cod_operacion AND od.modelo = a.modelo LIMIT 1)) AS pre,
        COALESCE(NULLIF(TRIM(et.concepto), ''), o.nombre) AS nombre,
        a.modelo AS cod_modelo,
        a.cod_color AS cc,
        a.color,
        a.nombre AS des_modelo,
        SUM(CASE WHEN a.cod_talla = '1' THEN et.cantidad ELSE 0 END) AS t1,
        SUM(CASE WHEN a.cod_talla = '2' THEN et.cantidad ELSE 0 END) AS t2,
        SUM(CASE WHEN a.cod_talla = '3' THEN et.cantidad ELSE 0 END) AS t3,
        SUM(CASE WHEN a.cod_talla = '4' THEN et.cantidad ELSE 0 END) AS t4,
        SUM(CASE WHEN a.cod_talla = '5' THEN et.cantidad ELSE 0 END) AS t5,
        SUM(CASE WHEN a.cod_talla = '6' THEN et.cantidad ELSE 0 END) AS t6,
        SUM(CASE WHEN a.cod_talla = '7' THEN et.cantidad ELSE 0 END) AS t7,
        SUM(CASE WHEN a.cod_talla = '8' THEN et.cantidad ELSE 0 END) AS t8,
        SUM(et.cantidad) AS unidades,
        ROUND(SUM(et.total_precio), 2) AS soles
      FROM entallerjf et
      LEFT JOIN articulojf a ON et.articulo = a.articulo
      LEFT JOIN operacionesjf o ON et.cod_operacion = o.codigo
      INNER JOIN trabajadorjf t ON et.trabajador = t.cod_tra AND t.cod_tip_tra IN (1, 2)
      LEFT JOIN modelojf modj ON a.modelo = modj.modelo
      LEFT JOIN (
        SELECT DISTINCT codigo, descripcion
        FROM meses
        WHERE ano = '2020'
      ) mes_tbl ON MONTH(et.fecha_terminado) = mes_tbl.codigo
      WHERE et.fecha_terminado >= :inicio
        AND et.fecha_terminado < DATE_ADD(:fin, INTERVAL 1 DAY)
        AND et.trabajador = :trabajador
        AND (
          :pago_todo = 1
          OR COALESCE(modj.tipo, '') NOT IN ('BRASIER', 'SEAMLESS')
          OR modj.modelo IN ('10411', '10412', '10413')
        )
      GROUP BY MONTH(et.fecha_terminado),
        DAY(et.fecha_terminado),
        et.trabajador,
        t.sector,
        t.nom_tra,
        t.ape_pat_tra,
        t.ape_mat_tra,
        et.cod_operacion,
        COALESCE(NULLIF(TRIM(et.concepto), ''), ''),
        o.nombre,
        a.modelo,
        a.cod_color,
        a.color,
        a.nombre,
        mes_tbl.descripcion
      ORDER BY DATE(et.fecha_terminado) DESC,
        a.cod_color,
        et.cod_operacion";

    $stmt = Conexion::conectar()->prepare($sql);
    $stmt->bindParam(":inicio", $inicio, PDO::PARAM_STR);
    $stmt->bindParam(":fin", $fin, PDO::PARAM_STR);
    $stmt->bindParam(":trabajador", $trabajador, PDO::PARAM_STR);
    $stmt->bindParam(":pago_todo", $pagoTodoFlag, PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }

  static public function mdlRptDetalleProduccionTrabajadoresIds($inicio, $fin, $sector = null, $pagoTodo = null)
  {
    if ($pagoTodo === null) {
      $pagoTodo = self::mdlResolverPagoTodoPorFechas($inicio, $fin);
    } else {
      $pagoTodo = self::normalizarPagoTodoFlag($pagoTodo);
    }

    $sql = "SELECT DISTINCT et.trabajador AS cod_trab
      " . self::sqlFromWherePagosTrusas($sector, $pagoTodo) . "
      ORDER BY et.trabajador";

    $stmt = Conexion::conectar()->prepare($sql);
    $stmt->bindParam(":inicio", $inicio, PDO::PARAM_STR);
    $stmt->bindParam(":fin", $fin, PDO::PARAM_STR);
    $stmt->execute();

    return $stmt->fetchAll(PDO::FETCH_COLUMN);
  }
}
