<?php
class ProductoController {
    private ProductoModel $model;
    private CategoriaModel $categoriaModel;
    private MarcaModel $marcaModel;
    private UnidadMedidaModel $unidadModel;
    private ProveedorModel $proveedorModel;
    private ImpuestoModel $impuestoModel;

    public function __construct() {
        Auth::requireLogin();
        $this->model          = new ProductoModel();
        $this->categoriaModel = new CategoriaModel();
        $this->marcaModel     = new MarcaModel();
        $this->unidadModel    = new UnidadMedidaModel();
        $this->proveedorModel = new ProveedorModel();
        $this->impuestoModel  = new ImpuestoModel();
    }

    public function index(): void {
        Auth::requirePermission('productos', 'ver');

        $filters = [
            'categoria_id' => $_GET['categoria_id'] ?? '',
            'marca_id'     => $_GET['marca_id'] ?? '',
            'estado'       => $_GET['estado'] ?? '',
            'stock_status' => $_GET['stock_status'] ?? '',
            'search'       => trim($_GET['search'] ?? ''),
        ];

        $productos  = $this->model->getAllWithDetails($filters);
        $categorias = $this->categoriaModel->getActive();
        $marcas     = $this->marcaModel->getActive();
        $pageTitle  = 'Catálogo de Productos';
        $view       = 'productos/index.php';

        require APP_PATH . '/views/layouts/main.php';
    }

    public function create(): void {
        Auth::requirePermission('productos', 'crear');

        $categorias  = $this->categoriaModel->getActive();
        $marcas      = $this->marcaModel->getActive();
        $unidades    = $this->unidadModel->getActive();
        $proveedores = $this->proveedorModel->getActive();
        $impuestos   = $this->impuestoModel->getActive();
        $producto    = null;
        $pageTitle   = 'Nuevo Producto';
        $view        = 'productos/create.php';

        require APP_PATH . '/views/layouts/main.php';
    }

