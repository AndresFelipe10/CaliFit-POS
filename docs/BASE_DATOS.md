# Base de Datos — CaliFit Sistema POS

## Motor
MySQL 8.4, con integridad referencial, índices, constraints, transacciones ACID y normalización apropiada.

## Modelo Mono-Negocio
Este sistema NO utiliza multi-tenancy. No existe columna `business_id` ni tabla `businesses`. Toda la instancia de base de datos pertenece a un único negocio: **SABORCALIFIT | BOCHALEMA**.

---

## Entidades del Sistema

| Tabla | Propósito |
|---|---|
| `roles` | Roles del sistema (`admin`, `employee`) |
| `users` | Cuentas de usuario (login, FK role_id) |
| `products` | Catálogo unificado: suplementos, insumos de cocina, platos/preparaciones |
| `categories` | Categorías de producto |
| `recetas` | Recetas (fórmulas) de preparación vinculadas a platos |
| `receta_detalle` | Ingredientes y cantidades por porción de cada receta |
| `adiciones` | Extras reutilizables con precio (carne adicional, arroz extra, etc.) |
| `adicion_detalle` | Insumos consumidos por cada adición |
| `producto_adicion` | Tabla pivote: qué adiciones aplican a qué platos |
| `customers` | Clientes del negocio |
| `suppliers` | Proveedores de insumos y suplementos |
| `sales` | Cabecera de venta (POS, Salón, Domicilio, Para Llevar) |
| `sale_details` | Detalle de venta (líneas de productos/platos con precio snapshot) |
| `sale_payments` | Métodos de pago y vueltos aplicados por venta |
| `sale_detail_additions` | Snapshot inmutable de adiciones cobradas por línea (alias `venta_adicion`) |
| `expenses` | Facturas de compra y gastos operativos |
| `inventory_movements` | Trazabilidad de movimientos de stock con tipos de operación |
| `restaurant_tables` | Catálogo y estado de mesas de salón |
| `restaurant_orders` | Comandas y pedidos (salón/domicilio/para llevar/KOVA) |
| `restaurant_order_items` | Platos y productos por tanda de comanda (con tracking `paid_quantity`) |
| `restaurant_order_item_additions` | Adiciones vinculadas a ítems de comanda (con tracking `paid_quantity`) |
| `restaurant_order_item_options` | Opciones armables seleccionadas por ítem de comanda |
| `restaurant_order_splits` | Trazabilidad de divisiones de cuenta y despachos parciales a crédito |
| `product_option_groups` | Grupos de opciones armables por plato (Proteína, Grano, Bebida) |
| `product_options` | Opciones individuales dentro de cada grupo con `precio_extra` |
| `product_option_ingredients` | Sub-recetas de insumos/ingredientes descontados por cada opción |
| `sale_detail_options` | Snapshot inmutable de opciones e ingredientes cobrados en cada venta |
| `app_settings` | Parámetros operativos persistentes clave-valor (ej. modo y tarifa por defecto de desechables) |

---

## Diccionario de Datos Detallado

### `users`
| Campo | Tipo | Descripción |
|---|---|---|
| `id` | BIGINT UNSIGNED PK | Identificador único |
| `role_id` | BIGINT UNSIGNED FK | Relación con la tabla `roles` (`admin`, `employee`) |
| `name` | VARCHAR(255) | Nombre completo |
| `email` | VARCHAR(255) UNIQUE | Correo electrónico |
| `password` | VARCHAR(255) | Hash de contraseña |
| `must_change_password` | BOOLEAN DEFAULT false | Forzado de cambio de contraseña |
| `is_active` | BOOLEAN DEFAULT true | Estado de activación |
| `timestamps` | — | created_at, updated_at |

