// Variables globales
const carrito = document.querySelector('#carrito');
const listaCursos = document.querySelector('#lista-cursos');
const contenedorCarrito = document.querySelector('#lista-carrito tbody');
const vaciarCarritoBtn = document.querySelector('#vaciar-carrito');
const pagarBtn = document.querySelector('#pagar');
const whatsappOrderBtn = document.querySelector('#whatsapp-order');
const buscador = document.querySelector('#buscador');
const categoryButtons = document.querySelectorAll('.category-btn');
const deliveryOptions = document.querySelectorAll('input[name="delivery"]');
const distanceInput = document.querySelector('#distance');
const modal = document.querySelector('#payment-modal');
const closeModalBtn = document.querySelector('.close-modal');

// Nuevas variables para el modal simplificado
const confirmarWhatsappBtn = document.querySelector('#confirmar-whatsapp');
const cancelarPedidoBtn = document.querySelector('#cancelar-pedido');
const transferAmountSpan = document.querySelector('#transfer-amount');

let articulosCarrito = [];
const deliveryCostPerKm = 10;
const storeWhatsApp = "+573219360136";
const tiendaDireccion = "Av. Principal #123, Ciudad, País";



const slides = document.querySelector('.slides');
const slide = document.querySelectorAll('.slide');
const prev = document.querySelector('.prev');
const next = document.querySelector('.next');
const dotsContainer = document.querySelector('.dots');

let index = 0;
const totalSlides = slide.length;

/* Crear dots automáticamente */
slide.forEach((_, i) => {
    const dot = document.createElement('div');
    dot.classList.add('dot');
    if (i === 0) dot.classList.add('active');
    dot.addEventListener('click', () => {
        index = i;
        updateSlider();
    });
    dotsContainer.appendChild(dot);
});

const dots = document.querySelectorAll('.dot');

function updateSlider() {
    slides.style.transform = `translateX(-${index * 100}%)`;

    dots.forEach(dot => dot.classList.remove('active'));
    dots[index].classList.add('active');
}

next.addEventListener('click', () => {
    index = (index + 1) % totalSlides;
    updateSlider();
});

prev.addEventListener('click', () => {
    index = (index - 1 + totalSlides) % totalSlides;
    updateSlider();
});

/* Auto slide */
setInterval(() => {
    index = (index + 1) % totalSlides;
    updateSlider();
}, 4000);


// Listeners
cargarEventListeners();

function cargarEventListeners() {
    // Cuando agregas un curso presionando 'Agregar al carrito'
    listaCursos.addEventListener('click', agregarCurso);
    
    // Elimina cursos del carrito
    carrito.addEventListener("click", eliminarCurso);

    // Muestra los cursos del storage
    document.addEventListener('DOMContentLoaded', () => {
        articulosCarrito = JSON.parse(localStorage.getItem("carrito")) || [];
        carritoHTML();
        actualizarTotal();
        actualizarCartCount();
    });

    // Vaciar carrito
    vaciarCarritoBtn.addEventListener("click", vaciarCarrito);

    // Evento para el botón de pagar (ahora será "Confirmar Pedido")
    if (pagarBtn) {
        pagarBtn.addEventListener("click", mostrarModalConfirmacion);
    }

    // Evento para el botón de WhatsApp en el carrito (si decides mantenerlo)
    if (whatsappOrderBtn) {
        whatsappOrderBtn.addEventListener("click", mostrarModalConfirmacion);
    }

    // Evento para el buscador
    if (buscador) {
        buscador.addEventListener('input', buscarCursos);
    }

    // Eventos para las categorías
    if (categoryButtons.length > 0) {
        categoryButtons.forEach(button => {
            button.addEventListener('click', filtrarPorCategoria);
        });
    }

    // Eventos para opciones de entrega
    if (deliveryOptions.length > 0) {
        deliveryOptions.forEach(option => {
            option.addEventListener('change', cambiarOpcionEntrega);
        });
    }

    // Evento para distancia de envío
    if (distanceInput) {
        distanceInput.addEventListener('input', actualizarTotal);
    }
    
    // Evento para cerrar el modal con la X
    if (closeModalBtn) {
        closeModalBtn.addEventListener('click', cerrarModal);
    }

    // Evento para cerrar el modal haciendo clic fuera
    window.addEventListener('click', cerrarModalExterno);
    
    // ====== EVENTOS PARA EL MODAL SIMPLIFICADO ======
    
    // Evento para confirmar pedido por WhatsApp
    if (confirmarWhatsappBtn) {
        confirmarWhatsappBtn.addEventListener('click', confirmarYEnviarWhatsApp);
    }
    
    // Evento para cancelar pedido
    if (cancelarPedidoBtn) {
        cancelarPedidoBtn.addEventListener('click', cerrarModal);
    }
}

