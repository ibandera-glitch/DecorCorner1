// C:\xampp\htdocs\DecorCorner\script.js

// Estado global del carrito de compras
let carrito = [];

/**
 * Agrega un producto al carrito o actualiza su cantidad si ya existe.
 * @param {number} id - ID del producto en la base de datos.
 * @param {string} nombre - Nombre exacto del producto.
 * @param {number} precio - Precio unitario del producto.
 */
function agregarAlCarrito(id, nombre, precio) {
    const inputCantidad = document.getElementById(`cantidad-${id}`);
    const cantidad = parseInt(inputCantidad.value, 10);

    if (isNaN(cantidad) || cantidad <= 0) {
        alert('Por favor ingresa una cantidad válida mayor a 0.');
        return;
    }

    // Buscar si el producto ya existe en el carrito
    const productoExistente = carrito.find(item => item.id === id);

    if (productoExistente) {
        productoExistente.cantidad += cantidad;
        productoExistente.subtotal = productoExistente.cantidad * productoExistente.precio;
    } else {
        carrito.push({
            id: id,
            nombre: nombre,
            precio: parseFloat(precio),
            cantidad: cantidad,
            subtotal: cantidad * parseFloat(precio)
        });
    }

    // Reiniciar input de cantidad a 1
    inputCantidad.value = 1;

    // Actualizar vista del carrito
    renderizarCarrito();
}

/**
 * Renderiza la tabla del carrito y actualiza el total general.
 */
function renderizarCarrito() {
    const tbody = document.getElementById('contenido-carrito');
    const totalElemento = document.getElementById('total-carrito');

    // Limpiar contenido previo de la tabla
    tbody.innerHTML = '';

    if (carrito.length === 0) {
        tbody.innerHTML = `
            <tr>
                <td colspan="5" style="text-align: center; color: var(--text-muted); padding: 20px;">
                    El carrito está vacío. Selecciona productos del catálogo.
                </td>
            </tr>
        `;
        totalElemento.textContent = '₡0,00';
        return;
    }

    let totalGeneral = 0;

    carrito.forEach(item => {
        totalGeneral += item.subtotal;

        const fila = document.createElement('tr');
        fila.innerHTML = `
            <td><strong>${escapeHTML(item.nombre)}</strong></td>
            <td>${formatearMoneda(item.precio)}</td>
            <td>
                <input type="number" 
                       value="${item.cantidad}" 
                       min="1" 
                       max="99" 
                       class="qty-input" 
                       onchange="actualizarCantidadCarrito(${item.id}, this.value)">
            </td>
            <td>${formatearMoneda(item.subtotal)}</td>
            <td>
                <button class="btn-danger" onclick="eliminarDelCarrito(${item.id})">Eliminar</button>
            </td>
        `;
        tbody.appendChild(fila);
    });

    totalElemento.textContent = formatearMoneda(totalGeneral);
}

/**
 * Actualiza la cantidad de un producto directamente desde la tabla del carrito.
 */
function actualizarCantidadCarrito(id, nuevaCantidad) {
    const cantidad = parseInt(nuevaCantidad, 10);

    if (isNaN(cantidad) || cantidad <= 0) {
        eliminarDelCarrito(id);
        return;
    }

    const producto = carrito.find(item => item.id === id);
    if (producto) {
        producto.cantidad = cantidad;
        producto.subtotal = producto.cantidad * producto.precio;
        renderizarCarrito();
    }
}

/**
 * Elimina un producto del carrito según su ID.
 */
function eliminarDelCarrito(id) {
    carrito = carrito.filter(item => item.id !== id);
    renderizarCarrito();
}

/**
 * Procesa y valida el formulario antes de enviarlo al backend via Fetch.
 */