### `categories`
| Campo | Tipo | Descripción |
|---|---|---|
| `id` | BIGINT UNSIGNED PK | Identificador único |
| `name` | VARCHAR(120) | Nombre de la categoría |
| `slug` | VARCHAR(140) UNIQUE | Slug normalizado |
| `tipo` | VARCHAR(30) DEFAULT 'plato' | Taxonomía unificada (`plato`, `bebida`, `agua`, `batido`, `suplemento`, `insumo`) |
| `controla_stock` | BOOLEAN DEFAULT false | Define si los ítems de la categoría controlan inventario propio |
| `visible_en_mesas` | BOOLEAN DEFAULT true | Visibilidad en módulo Salón / Mesas |
| `visible_en_mostrador` | BOOLEAN DEFAULT true | Visibilidad en POS Mostrador |
| `visible_en_kova` | BOOLEAN DEFAULT true | Visibilidad en catálogo de integración KOVA |
| `usable_en_recetas` | BOOLEAN DEFAULT false | Permite seleccionar ítems como ingredientes de recetas/adiciones |
| `descuenta_en_receta` | BOOLEAN DEFAULT false | Indica si descuenta inventario al ser usado en receta |
| `unidad` | VARCHAR(20) DEFAULT 'unidad' | Unidad por defecto (`g`, `kg`, `ml`, `l`, `unidad`) |
| `is_active` | BOOLEAN DEFAULT true | Estado de activación |
| `timestamps` | — | created_at, updated_at |

### `productos`
| Campo | Tipo | Descripción |
|---|---|---|
| `id` | BIGINT UNSIGNED PK | Identificador único |
| `nombre` | VARCHAR(255) | Nombre del producto/insumo/plato |
| `descripcion` | TEXT NULLABLE | Descripción opcional |
| `sku` | VARCHAR(50) UNIQUE | Código único de producto (autogenerado sin colisión con `withTrashed()`) |
| `tipo_producto` | ENUM('INSUMO', 'PREPARACION', 'PLATO', 'SUPLEMENTO') | Clasificación legada del ítem (sincronizada con `tipo`) |
| `tipo` | VARCHAR(30) DEFAULT 'plato' | Taxonomía unificada (`plato`, `bebida`, `agua`, `batido`, `suplemento`, `insumo`) |
| `insumo_tipo` | VARCHAR(30) NULLABLE | Subtipo exclusivo para insumos (`cocina`, `bebidas`, `deportivo`); `NULL` en productos de carta |
| `unidad_base` | ENUM('UNIDAD', 'GRAMO', 'MILILITRO') | Unidad interna de medición |
| `unidad` | VARCHAR(20) DEFAULT 'unidad' | Unidad normalizada (`g`, `kg`, `ml`, `l`, `unidad`) |
| `category_id` | FK categories NULLABLE | Categoría del producto |
| `stock` | DECIMAL(12,3) DEFAULT 0.000 | Stock actual en unidad base |
| `stock_minimo` | DECIMAL(12,3) DEFAULT 0.000 | Umbral mínimo para alertas |
| `precio_compra` | DECIMAL(12,2) NULLABLE | Precio de compra por unidad base |
| `precio_venta` | DECIMAL(12,2) | Precio de venta al público |
| `activo` | BOOLEAN DEFAULT true | Estado de activación |
| `controla_stock` | BOOLEAN DEFAULT false | Control de existencias propias |
| `visible_en_mesas` | BOOLEAN DEFAULT true | Visible en comandas de Salón |
| `visible_en_mostrador` | BOOLEAN DEFAULT true | Visible en POS Mostrador |
| `visible_en_kova` | BOOLEAN DEFAULT true | Expuesto en `/api/integrations/kova/catalog` |
| `usable_en_recetas` | BOOLEAN DEFAULT false | Seleccionable como ingrediente en recetas/adiciones |
| `descuenta_en_receta` | BOOLEAN DEFAULT false | Descuenta stock al formar parte de una receta |
| `clasificacion_revision` | BOOLEAN DEFAULT false | Marca ítems ambiguos detectados en el backfill inicial |
| `clasificacion_nota` | TEXT NULLABLE | Nota explicativa cuando `clasificacion_revision = true` |
| `requiere_desechable` | BOOLEAN NULLABLE DEFAULT NULL | Indica si el producto aplica cobro de desechables/empaque |
| `deleted_at` | TIMESTAMP NULLABLE | Eliminación lógica (`SoftDeletes`; libera SKU anexando `_DEL_<id>`) |
| `timestamps` | — | created_at, updated_at |