// Funciones principales
function agregarCurso(e) {
    e.preventDefault();
    if (e.target.classList.contains('agregar-carrito')) {
        const curso = e.target.parentElement.parentElement;
        leerDatosCurso(curso);
        productoAgregado(e.target);
    }
}

function productoAgregado(boton) {
    const originalText = boton.textContent;
    const originalBackground = boton.style.background;
    
    boton.textContent = '✓ Agregado';
    boton.style.background = '#2ecc71';
    boton.style.color = 'white';
    
    // Crear notificación flotante
    crearNotificacion('Producto agregado al carrito');
    
    setTimeout(() => {
        boton.textContent = originalText;
        boton.style.background = originalBackground;
        boton.style.color = '';
    }, 1500);
}

function crearNotificacion(mensaje) {
    const notification = document.createElement('div');
    notification.className = 'product-added-notification';
    notification.innerHTML = `
        <i class="fas fa-check-circle"></i>
        <span>${mensaje}</span>
    `;
    document.body.appendChild(notification);
    
    setTimeout(() => {
        notification.remove();
    }, 2000);
}

function eliminarCurso(e) {
    if (e.target.classList.contains('borrar-curso')) {
        const cursoId = e.target.getAttribute("data-id");
        const cursoNombre = articulosCarrito.find(curso => curso.id === cursoId)?.titulo || 'Producto';
        
        articulosCarrito = articulosCarrito.filter(curso => curso.id !== cursoId);
        carritoHTML();
        
        crearNotificacion(`${cursoNombre} eliminado del carrito`);
    }
}

function leerDatosCurso(curso) {
    const boton = curso.querySelector('.agregar-carrito');
    
    const infoCurso = {
        imagen: curso.querySelector('img').src,
        titulo: boton.getAttribute('data-name') || curso.querySelector('h4').textContent,
        precio: parseFloat(boton.getAttribute('data-price') || 
                          curso.querySelector('.precio span').textContent.replace('$', '')),
        id: boton.getAttribute('data-id'),
        cantidad: 1
    }

    const existe = articulosCarrito.some(curso => curso.id === infoCurso.id);
    if (existe) {
        const cursos = articulosCarrito.map(curso => {
            if (curso.id === infoCurso.id) {
                curso.cantidad++;
                return curso;
            } else {
                return curso;
            }
        });
        articulosCarrito = [...cursos];
    } else {
        articulosCarrito = [...articulosCarrito, infoCurso];
    }

    carritoHTML();
}

function carritoHTML() {
    limpiarHTML();

    if (articulosCarrito.length === 0) {
        const emptyRow = document.createElement('tr');
        emptyRow.innerHTML = `
            <td colspan="5" class="cart-empty-state">
                <i class="fas fa-shopping-cart"></i>
                <p>Tu carrito está vacío</p>
                <small>Agrega productos para continuar</small>
            </td>
        `;
        contenedorCarrito.appendChild(emptyRow);
    } else {
        articulosCarrito.forEach(curso => {
            const row = document.createElement('tr');
            row.innerHTML = `
                <td>  
                    <img src="${curso.imagen}" width="80" alt="${curso.titulo}">
                </td>
                <td><strong>${curso.titulo}</strong></td>
                <td>$${curso.precio.toFixed(2)}</td>
                <td>
                    <div class="cantidad-control">
                        <button class="btn-cantidad menos" data-id="${curso.id}">-</button>
                        <span class="cantidad">${curso.cantidad}</span>
                        <button class="btn-cantidad mas" data-id="${curso.id}">+</button>
                    </div>
                </td>
                <td>
                    <a href="#" class="borrar-curso" data-id="${curso.id}" title="Eliminar">
                        <i class="fas fa-trash"></i>
                    </a>
                </td>
            `;
            contenedorCarrito.appendChild(row);
        });
        
        // Agregar eventos para los botones de cantidad
        document.querySelectorAll('.btn-cantidad.menos').forEach(btn => {
            btn.addEventListener('click', disminuirCantidad);
        });
        
        document.querySelectorAll('.btn-cantidad.mas').forEach(btn => {
            btn.addEventListener('click', aumentarCantidad);
        });
    }

    actualizarTotal();
    actualizarCartCount();
    sincronizarStorage();
}

