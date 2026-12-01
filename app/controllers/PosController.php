<?php
class PosController {
    private CajaModel      $cajaModel;
    private ProductoModel  $productoModel;
    private ClienteModel   $clienteModel;
    private FormaPagoModel $formaPagoModel;
    private AlmacenModel   $almacenModel;

    public function __construct() {
        Auth::requireLogin();
        $this->cajaModel      = new CajaModel();
        $this->productoModel  = new ProductoModel();
        $this->clienteModel   = new ClienteModel();
        $this->formaPagoModel = new FormaPagoModel();
        $this->almacenModel   = new AlmacenModel();
    }

    public function index(): void {
        Auth::requirePermission('ventas', 'crear');

        // Verificar turno abierto
        $turno = $this->cajaModel->getTurnoAbierto(Auth::id());
        if (!$turno) {
            Helper::flashMessage('warning', 'Debe abrir un turno de caja antes de usar el POS.');
            Helper::redirect(APP_URL . '/cajas');
        }

        $almacen = $this->almacenModel->getBySucursal((int)($turno['sucursal_id'] ?? 0));
        if (!$almacen) {
            Helper::flashMessage('error', 'La sucursal de la caja no tiene un almacén activo configurado.');
            Helper::redirect(APP_URL . '/cajas');
        }
        $almacenId   = (int)$almacen['id'];
        $productos   = $this->productoModel->getForPOS($almacenId);
        $clientes    = $this->clienteModel->getAll('nombre', 'ASC');
        $formasPago  = $this->formaPagoModel->getActive();

        $pageTitle = 'Punto de Venta';
        $view      = 'pos/index.php';
        require APP_PATH . '/views/layouts/main.php';
    }

    /**
     * Endpoint AJAX: recibe JSON con carrito y pagos, registra la venta, devuelve JSON.
     */
    public function process(): void {
        Auth::requirePermission('ventas', 'crear');
        header('Content-Type: application/json; charset=utf-8');

        // Validar CSRF (enviado en header X-CSRF-Token o campo csrf_token)
        $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf_token'] ?? '');
        if (!Csrf::verify($token)) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Token de seguridad inválido.']);
            exit;
        }

        $turno = $this->cajaModel->getTurnoAbierto(Auth::id());
        if (!$turno) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'No hay turno de caja abierto.']);
            exit;
        }

        // Leer body JSON
        $raw   = file_get_contents('php://input');
        $input = !empty($raw) ? json_decode($raw, true) : $_POST;

        $clienteId = (int)($input['cliente_id'] ?? 1);
        $detalles  = $input['detalles'] ?? [];
        $pagos     = $input['pagos']    ?? [];
        $descuento = (float)($input['descuento'] ?? 0);

        if (empty($detalles)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'El carrito está vacío.']);
            exit;
        }

        $almacen = $this->almacenModel->getBySucursal((int)($turno['sucursal_id'] ?? 0));
        if (!$almacen) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'La sucursal de la caja no tiene un almacén activo configurado.']);
            exit;
        }

        try {
            $ventaModel = new VentaModel();
            $header = [
                'cliente_id'  => $clienteId,
                'turno_id'    => (int)$turno['id'],
                'almacen_id'  => (int)$almacen['id'],
                'descuento'   => $descuento,
            ];
            $ventaId = $ventaModel->crearVenta($header, $detalles, $pagos, Auth::id());

            $venta  = $ventaModel->findByIdWithDetails($ventaId);
            $cambio = 0.0;
            foreach ($venta['pagos'] as $p) {
                $monto    = (float)($p['monto'] ?? 0);
                $recibido = (float)($p['recibido'] ?? $monto);
                if ($recibido <= 0 && $monto > 0) {
                    $recibido = $monto;
                }
                $cambio += (float)($p['cambio'] ?? max(0, $recibido - $monto));
            }

            Bitacora::registrar('CREAR', 'ventas', "Venta POS creada ID: {$ventaId}, Total: " . number_format($venta['total'], 2));

            echo json_encode([
                'success'  => true,
                'message'  => 'Venta registrada exitosamente.',
                'venta_id' => $ventaId,
                'numero'   => $venta['numero'],
                'total'    => (float)$venta['total'],
                'cambio'   => $cambio,
            ]);
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        exit;
    }

    /**
     * AJAX: búsqueda de productos por texto o código de barras.
     */
    public function searchProduct(): void {
        Auth::requirePermission('ventas', 'ver');
        header('Content-Type: application/json; charset=utf-8');
        $term = trim($_GET['q'] ?? '');
        if (strlen($term) < 2) {
            echo json_encode([]);
            exit;
        }
        $results = $this->productoModel->search($term, 20);
        echo json_encode($results);
        exit;
    }
}