### `app_settings`
| Campo | Tipo | Descripción |
|---|---|---|
| `id` | BIGINT UNSIGNED PK | Identificador único |
| `key` | VARCHAR(100) UNIQUE | Clave de configuración (`disposable_billing_mode`, `disposable_default_price`) |
| `value` | TEXT NULLABLE | Valor persistido de la configuración |
| `timestamps` | — | created_at, updated_at |

**Notas sobre clasificación (`CatalogClassification` + `Product`):**
- `tipo` y banderas (`controla_stock`, `visible_en_mesas`, `visible_en_mostrador`, `visible_en_kova`, `usable_en_recetas`, `descuenta_en_receta`) determinan el comportamiento real en todos los canales; `tipo_producto` y `unidad_base` se mantienen sincronizados para compatibilidad histórica.
- **Categorías de Carta (`/categories`):** Garantiza 5 categorías base (*Ejecutivos*, *Bandejas*, *Bebidas*, *Batidos*, *Platos Especiales*) sin duplicar existentes; los 3 modos de stock (`receta`, `stock_propio`, `sin_control`) se definen por producto con herencia inicial desde la categoría.
- **3 Modos de Stock en Carta:** `Por Receta` (`usesRecipe()`, sin stock propio, descuenta ingredientes de receta/opciones), `Con Stock Propio` (`controla_stock = true`, aparece en Inventario y alertas de stock crítico), y `Sin control de stock` (`controla_stock = false`, sin receta, se vende libremente en Mostrador, Mesas, Despachos y KOVA sin marcarse `agotado`).
- **3 Tipos de Insumo (`insumo_tipo`):** `cocina` (*Insumos de Cocina*), `bebidas` (*Insumos de Bebidas*) y `deportivo` (*Insumos Deportivos*). No requieren `category_id` (`nullable`) y el servidor fuerza estrictamente `visible_en_mesas = false`, `visible_en_mostrador = false`, `visible_en_kova = false` y `usable_en_recetas = true`.

### `recetas`
| Campo | Tipo | Descripción |
|---|---|---|
| `id` | BIGINT UNSIGNED PK | Identificador único |
| `producto_plato_id` | FK productos | Plato al que pertenece esta receta |
| `nombre` | VARCHAR(255) | Nombre descriptivo de la receta |
| `activa` | BOOLEAN DEFAULT true | Estado de activación |
| `timestamps` | — | created_at, updated_at |

**UNIQUE:** `(producto_plato_id)` — Un plato tiene exactamente una receta activa.

### `receta_detalle`
| Campo | Tipo | Descripción |
|---|---|---|
| `id` | BIGINT UNSIGNED PK | Identificador único |
| `receta_id` | FK recetas CASCADE | Receta padre |
| `ingrediente_id` | FK productos RESTRICT | Insumo utilizado |
| `cantidad_por_porcion` | DECIMAL(12,3) | Gramos/ml consumidos por cada porción vendida |
| `unidad` | ENUM('GRAMO', 'MILILITRO') | Unidad de medida del ingrediente |
| `timestamps` | — | created_at, updated_at |

**UNIQUE:** `(receta_id, ingrediente_id)` — Un ingrediente aparece una sola vez por receta.

### `adiciones`
| Campo | Tipo | Descripción |
|---|---|---|
| `id` | BIGINT UNSIGNED PK | Identificador único |
| `nombre` | VARCHAR(255) | Nombre descriptivo (ej. "Carne adicional 120 g") |
| `precio` | DECIMAL(12,2) | Precio unitario de venta al público |
| `activo` | BOOLEAN DEFAULT true | Estado de activación |
| `timestamps` | — | created_at, updated_at |

