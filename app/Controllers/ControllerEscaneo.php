<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Validator;
use App\Models\ModelEscaneo;
use App\Models\ModelUsuario;
use App\Middleware\AuthGuard;
use App\Middleware\MenuGuard;

class ControllerEscaneo extends Controller
{
    /* ============================================================
       VISTA PRINCIPAL · ESCANEO DE UNIDADES
       ============================================================ */
    public function index(string $inst = '1'): void
    {
        AuthGuard::check();
        MenuGuard::check();
        $instId = inst_actual((int)$inst);
        $user = auth_user();
        $mUser = new ModelUsuario();

        $this->view('flota.escaneo', [
            'user'      => $user,
            'menu'      => $mUser->getMenuJerarquico((int)$user['id'], (int)$user['departamento_id']),
            'pageTitle' => 'Escaneo de Unidades',
            'instId'    => $instId,
            'scripts'   => ['escaneo.js'],
        ]);
    }

    /* ============================================================
       LISTAR (paginado)
       ============================================================ */
    public function listar(string $inst = '1'): void
    {
        AuthGuard::check();
        MenuGuard::check();
        $instId = inst_actual((int)$inst);

        $q      = trim((string)($_GET['q'] ?? ''));
        $limit  = max(1, min(100, (int)($_GET['limit'] ?? 10)));
        $offset = max(0, (int)($_GET['offset'] ?? 0));

        $filtros = [
            'id_flota' => $_GET['id_flota'] ?? '',
            'desde'    => $_GET['desde']    ?? '',
            'hasta'    => $_GET['hasta']    ?? '',
        ];

        try{
            $m = new ModelEscaneo();
            $r = $m->listarPaginado($q, $limit, $offset, $filtros, $instId);
            $this->json([
                'ok'             => true,
                'data'           => $r['data'],
                'total'          => $r['total'],
                'totalFiltrados' => $r['totalFiltrados'],
            ]);
        } catch (\Throwable $e){
            $this->json(['ok' => false, 'message' => 'Error: ' . $e->getMessage()], 500);
        }
    }

    /* ============================================================
       TODAS LAS FLOTAS (para select)
       ============================================================ */
    public function todas(string $inst = '1'): void
    {
        AuthGuard::check();
        MenuGuard::check();
        $instId = inst_actual((int)$inst);
        try{
            $m = new ModelEscaneo();
            $this->json(['ok' => true, 'data' => $m->todas($instId)]);
        } catch (\Throwable $e){
            $this->json(['ok' => false, 'message' => 'Error: ' . $e->getMessage()], 500);
        }
    }

    /* ============================================================
       OBTENER
       ============================================================ */
    public function obtener(string $inst, string $id): void
    {
        AuthGuard::check();
        MenuGuard::check();
        inst_actual((int)$inst);
        $row = (new ModelEscaneo())->find((int)$id);
        if (!$row){
            $this->json(['ok' => false, 'message' => 'Escaneo no encontrado.'], 404);
            return;
        }
        $this->json(['ok' => true, 'data' => $row]);
    }

    /* ============================================================
       GUARDAR
       ============================================================ */
    public function guardar(string $inst = '1'): void
    {
        AuthGuard::check();
        MenuGuard::check();
        $instId = inst_actual((int)$inst);
        $d = $this->input();
        if (empty($d)) $d = $_POST;

            // Normalizar diagnóstico a mayúsculas
            $d = normalizar_mayusculas($d, [], ['diagnostico']);

        $v = new Validator();
        $v->required('id_flota',    $d['id_flota'] ?? '',    'Unidad')
          ->required('fecha_escaneo', $d['fecha_escaneo'] ?? '', 'Fecha del escaneo')
          ->required('diagnostico',   $d['diagnostico'] ?? '',   'Diagnóstico');
        if ($v->fails()){
            $this->json(['ok' => false, 'errors' => $v->errors()], 422);
            return;
        }

        $user = auth_user();
        $m = new ModelEscaneo();

        try{
            $id = $m->create($d, $instId, (int)$user['id']);
            $this->json(['ok' => true, 'message' => 'Escaneo registrado correctamente.', 'id' => $id]);
        } catch (\Throwable $e){
            $this->json(['ok' => false, 'message' => 'Error: ' . $e->getMessage()], 500);
        }
    }

    /* ============================================================
       ACTUALIZAR
       ============================================================ */
    public function actualizar(string $inst, string $id): void
    {
        AuthGuard::check();
        MenuGuard::check();
        inst_actual((int)$inst);
        $id = (int)$id;
        $d = $this->input();
        if (empty($d)) $d = $_POST;

            // Normalizar diagnóstico a mayúsculas
            $d = normalizar_mayusculas($d, [], ['diagnostico']);

        $v = new Validator();
        $v->required('id_flota',    $d['id_flota'] ?? '',    'Unidad')
          ->required('fecha_escaneo', $d['fecha_escaneo'] ?? '', 'Fecha del escaneo')
          ->required('diagnostico',   $d['diagnostico'] ?? '',   'Diagnóstico');
        if ($v->fails()){
            $this->json(['ok' => false, 'errors' => $v->errors()], 422);
            return;
        }

        $m = new ModelEscaneo();
        if (!$m->find($id)){
            $this->json(['ok' => false, 'message' => 'Escaneo no encontrado.'], 404);
            return;
        }

        try{
            $m->update($id, $d);
            $this->json(['ok' => true, 'message' => 'Escaneo actualizado correctamente.']);
        } catch (\Throwable $e){
            $this->json(['ok' => false, 'message' => 'Error: ' . $e->getMessage()], 500);
        }
    }

    /* ============================================================
       ELIMINAR
       ============================================================ */
    public function eliminar(string $inst, string $id): void
    {
        AuthGuard::check();
        MenuGuard::check();
        inst_actual((int)$inst);
        $id = (int)$id;

        $m = new ModelEscaneo();
        if (!$m->find($id)){
            $this->json(['ok' => false, 'message' => 'Escaneo no encontrado.'], 404);
            return;
        }

        try{
            $m->delete($id);
            $this->json(['ok' => true, 'message' => 'Escaneo eliminado correctamente.']);
        } catch (\Throwable $e){
            $this->json(['ok' => false, 'message' => 'Error: ' . $e->getMessage()], 500);
        }
    }
}