    public function store(): void {
        Auth::requirePermission('productos', 'crear');
        Csrf::checkRequest();

        $nombre        = trim($_POST['nombre'] ?? '');
        $sku           = trim($_POST['sku'] ?? '');
        $codigoBarras  = trim($_POST['codigo_barras'] ?? '');
        $categoriaId   = (int)($_POST['categoria_id'] ?? 0);
        $marcaId       = !empty($_POST['marca_id']) ? (int)$_POST['marca_id'] : null;
        $unidadId      = (int)($_POST['unidad_medida_id'] ?? 0);
        $proveedorId   = !empty($_POST['proveedor_principal_id']) ? (int)$_POST['proveedor_principal_id'] : null;
        $impuestoId    = !empty($_POST['impuesto_id']) ? (int)$_POST['impuesto_id'] : null;
        $costo         = (float)($_POST['costo'] ?? 0.0);
        $precioVenta   = (float)($_POST['precio_venta'] ?? 0.0);
        $stockMinimo   = (float)($_POST['stock_minimo'] ?? 0.0);
        $stockMaximo   = !empty($_POST['stock_maximo']) ? (float)$_POST['stock_maximo'] : null;
        $puntoReorden  = (float)($_POST['punto_reorden'] ?? 0.0);
        $tieneVar      = isset($_POST['tiene_variantes']) ? 1 : 0;
        $tieneLote     = isset($_POST['tiene_lote']) ? 1 : 0;
        $tieneSerie    = isset($_POST['tiene_serie']) ? 1 : 0;
        $descripcion   = trim($_POST['descripcion'] ?? '');
        $estado        = isset($_POST['estado']) ? (int)$_POST['estado'] : 1;

        // Validaciones
        if (empty($nombre) || $categoriaId <= 0 || $unidadId <= 0) {
            Helper::flashMessage('error', 'Nombre, categoría y unidad de medida son campos obligatorios.');
            Helper::redirect(APP_URL . '/productos/crear');
        }

        if (empty($sku)) {
            $sku = Helper::generateSku('PROD-');
        } else {
            if ($this->model->findBySku($sku)) {
                Helper::flashMessage('error', "El SKU '{$sku}' ya está registrado en otro producto.");
                Helper::redirect(APP_URL . '/productos/crear');
            }
        }

        if (!empty($codigoBarras) && $this->model->findByBarcode($codigoBarras)) {
            Helper::flashMessage('error', "El código de barras '{$codigoBarras}' ya está registrado.");
            Helper::redirect(APP_URL . '/productos/crear');
        }

        // Subida de imagen
        $imagenNombre = $this->handleImageUpload();

        $productoData = [
            'sku'                    => $sku,
            'codigo_barras'          => $codigoBarras ?: null,
            'nombre'                 => $nombre,
            'descripcion'            => $descripcion ?: null,
            'categoria_id'           => $categoriaId,
            'marca_id'               => $marcaId,
            'unidad_medida_id'       => $unidadId,
            'proveedor_principal_id' => $proveedorId,
            'impuesto_id'            => $impuestoId,
            'costo'                  => max(0, $costo),
            'precio_venta'           => max(0, $precioVenta),
            'stock_minimo'           => max(0, $stockMinimo),
            'stock_maximo'           => $stockMaximo !== null ? max(0, $stockMaximo) : null,
            'punto_reorden'          => max(0, $puntoReorden),
            'tiene_variantes'        => $tieneVar,
            'tiene_lote'             => $tieneLote,
            'tiene_serie'            => $tieneSerie,
            'imagen'                 => $imagenNombre,
            'estado'                 => $estado,
            'created_by'             => Auth::id(),
        ];

        $id = $this->model->create($productoData);

        if ($id) {
            // Inicializar registro de existencias en almacén 1 (almacén principal)
            $db = Database::getInstance();
            $db->query(
                "INSERT IGNORE INTO existencias (producto_id, almacen_id, cantidad, costo_promedio) VALUES (?, 1, 0, ?)",
                [$id, $costo]
            );

            // Variantes si aplica
            if ($tieneVar && !empty($_POST['variante_nombre'])) {
                $varNombres = (array)$_POST['variante_nombre'];
                $varSkus    = (array)($_POST['variante_sku'] ?? []);
                $varPrecios = (array)($_POST['variante_precio'] ?? []);
                $varCostos  = (array)($_POST['variante_costo'] ?? []);
                $varModel   = new ProductoVarianteModel();

                foreach ($varNombres as $idx => $vName) {
                    $vName = trim($vName);
                    if (!empty($vName)) {
                        $vSku = !empty($varSkus[$idx]) ? trim($varSkus[$idx]) : $sku . '-V' . ($idx + 1);
                        $vPrecio = !empty($varPrecios[$idx]) ? (float)$varPrecios[$idx] : $precioVenta;
                        $vCosto  = !empty($varCostos[$idx]) ? (float)$varCostos[$idx] : $costo;
                        $varModel->create([
                            'producto_id'  => $id,
                            'sku'          => $vSku,
                            'nombre'       => $vName,
                            'atributos'    => json_encode(['nombre' => $vName], JSON_UNESCAPED_UNICODE),
                            'costo'        => $vCosto,
                            'precio_venta' => $vPrecio,
                            'estado'       => 1,
                        ]);
                    }
                }
            }

            Bitacora::registrar('CREAR', 'productos', "Producto creado: {$nombre} SKU: {$sku} (ID: {$id})");
            Helper::flashMessage('success', 'Producto creado exitosamente.');
            Helper::redirect(APP_URL . '/productos');
        } else {
            Helper::flashMessage('error', 'Error al guardar el producto en la base de datos.');
            Helper::redirect(APP_URL . '/productos/crear');
        }
    }

    public function show(): void {
        Auth::requirePermission('productos', 'ver');
        $id = (int)($_GET['id'] ?? 0);
        $producto = $this->model->findByIdWithDetails($id);

        if (!$producto) {
            Helper::flashMessage('error', 'Producto no encontrado.');
            Helper::redirect(APP_URL . '/productos');
        }

        $existencias = $this->model->getExistenciasPorAlmacen($id);
        $lotes       = $this->model->getLotes($id);
        $variantes   = [];
        if ((int)$producto['tiene_variantes'] === 1) {
            $varModel  = new ProductoVarianteModel();
            $variantes = $varModel->getByProductoId($id);
        }

        $pageTitle = 'Detalle de Producto: ' . $producto['nombre'];
        $view      = 'productos/show.php';
        require APP_PATH . '/views/layouts/main.php';
    }