function disminuirCantidad(e) {
    e.preventDefault();
    const cursoId = e.target.getAttribute('data-id');
    const curso = articulosCarrito.find(c => c.id === cursoId);
    
    if (curso && curso.cantidad > 1) {
        curso.cantidad--;
        carritoHTML();
    } else if (curso && curso.cantidad === 1) {
        articulosCarrito = articulosCarrito.filter(c => c.id !== cursoId);
        carritoHTML();
        crearNotificacion(`${curso.titulo} eliminado del carrito`);
    }
}

function aumentarCantidad(e) {
    e.preventDefault();
    const cursoId = e.target.getAttribute('data-id');
    const curso = articulosCarrito.find(c => c.id === cursoId);
    
    if (curso) {
        curso.cantidad++;
        carritoHTML();
        crearNotificacion(`Cantidad de ${curso.titulo} actualizada`);
    }
}

function sincronizarStorage() {
    localStorage.setItem("carrito", JSON.stringify(articulosCarrito));
}

function limpiarHTML() {
    while (contenedorCarrito.firstChild) {
        contenedorCarrito.removeChild(contenedorCarrito.firstChild);
    }
}

function vaciarCarrito() {
    if (articulosCarrito.length === 0) return;
    
    if (confirm('¿Estás seguro de que quieres vaciar el carrito?')) {
        articulosCarrito = [];
        limpiarHTML();
        actualizarTotal();
        actualizarCartCount();
        sincronizarStorage();
        crearNotificacion('Carrito vaciado correctamente');
    }
}

function actualizarTotal() {
    const subtotal = articulosCarrito.reduce((total, curso) => {
        return total + (curso.precio * curso.cantidad);
    }, 0);

    let shipping = 0;
    const deliveryOption = document.querySelector('input[name="delivery"]:checked');
    
    if (deliveryOption && deliveryOption.value === 'home') {
        const distanceContainer = document.querySelector('#distance-container');
        if (distanceContainer) {
            distanceContainer.style.display = 'block';
        }
        
        const distance = parseInt(document.querySelector('#distance').value) || 1;
        const deliveryCost = parseInt(document.querySelector('#delivery-cost').textContent) || deliveryCostPerKm;
        shipping = distance * deliveryCost;
    } else {
        const distanceContainer = document.querySelector('#distance-container');
        if (distanceContainer) {
            distanceContainer.style.display = 'none';
        }
    }

    const total = subtotal + shipping;

    // Actualizar elementos en el DOM
    const subtotalElement = document.querySelector('#subtotal');
    const shippingElement = document.querySelector('#shipping');
    const totalElement = document.querySelector('#total');

    if (subtotalElement) subtotalElement.textContent = subtotal.toFixed(2);
    if (shippingElement) shippingElement.textContent = shipping.toFixed(2);
    if (totalElement) totalElement.textContent = total.toFixed(2);
    
    // Actualizar monto de transferencia en el modal
    if (transferAmountSpan) {
        transferAmountSpan.textContent = total.toFixed(2);
    }
}

function actualizarCartCount() {
    const cartCount = document.querySelector('#cart-count');
    if (cartCount) {
        const totalItems = articulosCarrito.reduce((total, item) => total + item.cantidad, 0);
        cartCount.textContent = totalItems;
        
        if (totalItems === 0) {
            cartCount.classList.add('empty');
            cartCount.style.display = 'none';
        } else {
            cartCount.classList.remove('empty');
            cartCount.style.display = 'flex';
        }
    }
}