async function procesarFormularioPedido(event) {
    event.preventDefault();

    if (carrito.length === 0) {
        alert('Tu carrito está vacío. Agrega al menos un producto antes de finalizar el pedido.');
        return;
    }

    // Obtener y sanitizar datos del cliente desde el formulario
    const cliente = {
        nombre: document.getElementById('nombre').value.trim(),
        apellido: document.getElementById('apellido').value.trim(),
        correo: document.getElementById('correo').value.trim(),
        telefono: document.getElementById('telefono').value.trim(),
        provincia: document.getElementById('provincia').value,
        direccion: document.getElementById('direccion').value.trim()
    };

    // Validar campos requeridos
    if (!cliente.nombre || !cliente.apellido || !cliente.correo || !cliente.telefono || !cliente.provincia || !cliente.direccion) {
        alert('Por favor completa todos los campos del formulario.');
        return;
    }

    // Construir estructura de datos para el servidor
    const datosPedido = {
        cliente: cliente,
        productos: carrito,
        total: carrito.reduce((sum, item) => sum + item.subtotal, 0)
    };

    try {
        const respuesta = await fetch('procesar_pedido.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(datosPedido)
        });

        const resultado = await respuesta.json();

        if (resultado.exito) {
            // Ocultar catálogo, carrito y formulario
            document.getElementById('seccion-productos').style.display = 'none';
            document.getElementById('seccion-carrito').style.display = 'none';
            document.getElementById('seccion-checkout').style.display = 'none';

            // Mostrar caja de confirmación
            const pantallaConfirmacion = document.getElementById('pantalla-confirmacion');
            const textoConfirmacion = document.getElementById('detalle-confirmacion-texto');

            textoConfirmacion.innerHTML = `
                ¡Gracias <strong>${escapeHTML(cliente.nombre)} ${escapeHTML(cliente.apellido)}</strong>!<br>
                Tu pedido <strong>#${resultado.pedido_id}</strong> ha sido registrado correctamente.<br>
                Monto total a transferir: <strong>${formatearMoneda(datosPedido.total)}</strong>
            `;

            pantallaConfirmacion.style.display = 'block';
            window.scrollTo({ top: 0, behavior: 'smooth' });

            // Vaciar carrito en memoria
            carrito = [];
        } else {
            alert('Error al procesar el pedido: ' + (resultado.mensaje || 'Ocurrió un error inesperado.'));
        }
    } catch (error) {
        console.error('Error de red o procesamiento:', error);
        alert('No se pudo conectar con el servidor para registrar el pedido. Intenta de nuevo.');
    }
}

/**
 * Formatea un valor numérico a formato colones costarricenses (₡).
 */
function formatearMoneda(monto) {
    return '₡' + parseFloat(monto).toLocaleString('es-CR', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    });
}

/**
 * Escapa caracteres HTML para prevenir inyecciones XSS.
 */
function escapeHTML(str) {
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

// Inicialización del carrito vacio al cargar la página
document.addEventListener('DOMContentLoaded', () => {
    renderizarCarrito();
});

// Lógica del Chatbot Integrado
function toggleChatbot() {
    const chatBox = document.getElementById('chatbot-box');
    chatBox.classList.toggle('chatbot-hidden');
}

function handleChatKeyPress(event) {
    if (event.key === 'Enter') {
        sendChatMessage();
    }
}

function sendQuickReply(text) {
    document.getElementById('chatbot-input').value = text;
    sendChatMessage();
}

function sendChatMessage() {
    const input = document.getElementById('chatbot-input');
    const text = input.value.trim();
    if (text === '') return;

    appendMessage(text, 'user');
    input.value = '';

    setTimeout(() => {
        const response = generateBotResponse(text.toLowerCase());
        appendMessage(response, 'bot');
    }, 400);
}

function appendMessage(text, sender) {
    const messagesContainer = document.getElementById('chatbot-messages');
    const msgDiv = document.createElement('div');
    msgDiv.classList.add('chat-msg', sender);
    msgDiv.innerHTML = text;
    messagesContainer.appendChild(msgDiv);
    messagesContainer.scrollTop = messagesContainer.scrollHeight;
}

function generateBotResponse(input) {
    if (input.includes('precio') || input.includes('cuanto cuesta') || input.includes('costo')) {
        return "Nuestros precios actuales son:<br>• Estandarte: ₡16.000<br>• Bandera: ₡12.000<br>• Poster: ₡4.000<br>• Sticker: ₡500";
    }
    if (input.includes('sinpe') || input.includes('pago') || input.includes('pagar')) {
        return "Para pagar, realiza la transferencia por **SINPE Móvil** al número **88750038** y coloca tu número de pedido en la descripción.";
    }
    if (input.includes('envio') || input.includes('envío') || input.includes('entrega') || input.includes('donde')) {
        return "Realizamos envíos a todo el país. Una vez completado tu pedido y recibido el comprobante SINPE, lo procesaremos inmediatamente.";
    }
    if (input.includes('hola') || input.includes('buenas')) {
        return "¡Hola! ¿Te gustaría consultar precios, información de pago SINPE o ayuda con tus compras?";
    }
    if (input.includes('gracias')) {
        return "¡Con mucho gusto! Estoy para servirte.";
    }

    return "Puedes consultar sobre **precios**, método de **pago por SINPE** o **envíos**. También puedes agregar tus productos al carrito y realizar la compra directamente.";
}