### `adicion_detalle`
| Campo | Tipo | Descripción |
|---|---|---|
| `id` | BIGINT UNSIGNED PK | Identificador único |
| `adicion_id` | FK adiciones CASCADE | Adición padre |
| `ingrediente_id` | FK productos RESTRICT | Insumo consumido |
| `cantidad` | DECIMAL(12,3) | Gramos/ml consumidos por cada unidad de esta adición |
| `timestamps` | — | created_at, updated_at |

**UNIQUE:** `(adicion_id, ingrediente_id)`.

### `producto_adicion` (Tabla Pivote)
| Campo | Tipo | Descripción |
|---|---|---|
| `id` | BIGINT UNSIGNED PK | Identificador único |
| `producto_id` | FK productos RESTRICT | Plato al que aplica |
| `adicion_id` | FK adiciones RESTRICT | Adición permitida |

**UNIQUE:** `(producto_id, adicion_id)` — Una adición se vincula una sola vez a cada plato.

### `sale_detail_additions` (Snapshot inmutable — alias `venta_adicion`)
| Campo | Tipo | Descripción |
|---|---|---|
| `id` | BIGINT UNSIGNED PK | Identificador único |
| `sale_detail_id` | FK sale_details CASCADE | Línea de venta padre |
| `adicion_id` | FK adiciones RESTRICT | Adición cobrada |
| `cantidad` | DECIMAL(12,3) | Cantidad de esta adición en la venta |
| `precio_unitario` | DECIMAL(12,2) | Precio al momento de la venta (snapshot) |
| `subtotal` | DECIMAL(12,2) | cantidad × precio_unitario |
| `timestamps` | — | created_at, updated_at |

### `customers`
| Campo | Tipo | Descripción |
|---|---|---|
| `id` | BIGINT UNSIGNED PK | Identificador único |
| `nombre` | VARCHAR(150) | Nombre completo |
| `document` | VARCHAR(30) UNIQUE NULLABLE | Documento de identidad opcional (formato DIAN; múltiples `NULL` permitidos) |
| `email` | VARCHAR(150) NULLABLE | Correo electrónico |
| `telefono` | VARCHAR(20) NULLABLE | Teléfono de contacto |
| `direccion` | VARCHAR(255) NULLABLE | Dirección |
| `is_active` | BOOLEAN DEFAULT true | Estado de activación |
| `timestamps` | — | created_at, updated_at |

### `sales`
| Campo | Tipo | Descripción |
|---|---|---|
| `id` | BIGINT UNSIGNED PK | Identificador único |
| `user_id` | FK users | Cajero/mesero que registró la venta |
| `customer_id` | FK customers NULLABLE | NULL = Consumidor Final |
| `customer_name` | VARCHAR(150) | Snapshot inmutable del comprador |
| `customer_document` | VARCHAR(30) NULLABLE | Snapshot inmutable del documento (opcional cuando el cliente registrado no tiene documento) |
| `invoice_number` | VARCHAR(30) UNIQUE | Consecutivo (`FAC-000001`) |
| `external_reference` | VARCHAR(80) UNIQUE NULLABLE | Referencia externa idempotente (integración KOVA) |
| `restaurant_order_id` | FK restaurant_orders NULLABLE | Comanda asociada |
| `order_type` | ENUM('retail', 'table', 'delivery', 'takeout') NULLABLE | Canal de venta |
| `delivery_fee` | DECIMAL(12,2) DEFAULT 0.00 | Flete de envío (CHECK ≥ 0) |
| `service_fee` | DECIMAL(12,2) DEFAULT 0.00 | Propina voluntaria (CHECK ≥ 0) |
| `packaging_fee` | DECIMAL(12,2) DEFAULT 0.00 | Cargo por desechables / empaque |
| `tax_inc` | DECIMAL(12,2) DEFAULT 0.00 | INC 8% (CHECK ≥ 0) |
| `subtotal` | DECIMAL(12,2) | Suma de líneas |
| `discount` | DECIMAL(12,2) DEFAULT 0.00 | Descuento en pesos |
| `discount_percentage` | DECIMAL(5,2) DEFAULT 0.00 | Porcentaje de descuento (CHECK 0-100) |
| `total` | DECIMAL(12,2) | subtotal - discount + delivery_fee + service_fee + tax_inc |
| `payment_method` | ENUM('cash', 'card', 'transfer', 'other', 'mixed') | Método de pago principal |
| `status` | ENUM('completed', 'cancelled') DEFAULT 'completed' | Estado |
| `notes` | VARCHAR(500) NULLABLE | Notas de la venta |
| `date` | DATETIME | Fecha/hora de la venta |
| `timestamps` | — | created_at, updated_at |

