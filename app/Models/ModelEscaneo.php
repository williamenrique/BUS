<?php
namespace App\Models;

use App\Core\Model;

class ModelEscaneo extends Model{

    /* ============================================================
       LISTADO PAGINADO DE ESCANEOS
       ============================================================ */
    public function listarPaginado(string $q = '', int $limit = 10, int $offset = 0, array $filtros = [], int $inst = 0): array{
        $where  = 'e.id_institucion = :inst';
        $params = ['inst' => $inst];

        if ($q !== ''){
            $where .= ' AND (f.id_unidad LIKE :q1 OR u.usuario_nick LIKE :q2 OR e.diagnostico LIKE :q3)';
            $like = "%{$q}%";
            $params['q1'] = $like;
            $params['q2'] = $like;
            $params['q3'] = $like;
        }
        if (!empty($filtros['id_flota'])){
            $where .= ' AND e.id_flota = :id_flota';
            $params['id_flota'] = (int)$filtros['id_flota'];
        }
        if (!empty($filtros['desde'])){
            $where .= ' AND e.fecha_escaneo >= :desde';
            $params['desde'] = $filtros['desde'] . ' 00:00:00';
        }
        if (!empty($filtros['hasta'])){
            $where .= ' AND e.fecha_escaneo <= :hasta';
            $params['hasta'] = $filtros['hasta'] . ' 23:59:59';
        }

        $total = (int)($this->fetchOne(
            "SELECT COUNT(*) AS t FROM table_escaneo_unidad WHERE id_institucion = :inst",
            ['inst' => $inst]
        )['t'] ?? 0);

        $totalFiltrados = (int)($this->fetchOne(
            "SELECT COUNT(*) AS t FROM table_escaneo_unidad e
             LEFT JOIN table_flota f ON f.id_flota = e.id_flota
             LEFT JOIN table_usuarios u ON u.usuario_id = e.id_usuario
             WHERE {$where}",
            $params
        )['t'] ?? 0);

        $sql = "SELECT e.id_escaneo,
                       e.id_flota,
                       f.id_unidad,
                       f.vim_unidad,
                       e.diagnostico,
                       e.fecha_escaneo,
                       e.id_usuario,
                       u.usuario_nick,
                               CONCAT_WS(' ', p.personal_nombre, p.personal_apellido) AS usuario_nombre,
                       e.id_institucion
                FROM table_escaneo_unidad e
                LEFT JOIN table_flota f ON f.id_flota = e.id_flota
                LEFT JOIN table_usuarios u ON u.usuario_id = e.id_usuario
                        LEFT JOIN table_personal p ON p.id_personal = u.usuario_id_personal
                WHERE {$where}
                ORDER BY e.fecha_escaneo DESC, e.id_escaneo DESC
                LIMIT {$limit} OFFSET {$offset}";

        return [
            'data'           => $this->fetchAll($sql, $params),
            'total'          => $total,
            'totalFiltrados' => $totalFiltrados,
        ];
    }

    /* ============================================================
       TODAS LAS FLOTAS (para select de flotas)
       ============================================================ */
    public function todas(int $inst = 0): array{
        $where  = 'f.id_institucion = :inst';
        $params = ['inst' => $inst];
        $where .= ' AND f.status_unidad <> 0';

        $sql = "SELECT f.id_flota, f.id_unidad, f.vim_unidad, f.status_unidad,
                       f.tipo_combustible, f.transmision, f.cap_pasajero, f.fecha_creacion,
                       f.id_marca, m.marca_unidad, mo.modelo_unidad
                FROM table_flota f
                LEFT JOIN table_flota_marca m  ON m.id_marca  = f.id_marca
                LEFT JOIN table_flota_modelo mo ON mo.id_modelo = f.id_modelo
                WHERE {$where}
                ORDER BY f.id_unidad ASC";
        return $this->fetchAll($sql, $params);
    }

    /* ============================================================
       FIND
       ============================================================ */
    public function find(int $id): ?array{
        $sql = "SELECT e.*, f.id_unidad, f.vim_unidad, u.usuario_nick
                FROM table_escaneo_unidad e
                LEFT JOIN table_flota f ON f.id_flota = e.id_flota
                LEFT JOIN table_usuarios u ON u.usuario_id = e.id_usuario
                WHERE e.id_escaneo = :id
                LIMIT 1";
        return $this->fetchOne($sql, ['id' => $id]);
    }

        /* ============================================================
           CREATE
           ============================================================ */
        public function create(array $d, int $inst = 0, int $userId = 0): int
        {
            $sql = "INSERT INTO table_escaneo_unidad
                        (id_flota, diagnostico, fecha_escaneo, id_usuario, id_institucion)
                    VALUES
                        (:id_flota, :diagnostico, :fecha_escaneo, :id_usuario, :inst)";
            $this->query($sql, [
                'id_flota'      => (int)$d['id_flota'],
                'diagnostico'   => $d['diagnostico'],
                'fecha_escaneo' => $d['fecha_escaneo'],
                'id_usuario'    => $userId > 0 ? $userId : (int)($d['id_usuario'] ?? 0),
                'inst'          => $inst > 0 ? $inst : DEFAULT_INSTITUCION,
            ]);
            return (int)$this->lastInsertId();
        }

        /* ============================================================
           UPDATE
           ============================================================ */
        public function update(int $id, array $d): bool
        {
            $sql = "UPDATE table_escaneo_unidad SET
                        id_flota      = :id_flota,
                        diagnostico   = :diagnostico,
                        fecha_escaneo = :fecha_escaneo
                    WHERE id_escaneo = :id";
            return $this->execute($sql, [
                'id_flota'      => (int)$d['id_flota'],
                'diagnostico'   => $d['diagnostico'],
                'fecha_escaneo' => $d['fecha_escaneo'],
                'id'            => $id,
            ]);
        }

        /* ============================================================
           DELETE
           ============================================================ */
        public function delete(int $id): bool
        {
            return $this->execute(
                "DELETE FROM table_escaneo_unidad WHERE id_escaneo = :id",
                ['id' => $id]
            );
        }
}