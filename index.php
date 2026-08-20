<?php
// C:\xampp\htdocs\DecorCorner\index.php
require_once 'conexion.php';

// Consulta para obtener los 4 productos registrados en la base de datos
try {
    $stmt = $pdo->query("SELECT id, nombre, descripcion, precio, imagen FROM productos ORDER BY id ASC");
    $productos = $stmt->fetchAll();
} catch (PDOException $e) {
    die("Error al cargar los productos de la base de datos: " . htmlspecialchars($e->getMessage()));
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DecorCorner | Tienda Minimalista</title>
    <link rel="stylesheet" href="styles.css?v=1.0">
</head>
<!-- Chatbot Flotante DecorCorner -->
<button id="chatbot-toggle-btn" class="chatbot-toggle-btn" onclick="toggleChatbot()">💬</button>

<div id="chatbot-box" class="chatbot-box chatbot-hidden">
    <div class="chatbot-header">
        <span>✨ Asistente DecorCorner</span>
        <button class="chatbot-close-btn" onclick="toggleChatbot()">✕</button>
    </div>
    
    <div id="chatbot-messages" class="chatbot-messages">
        <div class="chat-msg bot">
            ¡Hola! 👋 Bienvenido a DecorCorner. ¿En qué te puedo ayudar hoy?
        </div>
    </div>

    <div class="chatbot-quick-options">
        <button onclick="sendQuickReply('Ver precios')">🏷️ Precios</button>
        <button onclick="sendQuickReply('Cómo pagar con SINPE')">📱 SINPE Móvil</button>
        <button onclick="sendQuickReply('Información de envíos')">🚚 Envíos</button>
    </div>

    <div class="chatbot-input-container">
        <input type="text" id="chatbot-input" placeholder="Escribe una pregunta..." onkeypress="handleChatKeyPress(event)">
        <button onclick="sendChatMessage()">Enviar</button>
    </div>
</div>
<body>

    <!-- Encabezado Principal -->
    <header>
        <div class="container">
            <h1>DecorCorner</h1>
            <p>Diseño & Decoración Minimalista</p>
        </div>
    </header>

    <div class="container">

        <!-- Sección de Bienvenida -->
        <section class="hero">
            <h2 class="section-title">Bienvenido a DecorCorner</h2>
            <p>
                Ofrecemos elementos decorativos exclusivos y de alta calidad para darle a tu espacio un estilo elegante, moderno y minimalista. Explora nuestro catálogo y realiza tu pedido de manera rápida y segura.
            </p>
        </section>

        <!-- Catálogo de Productos -->
        <section id="seccion-productos">
            <h2 class="section-title">Nuestros Productos</h2>
            <div class="product-grid">
                <?php foreach ($productos as $producto): ?>
                    <div class="product-card">
                        <img src="imagenes/<?php echo htmlspecialchars($producto['imagen']); ?>" 
                             alt="<?php echo htmlspecialchars($producto['nombre']); ?>"
                             onerror="this.src='https://via.placeholder.com/300x200?text=DecorCorner';">
                        
                        <h3><?php echo htmlspecialchars($producto['nombre']); ?></h3>
                        <p class="description"><?php echo htmlspecialchars($producto['descripcion']); ?></p>
                        <p class="price">₡<?php echo number_format($producto['precio'], 2, ',', '.'); ?></p>
                        
                        <div class="product-actions">
                            <input type="number" 
                                   id="cantidad-<?php echo $producto['id']; ?>" 
                                   class="qty-input" 
                                   value="1" 
                                   min="1" 
                                   max="99">
                            
                            <button type="button" 
                                    class="btn-gold" 
                                    onclick="agregarAlCarrito(<?php echo $producto['id']; ?>, '<?php echo htmlspecialchars($producto['nombre'], ENT_QUOTES); ?>', <?php echo $producto['precio']; ?>)">
                                Agregar al carrito
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

        <!-- Sección del Carrito de Compras -->
        <section id="seccion-carrito">
            <h2 class="section-title">Tu Carrito</h2>
            <div class="cart-table-wrapper">
                <table class="cart-table">
                    <thead>
                        <tr>
                            <th>Producto</th>
                            <th>Precio Unitario</th>
                            <th>Cantidad</th>
                            <th>Subtotal</th>
                            <th>Acción</th>
                        </tr>
                    </thead>
                    <tbody id="contenido-carrito">
                        <!-- Generado dinámicamente por JavaScript -->
                    </tbody>
                </table>
            </div>
            <div class="cart-total-container">
                Total: <span id="total-carrito">₡0,00</span>
            </div>
        </section>

        <!-- Sección de Checkout / Formulario -->
        <section id="seccion-checkout">
            <h2 class="section-title">Finalizar Pedido</h2>
            <form id="form-pedido" onsubmit="procesarFormularioPedido(event)">
                <div class="form-grid">
                    <div class="form-group">
                        <label for="nombre">Nombre *</label>
                        <input type="text" id="nombre" name="nombre" required placeholder="Tu nombre">
                    </div>

                    <div class="form-group">
                        <label for="apellido">Apellido *</label>
                        <input type="text" id="apellido" name="apellido" required placeholder="Tu apellido">
                    </div>

                    <div class="form-group">
                        <label for="correo">Correo Electrónico *</label>
                        <input type="email" id="correo" name="correo" required placeholder="ejemplo@correo.com">
                    </div>

                    <div class="form-group">
                        <label for="telefono">Teléfono *</label>
                        <input type="tel" id="telefono" name="telefono" required placeholder="88888888">
                    </div>

                    <div class="form-group">
                        <label for="provincia">Provincia *</label>
                        <select id="provincia" name="provincia" required>
                            <option value="">Selecciona una provincia</option>
                            <option value="San José">San José</option>
                            <option value="Alajuela">Alajuela</option>
                            <option value="Cartago">Cartago</option>
                            <option value="Heredia">Heredia</option>
                            <option value="Guanacaste">Guanacaste</option>
                            <option value="Puntarenas">Puntarenas</option>
                            <option value="Limón">Limón</option>
                        </select>
                    </div>

                    <div class="form-group full-width">
                        <label for="direccion">Dirección Exacta *</label>
                        <textarea id="direccion" name="direccion" rows="3" required placeholder="Otras señas, número de casa, etc."></textarea>
                    </div>
                </div>

                <!-- Caja Informativa Método de Pago SINPE Móvil -->
                <div class="sinpe-info-box">
                    <h4>Método de Pago: SINPE Móvil</h4>
                    <p>Realiza el pago mediante SINPE Móvil al número:</p>
                    <div class="sinpe-number">88750038</div>
                    <p>Una vez completada la compra, envía el comprobante de transferencia a este mismo número.</p>
                </div>

                <div style="margin-top: 20px;">
                    <button type="submit" class="btn-gold" style="font-size: 1.1rem; padding: 15px;">
                        Confirmar y Realizar Pedido
                    </button>
                </div>
            </form>
        </section>

        <!-- Pantalla / Cuadro de Confirmación de Pedido (Oculto inicialmente) -->
        <div id="pantalla-confirmacion" class="confirmation-box">
            <h3>¡Pedido Realizado con Éxito!</h3>
            <p id="detalle-confirmacion-texto"></p>
            <div class="sinpe-info-box" style="margin-top: 15px;">
                <p>Por favor realiza la transferencia SINPE Móvil por el monto total exacto al número:</p>
                <div class="sinpe-number">88750038</div>
                <p>Y envía una captura del comprobante indicando tu nombre completo.</p>
            </div>
            <button type="button" class="btn-gold" style="margin-top: 20px; max-width: 250px;" onclick="location.reload()">
                Volver a la Tienda
            </button>
        </div>

    </div>

    <footer>
        <div class="container">
            <p>&copy; <?php echo date('Y'); ?> DecorCorner. Todos los derechos reservados.</p>
        </div>
    </footer>

    <!-- Lógica de Interactividad Javascript -->
    <script src="script.js"></script>
</body>
</html>