    public function edit(): void {
        Auth::requirePermission('productos', 'editar');
        $id = (int)($_GET['id'] ?? 0);
        $producto = $this->model->findById($id);

        if (!$producto) {
            Helper::flashMessage('error', 'Producto no encontrado.');
            Helper::redirect(APP_URL . '/productos');
        }

        $categorias  = $this->categoriaModel->getActive();
        $marcas      = $this->marcaModel->getActive();
        $unidades    = $this->unidadModel->getActive();
        $proveedores = $this->proveedorModel->getActive();
        $impuestos   = $this->impuestoModel->getActive();
        $variantes   = [];
        if ((int)$producto['tiene_variantes'] === 1) {
            $varModel  = new ProductoVarianteModel();
            $variantes = $varModel->getByProductoId($id);
        }

        $pageTitle = 'Editar Producto: ' . $producto['nombre'];
        $view      = 'productos/edit.php';
        require APP_PATH . '/views/layouts/main.php';
    }

    public function update(): void {
        Auth::requirePermission('productos', 'editar');
        Csrf::checkRequest();

        $id = (int)($_POST['id'] ?? 0);
        $producto = $this->model->findById($id);
        if (!$producto) {
            Helper::flashMessage('error', 'Producto no encontrado.');
            Helper::redirect(APP_URL . '/productos');
        }

        $nombre        = trim($_POST['nombre'] ?? '');
        $sku           = trim($_POST['sku'] ?? '');
        $codigoBarras  = trim($_POST['codigo_barras'] ?? '');
        $categoriaId   = (int)($_POST['categoria_id'] ?? 0);
        $marcaId       = !empty($_POST['marca_id']) ? (int)$_POST['marca_id'] : null;
        $unidadId      = (int)($_POST['unidad_medida_id'] ?? 0);
        $proveedorId   = !empty($_POST['proveedor_principal_id']) ? (int)$_POST['proveedor_principal_id'] : null;
        $impuestoId    = !empty($_POST['impuesto_id']) ? (int)$_POST['impuesto_id'] : null;
        $costo         = (float)($_POST['costo'] ?? 0.0);
        $precioVenta   = (float)($_POST['precio_venta'] ?? 0.0);
        $stockMinimo   = (float)($_POST['stock_minimo'] ?? 0.0);
        $stockMaximo   = !empty($_POST['stock_maximo']) ? (float)$_POST['stock_maximo'] : null;
        $puntoReorden  = (float)($_POST['punto_reorden'] ?? 0.0);
        $tieneVar      = isset($_POST['tiene_variantes']) ? 1 : 0;
        $tieneLote     = isset($_POST['tiene_lote']) ? 1 : 0;
        $tieneSerie    = isset($_POST['tiene_serie']) ? 1 : 0;
        $descripcion   = trim($_POST['descripcion'] ?? '');
        $estado        = isset($_POST['estado']) ? (int)$_POST['estado'] : 1;

        if (empty($nombre) || empty($sku) || $categoriaId <= 0 || $unidadId <= 0) {
            Helper::flashMessage('error', 'Campos obligatorios incompletos.');
            Helper::redirect(APP_URL . '/productos/editar?id=' . $id);
        }

        if ($this->model->findBySku($sku, $id)) {
            Helper::flashMessage('error', "El SKU '{$sku}' ya está asignado a otro producto.");
            Helper::redirect(APP_URL . '/productos/editar?id=' . $id);
        }

        if (!empty($codigoBarras) && $this->model->findByBarcode($codigoBarras, $id)) {
            Helper::flashMessage('error', "El código de barras '{$codigoBarras}' ya está asignado a otro producto.");
            Helper::redirect(APP_URL . '/productos/editar?id=' . $id);
        }

        $imagenNombre = $this->handleImageUpload();
        if ($imagenNombre === null) {
            $imagenNombre = $producto['imagen'];
        }

        $updateData = [
            'sku'                    => $sku,
            'codigo_barras'          => $codigoBarras ?: null,
            'nombre'                 => $nombre,
            'descripcion'            => $descripcion ?: null,
            'categoria_id'           => $categoriaId,
            'marca_id'               => $marcaId,
            'unidad_medida_id'       => $unidadId,
            'proveedor_principal_id' => $proveedorId,
            'impuesto_id'            => $impuestoId,
            'costo'                  => max(0, $costo),
            'precio_venta'           => max(0, $precioVenta),
            'stock_minimo'           => max(0, $stockMinimo),
            'stock_maximo'           => $stockMaximo !== null ? max(0, $stockMaximo) : null,
            'punto_reorden'          => max(0, $puntoReorden),
            'tiene_variantes'        => $tieneVar,
            'tiene_lote'             => $tieneLote,
            'tiene_serie'            => $tieneSerie,
            'imagen'                 => $imagenNombre,
            'estado'                 => $estado,
        ];

        $updated = $this->model->update($id, $updateData);

        if ($updated) {
            // Actualizar variantes si aplica
            $varModel = new ProductoVarianteModel();
            if ($tieneVar && !empty($_POST['variante_nombre'])) {
                $varModel->deleteByProductoId($id);
                $varNombres = (array)$_POST['variante_nombre'];
                $varSkus    = (array)($_POST['variante_sku'] ?? []);
                $varPrecios = (array)($_POST['variante_precio'] ?? []);
                $varCostos  = (array)($_POST['variante_costo'] ?? []);

                foreach ($varNombres as $idx => $vName) {
                    $vName = trim($vName);
                    if (!empty($vName)) {
                        $vSku = !empty($varSkus[$idx]) ? trim($varSkus[$idx]) : $sku . '-V' . ($idx + 1);
                        $vPrecio = !empty($varPrecios[$idx]) ? (float)$varPrecios[$idx] : $precioVenta;
                        $vCosto  = !empty($varCostos[$idx]) ? (float)$varCostos[$idx] : $costo;
                        $varModel->create([
                            'producto_id'  => $id,
                            'sku'          => $vSku,
                            'nombre'       => $vName,
                            'atributos'    => json_encode(['nombre' => $vName], JSON_UNESCAPED_UNICODE),
                            'costo'        => $vCosto,
                            'precio_venta' => $vPrecio,
                            'estado'       => 1,
                        ]);
                    }
                }
            } elseif (!$tieneVar) {
                $varModel->deleteByProductoId($id);
            }

            Bitacora::registrar('EDITAR', 'productos', "Producto actualizado: {$nombre} (ID: {$id})");
            Helper::flashMessage('success', 'Producto actualizado exitosamente.');
        } else {
            Helper::flashMessage('error', 'Error al actualizar el producto.');
        }

        Helper::redirect(APP_URL . '/productos');
    }