### `sale_details`
| Campo | Tipo | Descripción |
|---|---|---|
| `id` | BIGINT UNSIGNED PK | Identificador único |
| `sale_id` | FK sales CASCADE | Venta padre |
| `product_id` | FK productos RESTRICT | Producto/plato vendido |
| `quantity` | DECIMAL(12,3) | Cantidad vendida |
| `unit_price` | DECIMAL(12,2) | Precio unitario snapshot |
| `subtotal` | DECIMAL(12,2) | quantity × unit_price |
| `timestamps` | — | created_at, updated_at |

### `sale_payments`
| Campo | Tipo | Descripción |
|---|---|---|
| `id` | BIGINT UNSIGNED PK | Identificador único |
| `sale_id` | FK sales CASCADE | Venta asociada |
| `method` | ENUM('cash', 'card', 'transfer', 'other') | Método de pago |
| `amount` | DECIMAL(12,2) | Monto pagado (CHECK > 0) |
| `reference` | VARCHAR(60) NULLABLE | Referencia de transacción |
| `cash_received` | DECIMAL(12,2) NULLABLE | Efectivo recibido |
| `change_given` | DECIMAL(12,2) NULLABLE | Vuelto entregado |
| `timestamps` | — | created_at, updated_at |

### `expenses`
| Campo | Tipo | Descripción |
|---|---|---|
| `id` | BIGINT UNSIGNED PK | Identificador único |
| `supplier_id` | FK suppliers NULLABLE | Proveedor asociado |
| `invoice_number` | VARCHAR(50) NULLABLE | Número de factura |
| `issue_date` | DATE | Fecha de emisión |
| `due_date` | DATE NULLABLE | Fecha de vencimiento |
| `category` | ENUM('merchandise', 'utilities', 'rent', 'supplies', 'payroll', 'other') | Categoría |
| `description` | VARCHAR(255) NULLABLE | Descripción |
| `amount` | DECIMAL(12,2) | Monto (CHECK > 0) |
| `status` | ENUM('paid', 'pending') DEFAULT 'pending' | Estado de pago |
| `paid_at` | DATE NULLABLE | Fecha de pago |
| `payment_method` | ENUM('cash', 'card', 'transfer', 'other') NULLABLE | Método de pago |
| `attachment_path` | VARCHAR(255) NULLABLE | Ruta hash del adjunto |
| `attachment_original_name` | VARCHAR(255) NULLABLE | Nombre original del adjunto |
| `created_by` | FK users | Usuario que registró |
| `deleted_at` | TIMESTAMP NULLABLE | Soft delete |
| `timestamps` | — | created_at, updated_at |