function mostrarModalConfirmacion(e) {
    e.preventDefault();
    
    if (articulosCarrito.length === 0) {
        crearNotificacion('El carrito está vacío');
        return;
    }
    
    if (modal) {
        modal.style.display = 'block';
        document.body.style.overflow = 'hidden';
        
        // Actualizar monto de transferencia
        const total = parseFloat(document.querySelector('#total').textContent);
        if (transferAmountSpan) {
            transferAmountSpan.textContent = total.toFixed(2);
        }
    }
}

function cerrarModal() {
    if (modal) {
        modal.style.display = 'none';
        document.body.style.overflow = 'auto';
    }
}

function cerrarModalExterno(e) {
    if (e.target === modal) {
        cerrarModal();
    }
}

// ====== FUNCIÓN PARA CONFIRMAR Y ENVIAR POR WHATSAPP ======

function confirmarYEnviarWhatsApp(e) {
    e.preventDefault();
    
    if (articulosCarrito.length === 0) {
        crearNotificacion('El carrito está vacío');
        return;
    }
    
    const deliveryOption = document.querySelector('input[name="delivery"]:checked');
    const deliveryType = deliveryOption ? deliveryOption.value : 'pickup';
    const total = parseFloat(document.querySelector('#total').textContent);
    
    // Generar número de pedido único
    const orderNumber = 'PED-' + Date.now().toString().slice(-8);
    
    let mensaje = `*¡HOLA! QUIERO REALIZAR UN PEDIDO* 🛒\n\n`;
    
    mensaje += `*📋 NÚMERO DE PEDIDO:* ${orderNumber}\n`;
    mensaje += `*📅 FECHA:* ${new Date().toLocaleDateString()}\n`;
    mensaje += `*⏰ HORA:* ${new Date().toLocaleTimeString()}\n\n`;
    
    mensaje += `*📦 DETALLE DEL PEDIDO:*\n`;
    mensaje += `═══════════════════════════\n`;
    
    articulosCarrito.forEach((item, index) => {
        mensaje += `${index + 1}. *${item.titulo}*\n`;
        mensaje += `   Cantidad: ${item.cantidad}\n`;
        mensaje += `   Precio unitario: $${item.precio.toFixed(2)}\n`;
        mensaje += `   Subtotal: $${(item.precio * item.cantidad).toFixed(2)}\n\n`;
    });
    
    mensaje += `*💰 RESUMEN DE PAGO:*\n`;
    mensaje += `═══════════════════════════\n`;
    
    const subtotal = articulosCarrito.reduce((total, item) => total + (item.precio * item.cantidad), 0);
    mensaje += `Subtotal: $${subtotal.toFixed(2)}\n`;
    
    if (deliveryType === 'home') {
        const distance = document.querySelector('#distance').value;
        const shipping = parseFloat(document.querySelector('#shipping').textContent);
        mensaje += `Envío a domicilio (${distance} km): $${shipping.toFixed(2)}\n`;
    } else {
        mensaje += `Recoger en tienda: $0.00\n`;
    }
    
    mensaje += `*TOTAL A PAGAR: $${total.toFixed(2)}*\n\n`;
    
    mensaje += `*🚚 INFORMACIÓN DE ENTREGA:*\n`;
    mensaje += `═══════════════════════════\n`;
    mensaje += `• Método: ${deliveryType === 'home' ? 'Envío a domicilio' : 'Recoger en tienda'}\n`;
    
    if (deliveryType === 'home') {
        mensaje += `• Se solicitará la dirección por WhatsApp\n`;
    } else {
        mensaje += `• Dirección tienda: ${tiendaDireccion}\n`;
    }
    mensaje += `\n`;
    
    mensaje += `*💳 MÉTODO DE PAGO:*\n`;
    mensaje += `═══════════════════════════\n`;
    mensaje += `*TRANSFERENCIA BANCARIA*\n\n`;
    
    mensaje += `*Datos para la transferencia:*\n`;
    mensaje += `• Banco: Nequi\n`;
    mensaje += `• Cuenta: @3219360136\n`;
    mensaje += `• Titular: Jesus Chacon\n`;
    mensaje += `• Monto a transferir: *$${total.toFixed(2)}*\n\n`;
    
    mensaje += `*Instrucciones:*\n`;
    mensaje += `1. Realiza la transferencia por el monto exacto\n`;
    mensaje += `2. Toma una foto del comprobante\n`;
    mensaje += `3. *ADJUNTA EL COMPROBANTE EN ESTE CHAT*\n`;
    mensaje += `4. Tu pedido se procesará en 1-2 horas hábiles\n\n`;
    
    mensaje += `*👤 DATOS DEL CLIENTE:*\n`;
    mensaje += `═══════════════════════════\n`;
    mensaje += `• Nombre completo: _______________\n`;
    mensaje += `• Teléfono: _______________\n`;
    
    if (deliveryType === 'home') {
        mensaje += `• Dirección completa: _______________\n`;
        mensaje += `• Referencia: _______________\n`;
    }
    
    mensaje += `\n*⚠️ INSTRUCCIONES FINALES:*\n`;
    mensaje += `═══════════════════════════\n`;
    mensaje += `1. Completa tus datos arriba ↑\n`;
    mensaje += `2. Adjunta el comprobante de transferencia\n`;
    mensaje += `3. Espera nuestra confirmación\n`;
    mensaje += `4. Cualquier duda, responde este mensaje\n`;
    
    // Codificar el mensaje para URL
    const mensajeCodificado = encodeURIComponent(mensaje);
    const url = `https://wa.me/${storeWhatsApp}?text=${mensajeCodificado}`;
    
    // Cerrar modal y abrir WhatsApp
    cerrarModal();
    window.open(url, '_blank');
    
    // Preguntar si quiere vaciar el carrito
    setTimeout(() => {
        if (confirm('¿Deseas vaciar el carrito después de enviar el pedido?')) {
            vaciarCarrito();
        }
    }, 1000);
}