    public function delete(): void {
        Auth::requirePermission('productos', 'eliminar');
        Csrf::checkRequest();

        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) {
            Helper::flashMessage('error', 'ID de producto inválido.');
            Helper::redirect(APP_URL . '/productos');
        }

        if ($this->model->hasMovements($id)) {
            Helper::flashMessage('error', 'No se puede eliminar el producto porque tiene movimientos de inventario registrados (kardex). Desactívelo en su lugar.');
            Helper::redirect(APP_URL . '/productos');
        }

        $producto = $this->model->findById($id);
        $deleted  = $this->model->delete($id);

        if ($deleted) {
            Bitacora::registrar('ELIMINAR', 'productos', "Producto eliminado: {$producto['nombre']} (ID: {$id})");
            Helper::flashMessage('success', 'Producto eliminado exitosamente.');
        } else {
            Helper::flashMessage('error', 'Error al eliminar el producto.');
        }

        Helper::redirect(APP_URL . '/productos');
    }

    public function barcode(): void {
        Auth::requirePermission('productos', 'ver');
        $id = (int)($_GET['id'] ?? 0);
        $producto = $this->model->findByIdWithDetails($id);

        if (!$producto) {
            Helper::flashMessage('error', 'Producto no encontrado.');
            Helper::redirect(APP_URL . '/productos');
        }

        $pageTitle = 'Imprimir Etiquetas: ' . $producto['nombre'];
        $view      = 'productos/barcode.php';
        require APP_PATH . '/views/layouts/main.php';
    }

    public function export(): void {
        Auth::requirePermission('productos', 'exportar');
        $productos = $this->model->getAllWithDetails();

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=productos_' . date('Ymd_His') . '.csv');

        $out = fopen('php://output', 'w');
        fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF)); // BOM UTF-8
        fputcsv($out, ['ID', 'SKU', 'Código Barras', 'Nombre', 'Categoría', 'Marca', 'Unidad', 'Proveedor', 'Costo', 'Precio Venta', 'Stock Actual', 'Stock Mínimo', 'Punto Reorden', 'Estado']);

        foreach ($productos as $p) {
            fputcsv($out, [
                $p['id'],
                $p['sku'],
                $p['codigo_barras'] ?? '',
                $p['nombre'],
                $p['categoria_nombre'] ?? '',
                $p['marca_nombre'] ?? '',
                $p['unidad_abreviatura'] ?? '',
                $p['proveedor_nombre'] ?? '',
                $p['costo'],
                $p['precio_venta'],
                $p['stock_actual'],
                $p['stock_minimo'],
                $p['punto_reorden'],
                (int)$p['estado'] === 1 ? 'Activo' : 'Inactivo',
            ]);
        }
        fclose($out);
        exit;
    }

    public function importView(): void {
        Auth::requirePermission('productos', 'crear');
        $pageTitle = 'Importación Masiva de Productos';
        $view      = 'productos/import.php';
        require APP_PATH . '/views/layouts/main.php';
    }

    public function importProcess(): void {
        Auth::requirePermission('productos', 'crear');
        Csrf::checkRequest();

        if (empty($_FILES['csv_file']['tmp_name'])) {
            Helper::flashMessage('error', 'Debe seleccionar un archivo CSV para importar.');
            Helper::redirect(APP_URL . '/productos/importar');
        }

        $file = $_FILES['csv_file']['tmp_name'];
        $handle = fopen($file, 'r');
        if (!$handle) {
            Helper::flashMessage('error', 'No se pudo leer el archivo CSV.');
            Helper::redirect(APP_URL . '/productos/importar');
        }

        // Leer cabecera
        $header = fgetcsv($handle, 1000, ',');
        $imported = 0;
        $errors   = [];
        $rowNum   = 1;

        $db = Database::getInstance();
        $catMap = [];
        foreach ($this->categoriaModel->getActive() as $c) {
            $catMap[mb_strtolower(trim($c['nombre']))] = (int)$c['id'];
        }

        $umMap = [];
        foreach ($this->unidadModel->getActive() as $u) {
            $umMap[mb_strtolower(trim($u['abreviatura']))] = (int)$u['id'];
            $umMap[mb_strtolower(trim($u['nombre']))]      = (int)$u['id'];
        }

        while (($row = fgetcsv($handle, 2000, ',')) !== false) {
            $rowNum++;
            if (empty(array_filter($row))) {
                continue; // fila vacía
            }

            // Formato esperado:
            // 0: sku, 1: codigo_barras, 2: nombre, 3: categoria, 4: unidad, 5: costo, 6: precio_venta, 7: stock_minimo
            $sku      = trim($row[0] ?? '');
            $barcode  = trim($row[1] ?? '');
            $nombre   = trim($row[2] ?? '');
            $catName  = mb_strtolower(trim($row[3] ?? ''));
            $umName   = mb_strtolower(trim($row[4] ?? ''));
            $costoRaw    = trim((string)($row[5] ?? ''));
            $precioRaw   = trim((string)($row[6] ?? ''));
            $stockMinRaw = trim((string)($row[7] ?? ''));
            $tieneLote   = (int)($row[8] ?? 0) === 1 ? 1 : 0;

            if (empty($nombre)) {
                $errors[] = "Fila {$rowNum}: Nombre del producto es obligatorio.";
                continue;
            }

            $numeros = ['costo' => $costoRaw, 'precio_venta' => $precioRaw, 'stock_minimo' => $stockMinRaw];
            $numeroInvalido = false;
            foreach ($numeros as $campo => $valor) {
                if ($valor === '' || !is_numeric($valor) || (float)$valor < 0) {
                    $errors[] = "Fila {$rowNum}: '{$campo}' debe ser un número mayor o igual a cero.";
                    $numeroInvalido = true;
                }
            }
            if ($numeroInvalido) {
                continue;
            }
            $costo    = (float)$costoRaw;
            $precio   = (float)$precioRaw;
            $stockMin = (float)$stockMinRaw;

            if (!isset($catMap[$catName])) {
                $errors[] = "Fila {$rowNum}: La categoría '{$row[3]}' no existe o está inactiva.";
                continue;
            }
            if (!isset($umMap[$umName])) {
                $errors[] = "Fila {$rowNum}: La unidad de medida '{$row[4]}' no existe o está inactiva.";
                continue;
            }

            if (empty($sku)) {
                $sku = Helper::generateSku('PROD-');
            } elseif ($this->model->findBySku($sku)) {
                $errors[] = "Fila {$rowNum}: El SKU '{$sku}' ya existe.";
                continue;
            }

            $catId = $catMap[$catName];
            $umId  = $umMap[$umName];

            $db->beginTransaction();
            try {
                $prodId = $this->model->create([
                    'sku'              => $sku,
                    'codigo_barras'    => $barcode ?: null,
                    'nombre'           => $nombre,
                    'categoria_id'     => $catId,
                    'unidad_medida_id' => $umId,
                    'costo'            => $costo,
                    'precio_venta'     => $precio,
                    'stock_minimo'     => $stockMin,
                    'tiene_lote'       => $tieneLote,
                    'estado'           => 1,
                    'created_by'       => Auth::id(),
                ]);

                if (!$prodId) {
                    throw new Exception('No se pudo crear el producto.');
                }

                $db->query(
                    "INSERT IGNORE INTO existencias (producto_id, almacen_id, cantidad, costo_promedio) VALUES (?, 1, 0, ?)",
                    [$prodId, $costo]
                );

                $db->commit();
                $imported++;
            } catch (Exception $e) {
                if ($db->inTransaction()) {
                    $db->rollBack();
                }
                $errors[] = "Fila {$rowNum}: Error al guardar ({$e->getMessage()})";
            }
        }
        fclose($handle);

        Bitacora::registrar('IMPORTAR', 'productos', "Importación masiva: {$imported} productos importados con éxito.");

        if (!empty($errors)) {
            $_SESSION['import_errors'] = $errors;
        }

        Helper::flashMessage('success', "Se importaron {$imported} productos correctamente.");
        Helper::redirect(APP_URL . '/productos/importar');
    }

    public function template(): void {
        Auth::requirePermission('productos', 'crear');
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=plantilla_productos.csv');

        $out = fopen('php://output', 'w');
        fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));
        fputcsv($out, ['sku', 'codigo_barras', 'nombre', 'categoria', 'unidad_medida', 'costo', 'precio_venta', 'stock_minimo']);
        fputcsv($out, ['PROD-001', '7501234567890', 'Arroz Blanco 1kg', 'Abarrotes', 'kg', '1.20', '1.60', '10']);
        fputcsv($out, ['PROD-002', '7501234567891', 'Aceite Vegetal 900ml', 'Abarrotes', 'und', '2.10', '2.80', '15']);
        fclose($out);
        exit;
    }

    private function handleImageUpload(): ?string {
        if (!isset($_FILES['imagen']) || $_FILES['imagen']['error'] !== UPLOAD_ERR_OK) {
            return null;
        }

        $file     = $_FILES['imagen'];
        $maxSize  = 2 * 1024 * 1024; // 2MB
        $allowed  = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

        if ($file['size'] > $maxSize) {
            return null;
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime  = $finfo->file($file['tmp_name']);

        if (!array_key_exists($mime, $allowed)) {
            return null;
        }

        $ext      = $allowed[$mime];
        $filename = 'prod_' . bin2hex(random_bytes(10)) . '.' . $ext;
        $destDir  = UPLOAD_PATH . '/productos';

        if (!is_dir($destDir)) {
            mkdir($destDir, 0755, true);
        }

        $destPath = $destDir . '/' . $filename;
        if (move_uploaded_file($file['tmp_name'], $destPath)) {
            return $filename;
        }

        return null;
    }
}