### `inventory_movements`
| Campo | Tipo | Descripción |
|---|---|---|
| `id` | BIGINT UNSIGNED PK | Identificador único |
| `product_id` | FK productos RESTRICT | Producto afectado |
| `type` | ENUM('SALIDA_VENTA', 'ENTRADA_COMPRA', 'MERMA', 'AJUSTE', 'DEVOLUCION_ANULACION') | Tipo de movimiento |
| `quantity` | DECIMAL(12,3) | Cantidad del movimiento |
| `previous_stock` | DECIMAL(12,3) | Stock antes del movimiento |
| `new_stock` | DECIMAL(12,3) | Stock después del movimiento |
| `reason` | VARCHAR(255) NULLABLE | Motivo del movimiento |
| `user_id` | FK users | Usuario responsable |
| `sale_id` | FK sales NULLABLE | Venta asociada (si aplica) |
| `date` | DATETIME | Fecha/hora del movimiento |
| `timestamps` | — | created_at, updated_at |

### `restaurant_tables`
| Campo | Tipo | Descripción |
|---|---|---|
| `id` | BIGINT UNSIGNED PK | Identificador único |
| `name` | VARCHAR(50) UNIQUE | Nombre/número de mesa |
| `capacity` | INT UNSIGNED DEFAULT 4 | Capacidad (CHECK > 0) |
| `status` | ENUM('available', 'occupied', 'billed') DEFAULT 'available' | Estado operativo |
| `is_active` | BOOLEAN DEFAULT true | Mesa habilitada |
| `timestamps` | — | created_at, updated_at |

### `restaurant_orders`
| Campo | Tipo | Descripción |
|---|---|---|
| `id` | BIGINT UNSIGNED PK | Identificador único |
| `table_id` | FK restaurant_tables NULLABLE | Mesa asociada |
| `user_id` | FK users | Mesero/cajero |
| `sale_id` | FK sales NULLABLE | Venta tras liquidación |
| `order_number` | VARCHAR(30) UNIQUE | Consecutivo (`ORD-XXXX`) |
| `external_reference` | VARCHAR(80) UNIQUE NULLABLE | Referencia externa idempotente de pedidos KOVA en mesa |
| `order_type` | ENUM('table', 'delivery', 'takeout') DEFAULT 'table' | Tipo de pedido |
| `status` | ENUM('open', 'in_kitchen', 'dispatched', 'delivered', 'billed', 'closed', 'cancelled') DEFAULT 'open' | Estado |
| `customer_id` | FK customers NULLABLE | Cliente asociado |
| `customer_name` | VARCHAR(150) NULLABLE | Nombre del cliente |
| `delivery_fee` | DECIMAL(12,2) DEFAULT 0.00 | Flete (CHECK ≥ 0) |
| `packaging_fee` | DECIMAL(12,2) DEFAULT 0.00 | Cargo por desechables / empaque |
| `guest_count` | INT UNSIGNED NULLABLE | Comensales (CHECK 1-99) |
| `subtotal` | DECIMAL(12,2) | Subtotal |
| `total` | DECIMAL(12,2) | Total |
| `notes` | VARCHAR(500) NULLABLE | Observaciones |
| `closed_at` | TIMESTAMP NULLABLE | Fecha/hora de cierre |
| `timestamps` | — | created_at, updated_at |

### `restaurant_order_items`
| Campo | Tipo | Descripción |
|---|---|---|
| `id` | BIGINT UNSIGNED PK | Identificador único |
| `order_id` | FK restaurant_orders CASCADE | Comanda padre |
| `product_id` | FK productos RESTRICT | Plato/producto |
| `quantity` | DECIMAL(12,3) | Cantidad (CHECK > 0) |
| `paid_quantity` | DECIMAL(12,3) DEFAULT 0.000 | Cantidad ya liquidada en cobros/créditos parciales por unidad |
| `unit_price` | DECIMAL(12,2) | Precio unitario |
| `subtotal` | DECIMAL(12,2) | quantity × unit_price + adiciones |
| `notes` | VARCHAR(255) NULLABLE | Observaciones de preparación |
| `status` | ENUM('pending', 'kitchen', 'served', 'cancelled') DEFAULT 'pending' | Estado |
| `printed_to_kitchen` | BOOLEAN DEFAULT false | Ya impreso en cocina |
| `batch_number` | INT UNSIGNED DEFAULT 1 | Tanda de cocina |
| `is_paid` | BOOLEAN DEFAULT false | True cuando `paid_quantity >= quantity` |
| `sale_id` | FK sales NULLABLE | Última venta parcial asociada |
| `timestamps` | — | created_at, updated_at |