// ====== FUNCIONES AUXILIARES ======

function buscarCursos(e) {
    const termino = e.target.value.toLowerCase();
    const cursos = document.querySelectorAll('.card');
    
    cursos.forEach(curso => {
        const titulo = curso.querySelector('h4').textContent.toLowerCase();
        const descripcion = curso.querySelector('p').textContent.toLowerCase();
        const categoria = curso.closest('.category-section')?.dataset.category || '';
        
        if (titulo.includes(termino) || descripcion.includes(termino) || categoria.includes(termino)) {
            curso.style.display = 'block';
            curso.style.animation = 'fadeIn 0.5s ease';
        } else {
            curso.style.display = 'none';
        }
    });
}

function filtrarPorCategoria(e) {
    const categoria = e.target.dataset.category;
    
    // Quitar clase active de todos los botones
    categoryButtons.forEach(btn => btn.classList.remove('active'));
    // Agregar clase active al botón clickeado
    e.target.classList.add('active');
    
    // Mostrar/ocultar secciones
    const secciones = document.querySelectorAll('.category-section');
    secciones.forEach(seccion => {
        if (categoria === 'all' || seccion.dataset.category === categoria) {
            seccion.style.display = 'block';
            seccion.style.animation = 'fadeIn 0.5s ease';
        } else {
            seccion.style.display = 'none';
        }
    });
}

function cambiarOpcionEntrega(e) {
    const value = e.target.value;
    const distanceContainer = document.querySelector('#distance-container');
    
    if (value === 'home') {
        if (distanceContainer) {
            distanceContainer.style.display = 'block';
            distanceContainer.style.animation = 'fadeIn 0.5s ease';
        }
    } else {
        if (distanceContainer) {
            distanceContainer.style.display = 'none';
        }
    }
    
    actualizarTotal();
}

// ====== INICIALIZACIÓN ======

document.addEventListener('DOMContentLoaded', () => {
    // Agregar estilos para los botones de cantidad
    const style = document.createElement('style');
    style.textContent = `
        .cantidad-control {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .btn-cantidad {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            border: 1px solid #ddd;
            background: white;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            transition: all 0.3s ease;
        }
        .btn-cantidad:hover {
            background: #f0f0f0;
            transform: scale(1.1);
        }
        .btn-cantidad.menos {
            color: #e74c3c;
        }
        .btn-cantidad.mas {
            color: #2ecc71;
        }
        .cantidad {
            font-weight: bold;
            min-width: 30px;
            text-align: center;
        }
    `;
    document.head.appendChild(style);
});