### `restaurant_order_item_additions`
| Campo | Tipo | Descripción |
|---|---|---|
| `id` | BIGINT UNSIGNED PK | Identificador único |
| `order_item_id` | FK restaurant_order_items CASCADE | Ítem de comanda |
| `adicion_id` | FK adiciones RESTRICT | Adición agregada |
| `quantity` | DECIMAL(12,3) | Cantidad total ordenada |
| `paid_quantity` | DECIMAL(12,3) DEFAULT 0.000 | Cantidad de adición liquidada en divisiones parciales |
| `unit_price` | DECIMAL(12,2) | Precio unitario congelado |
| `subtotal` | DECIMAL(12,2) | quantity × unit_price |
| `timestamps` | — | created_at, updated_at |

### `restaurant_order_splits`
| Campo | Tipo | Descripción |
|---|---|---|
| `id` | BIGINT UNSIGNED PK | Identificador único |
| `restaurant_order_id` | FK restaurant_orders CASCADE | Comanda dividida |
| `share_number` | INT UNSIGNED | Número consecutivo del corte/liquidación parcial |
| `total_shares` | INT UNSIGNED | Total de cortes registrados |
| `amount` | DECIMAL(12,2) | Monto total liquidado en el corte |
| `status` | ENUM('pending', 'paid') | Estado de pago del corte |
| `is_credit` | BOOLEAN DEFAULT false | Indica si la división parcial fue despachada a crédito/fiado |
| `payment_method` | VARCHAR(30) NULLABLE | Método de pago aplicado (`credit`, `cash`, `mixed`, etc.) |
| `customer_id` | FK customers NULLABLE | Cliente asociado al corte (obligatorio si `is_credit = true`) |
| `sale_id` | FK sales NULLABLE | Factura/venta generada para el corte |
| `user_id` | FK users NULLABLE | Cajero/mesero que procesó el corte |
| `items_summary` | JSON NULLABLE | Detalle inmutable de platos, unidades y adiciones liquidadas |
| `paid_at` | TIMESTAMP NULLABLE | Fecha/hora de liquidación del corte |
| `timestamps` | — | created_at, updated_at |

---

## Reglas de Inventario y Consistencia

### Transaccionalidad Atómica con Recetas y Adiciones
- Toda venta de un plato con receta consulta la disponibilidad de inventario para la receta base **y** todas las adiciones bajo bloqueo pesimista (`lockForUpdate`).
- Si un solo ingrediente de la receta base o de las adiciones no tiene stock suficiente, la venta completa se rechaza en bloque dentro de `DB::transaction`.
- **Cero Stock Negativo**: No se admiten ventas registradas a medias.

### Descuento de Inventario
- **Ítems de Venta Directa (Suplementos):** Descuentan stock unitario directo (`stock - cantidad_vendida`).
- **Platos/Preparaciones Compuestas:** Descuentan insumos mediante el motor de recetas:
  - `Consumo Insumo = (Cant. Vendida × Cant. Base por Porción) + Σ(Cant. Adición_k × Consumo Insumo en Adición_k)`

### Anulación Simétrica
- La anulación restaura exactamente los insumos consumidos por el plato base y sus adiciones, registrando `DEVOLUCION_ANULACION` en `inventory_movements`.

### Inmutabilidad de Precios
- Los precios cobrados quedan congelados en `sale_details.unit_price` y `venta_adicion.precio_unitario` aunque el catálogo modifique sus valores futuros.

### Regla contable de gastos y facturas de compra de inventario
- **Gastos operativos del negocio (`invoice_mode = 'business_expense'`):** Asientan el egreso financiero en caja/cuentas por pagar sin alterar el stock físico.
- **Facturas de compra de inventario (`invoice_mode = 'inventory'`):** Vinculan polimórficamente la factura (`reference_type = App\Models\Expense`, `reference_id = expenses.id`) con múltiples movimientos `ENTRADA_COMPRA` en `inventory_movements` (conversión automática `g`, `lb`, `kg`, `ml`, `l`, `unidad`, `paca`), actualizan el `precio_compra` unitario, bloquean duplicados por `(supplier_id, invoice_number)` y revierten de forma conciliada mediante `AJUSTE` bajo `lockForUpdate()` al editar o eliminar la factura (rechazando la reversión si el stock ingresado ya fue consumido).

### Trazabilidad y Kardex (`InventoryKardexService`)
- Toda modificación de inventario pasa por `inventory_movements` con tipos:
  - `SALIDA_VENTA`: Consumo por venta (receta base + opciones + adiciones).
  - `ENTRADA_COMPRA`: Ingreso de insumos/bebidas/suplementos (directo o por factura multi-producto).
  - `MERMA`: Pérdida por deterioro, caducidad o error.
  - `AJUSTE`: Corrección manual de conteo, stock inicial de carga masiva o reversión conciliada de factura.
  - `DEVOLUCION_ANULACION`: Restauración simétrica por anulación de venta.
- El **Kardex contable** (`/inventory/kardex`) reconstruye saldos iniciales, movimientos del período (día, semana, mes o rango), saldo al cierre y auditoría matemática contra el stock actual, exportando a `.xlsx` (2 hojas con fórmulas) y `.csv`.

---

## Índices y Constraints

### Claves Únicas
- `productos.sku`: UNIQUE.
- `customers.document`: UNIQUE.
- `sales.invoice_number`: UNIQUE.
- `restaurant_tables.name`: UNIQUE.
- `restaurant_orders.order_number`: UNIQUE.
- `recetas.producto_plato_id`: UNIQUE (una receta por plato).
- `receta_detalle`: UNIQUE(`receta_id`, `ingrediente_id`).
- `adicion_detalle`: UNIQUE(`adicion_id`, `ingrediente_id`).
- `producto_adicion`: UNIQUE(`producto_id`, `adicion_id`).
- `expenses`: UNIQUE(`supplier_id`, `invoice_number`) cuando ambos existan.

### CHECK Constraints
- `productos.tipo_producto` IN ('INSUMO', 'PREPARACION', 'PLATO', 'SUPLEMENTO').
- `productos.unidad_base` IN ('UNIDAD', 'GRAMO', 'MILILITRO').
- `sale_payments.amount > 0`.
- `expenses.amount > 0`.
- `restaurant_tables.capacity > 0`.
- `restaurant_orders.delivery_fee >= 0`.
- `restaurant_order_items.quantity > 0`.
- `sales.delivery_fee >= 0`, `sales.service_fee >= 0`, `sales.tax_inc >= 0`.
- `sales.discount_percentage` BETWEEN 0 AND 100.

### FK con ON DELETE
- `RESTRICT` en relaciones financieras (nunca eliminar en cascada datos de ventas, gastos o movimientos).
- `CASCADE` en relaciones de composición (detalle de receta, detalle de adición, ítems de comanda, pagos de venta, adiciones de venta).

### Índices de Rendimiento
- `sale_payments(sale_id)`, `sale_payments(method)`.
- `expenses(issue_date)`, `expenses(status)`, `expenses(supplier_id)`.
- `inventory_movements(product_id)`, `inventory_movements(type)`.
- `restaurant_orders(status)`, `restaurant_orders(order_type)`.
- `receta_detalle(receta_id)`, `receta_detalle(ingrediente_id)`.
- `adicion_detalle(adicion_id)`, `adicion_detalle(ingrediente_id)`.
- `producto_adicion(producto_id)`, `producto_adicion(adicion_id)`.
- `venta_adicion(sale_detail_id)`, `venta_adicion(adicion_id)`.
- `sales(restaurant_order_id)`, `sales(order_type)`.
