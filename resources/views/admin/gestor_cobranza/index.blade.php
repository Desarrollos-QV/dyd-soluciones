@extends('layouts.app')
@section('title')
    Gestor de cobranza
@endsection
@section('content')
    <div class="container-fluid py-4">
        <!-- Header -->
        <div class="row mb-4 align-items-center">
            <div class="col-md-7">
                <h1 class="h3 fw-bold text-dark mb-1">
                    <i class="feather icon-handshake"></i> Gestor de Cobranza
                </h1>
                <p class="text-muted small mb-0">Gestiona pagos, deudas e ingresos de la plataforma</p>
            </div>
            <div class="col-md-5 text-md-end mt-3 mt-md-0">
                <button type="button"
                    class="btn {{ ($alertsActive ?? false) ? 'btn-danger' : 'btn-outline-success' }} btn-sm me-2 mr-1"
                    onclick="toggleGlobalAlerts()" id="btnToggleGlobalAlerts"
                    title="Activar o desactivar alertas automáticas de manera general"
                    data-toggle="tooltip" data-placement="top">
                    <i class="feather {{ ($alertsActive ?? false) ? 'icon-bell-off' : 'icon-bell' }}"></i>
                    <span>{{ ($alertsActive ?? false) ? 'Desactivar Alertas' : 'Activar Alertas' }}</span>
                </button>
                <button type="button" class="btn btn-outline-primary btn-sm me-2 mr-1" onclick="sincronizarCobranza()" id="btnSync"
                    title="Sincronizar fechas de cobro desde unidades" data-toggle="tooltip" data-placement="top">
                    <i class="feather icon-refresh-cw"></i> Sincronizar Unidades
                </button>
                <button type="button" class="btn btn-primary btn-sm" data-toggle="modal" data-target="#modalNuevaCobranza"
                    title="Registrar nuevo cobro manual" data-toggle="tooltip" data-placement="top">
                    <i class="feather icon-plus"></i> Nueva Cobranza
                </button>
            </div>
        </div>

        <!-- Cards Resumen -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <p class="text-muted small mb-1">Total Deuda</p>
                                <h4 class="text-danger fw-bold">$<span
                                        id="totalDeuda">{{ number_format($totalDeuda, 2) }}</span></h4>
                            </div>
                            <i class="feather icon-alert-circle text-danger" style="font-size: 2rem; opacity: 0.5;"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <p class="text-muted small mb-1">Pagos Procesados</p>
                                <h4 class="text-success fw-bold"><span id="totalPagos">{{ $pagosprocesados }}</span></h4>
                            </div>
                            <i class="feather icon-check-circle text-success" style="font-size: 2rem; opacity: 0.5;"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <p class="text-muted small mb-1">Ingresos Registrados</p>
                                <h4 class="text-info fw-bold">$<span
                                        id="totalIngresos">{{ number_format($ingresosRegistrados, 2) }}</span></h4>
                            </div>
                            <i class="feather icon-arrow-up text-info" style="font-size: 2rem; opacity: 0.5;"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <p class="text-muted small mb-1">Clientes Morosos</p>
                                <h4 class="text-warning fw-bold"><span id="clientesMorosos">{{ $clientesMorosos }}</span>
                                </h4>
                            </div>
                            <i class="feather icon-user-x text-warning" style="font-size: 2rem; opacity: 0.5;"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Barra de Búsqueda y Filtros -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-4">
                        <input type="text" class="form-control" id="searchInput" placeholder="Buscar por cliente...">
                    </div>
                    <div class="col-md-2">
                        <select class="form-select" id="filterStatus">
                            <option value="">-- Estado --</option>
                            <option value="pending">Pendiente</option>
                            <option value="overdue">Vencido</option>
                            <option value="paid">Pagado</option>
                        </select>
                    </div>
                    <!-- Date Range Filters -->
                    <div class="col-md-2">
                        <input type="date" class="form-control" id="dateFrom" placeholder="Desde">
                    </div>
                    <div class="col-md-2">
                        <input type="date" class="form-control" id="dateTo" placeholder="Hasta">
                    </div>

                    <div class="col-md-2">
                        <button class="btn btn-outline-secondary w-100" onclick="limpiarFiltros()">
                            <i class="feather icon-refresh-cw"></i> Limpiar
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tabla de Cobranzas -->
        <div class="card border-0 shadow-sm">
            <div class="table-responsive" id="tablaResultados">
                <!-- Aquí se cargan los datos vía AJAX -->
                @include('admin.gestor_cobranza.table', ['data' => $data])
            </div>
        </div>
    </div>


    <!-- Modal Lateral - Información del Cliente -->
    <div class="modal fade" id="clienteModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content border-0">
                <div class="modal-header bg-light border-bottom">
                    <h5 class="modal-title fw-bold text-uppercase" id="clienteNombre">Información del Cliente</h5>
                    <button type="button" class="btn-close" data-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <ul class="nav nav-tabs mb-4" role="tablist">
                        <li class="nav-item">
                            <a class="nav-link active" data-toggle="tab" href="#tabCliente">Datos</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" data-toggle="tab" href="#tabServicios">Servicios</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" data-toggle="tab" href="#tabHistorial">Historial</a>
                        </li>
                    </ul>

                    <div class="tab-content">
                        <!-- Tab Datos -->
                        <div id="tabCliente" class="tab-pane fade show active">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <p class="text-muted small mb-1">Nombre</p>
                                    <p class="fw-bold" id="clienteNombreVal">-</p>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <p class="text-muted small mb-1">Contrato</p>
                                    <p class="fw-bold" id="clienteDoc">-</p>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <p class="text-muted small mb-1">Consesión</p>
                                    <p class="fw-bold" id="clienteconsesion">-</p>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <p class="text-muted small mb-1">Factura</p>
                                    <p class="fw-bold" id="clienteFactura">-</p>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <p class="text-muted small mb-1">Dirección</p>
                                    <p class="fw-bold small" id="clienteDireccion">-</p>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <p class="text-muted small mb-1">Estado</p>
                                    <span class="badge bg-success" id="clienteEstado">Activo</span>
                                </div>
                            </div>
                        </div>


                        <!-- Tab Servicios -->
                        <div id="tabServicios" class="tab-pane fade">
                            <div id="serviciosContainer">
                                <p class="text-muted text-center">Cargando servicios...</p>
                            </div>
                        </div>

                        <!-- Tab Historial -->
                        <div id="tabHistorial" class="tab-pane fade">
                            <div id="historialContainer">
                                <p class="text-muted text-center">Cargando historial...</p>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cerrar</button>
                    <button type="button" class="btn btn-primary" onclick="enviarNotificacion()">
                        <i class="fas fa-bell"></i> Enviar Notificación
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Enviar Notificación -->
    <div class="modal fade" id="notificacionModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content border-0">
                <div class="modal-header bg-light border-bottom">
                    <h5 class="modal-title fw-bold">Enviar Notificación de Pago</h5>
                    <button type="button" class="btn-close" data-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-4 bg-white border p-3 rounded shadow-sm">
                        <label class="form-label fw-bold text-primary"><i class="feather icon-phone"></i> Teléfono de Notificación (WhatsApp/SMS)</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light"><i class="feather icon-smartphone"></i></span>
                            <input type="text" class="form-control" id="clienteTelefonoNotif" placeholder="Teléfono del cliente">
                            <button class="btn btn-primary" type="button" onclick="actualizarTelefonoCliente()">Actualizar <i class="feather icon-save"></i></button>
                        </div>
                        <small class="text-muted d-block mt-1">Revise y/o actualice el teléfono antes de enviar la notificación.</small>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">Seleccionar medio de envío</label>
                        <div class="form-check pl-4">
                            <input class="form-check-input" type="radio" name="envioMedio" id="envioEmail" value="email"
                                checked>
                            <label class="form-check-label" for="envioEmail">
                                <i class="feather icon-mail"></i> Correo Electrónico
                            </label>
                        </div>
                        <div class="form-check pl-4">
                            <input class="form-check-input" type="radio" name="envioMedio" id="envioWp" value="whatsapp">
                            <label class="form-check-label" for="envioWp">
                                <i class="feather icon-message-circle"></i> WhatsApp
                            </label>
                        </div>
                        <div class="form-check pl-4">
                            <input class="form-check-input" type="radio" name="envioMedio" id="envioSms" value="sms">
                            <label class="form-check-label" for="envioSms">
                                <i class="feather icon-phone"></i> SMS
                            </label>
                        </div>
                    </div>
                    <div class="mb-3" id="custom_message_container">
                        <label class="form-label fw-bold">Mensaje</label>
                        <textarea class="form-control" id="mensajeNotificacion" rows="4"
                            placeholder="Escriba el mensaje...">Estimado cliente, le recordamos que su pago se encuentra vencido. Por favor, regularice su situación.</textarea>
                    </div>
                    
                    <div class="mb-3" id="whatsapp_template_container" style="display: none;">
                        <label class="form-label fw-bold">Mensaje</label>
                        <div class="alert alert-info">
                            <p>Se usará la plantilla <strong>reminder_pay</strong> para los mensajes de WhatsApp.</p>
                            <a href="https://business.facebook.com/latest/whatsapp_manager/template_details/?business_id=1474122813130436&tab=template-details&childRoute=CAPI&id=831040500045195&nav_ref=whatsapp_manager&asset_id=1461526848422681" target="_blank" class="btn btn-primary mt-2">
                                <i class="feather icon-external-link"></i> Ver plantilla en uso
                            </a>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-primary" onclick="enviarNotificacionConfirm()">
                        <i class="feather icon-send"></i> Enviar
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Nueva Cobranza Directa -->
    <div class="modal fade" id="modalNuevaCobranza" tabindex="-1" aria-labelledby="modalNuevaCobranzaLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-light border-bottom">
                    <h5 class="modal-title fw-bold" id="modalNuevaCobranzaLabel">Registrar Nueva Cobranza</h5>
                    <button type="button" class="btn-close" data-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="formNuevaCobranza">
                    @csrf
                    <div class="modal-body p-4">
                        <div class="mb-3">
                            <label for="new_cob_cliente_id" class="form-label fw-bold">Cliente <span class="text-danger">*</span></label>
                            <select name="cliente_id" id="new_cob_cliente_id" class="form-select" required>
                                <option value="">-- Seleccionar Cliente --</option>
                                @foreach($clientes as $cli)
                                    <option value="{{ $cli->id }}">{{ $cli->nombre }} ({{ $cli->empresa ?? 'Particular' }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="new_cob_unidad_id" class="form-label fw-bold">Unidad Vehicular (Opcional)</label>
                            <select name="unidad_id" id="new_cob_unidad_id" class="form-select">
                                <option value="">-- Sin unidad / General --</option>
                                @foreach($unidades as $u)
                                    <option value="{{ $u->id }}" data-cliente="{{ $u->cliente_id }}">
                                        {{ $u->economico }} - {{ $u->placa }} ({{ $u->cliente?->nombre }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="new_cob_due_date" class="form-label fw-bold">Fecha de Cobro / Vencimiento <span class="text-danger">*</span></label>
                            <input type="date" name="due_date" id="new_cob_due_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                        </div>
                        <div class="mb-3">
                            <label for="new_cob_amount" class="form-label fw-bold">Monto a Cobrar ($) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" name="amount" id="new_cob_amount" class="form-control" placeholder="Ej: 350.00" required>
                        </div>
                    </div>
                    <div class="modal-footer border-top">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary" id="btnGuardarCobranza">
                            <i class="feather icon-save"></i> Guardar Cobranza
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@section('js')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            initTooltips();
            cargarDatos();
            setupEventListeners();
        });

        function initTooltips() {
            if (typeof $ !== 'undefined' && $.fn.tooltip) {
                $('[data-toggle="tooltip"]').tooltip('dispose').tooltip({
                    trigger: 'hover',
                    container: 'body'
                });
            }
        }

        function setupEventListeners() {
            // Debounce for search input
            let timeout = null;
            document.getElementById('searchInput').addEventListener('keyup', function (e) {
                clearTimeout(timeout);
                timeout = setTimeout(function () {
                    cargarDatos();
                }, 500);
            });

            document.getElementById('filterStatus').addEventListener('change', cargarDatos);
            document.getElementById('dateFrom').addEventListener('change', cargarDatos);
            document.getElementById('dateTo').addEventListener('change', cargarDatos);

            // Toggle for WhatsApp template info
            const envioRadios = document.querySelectorAll('input[name="envioMedio"]');
            const customMessageContainer = document.getElementById('custom_message_container');
            const whatsappTemplateContainer = document.getElementById('whatsapp_template_container');

            function toggleModalMessageView() {
                const selectedMedio = document.querySelector('input[name="envioMedio"]:checked');
                if (selectedMedio && selectedMedio.value === 'whatsapp') {
                    customMessageContainer.style.display = 'none';
                    whatsappTemplateContainer.style.display = 'block';
                } else {
                    customMessageContainer.style.display = 'block';
                    whatsappTemplateContainer.style.display = 'none';
                }
            }

            envioRadios.forEach(radio => {
                radio.addEventListener('change', toggleModalMessageView);
            });
            
            toggleModalMessageView();
        }

        function cargarDatos() {
            const route = "{{ route('collections.getCollecionAll') }}";

            $.ajax({
                url: route,
                method: "GET",
                data: {
                    search: $('#searchInput').val(),
                    status: $('#filterStatus').val(),
                    dateFrom: $('#dateFrom').val(),
                    dateTo: $('#dateTo').val(),
                },
                beforeSend: function () {
                    if (typeof $ !== 'undefined' && $.fn.tooltip) {
                        $('#tablaResultados [data-toggle="tooltip"]').tooltip('dispose');
                    }
                    $('#tablaResultados').html('<div class="d-flex justify-content-center py-5"><div class="spinner-border text-primary" role="status"></div></div>');
                },
                success: function (res) {
                    $('#tablaResultados').html(res.html);
                    initTooltips();
                },
                error: function (xhr) {
                    console.error('Error cargando datos');
                    $('#tablaResultados').html('<div class="alert alert-danger">Ocurrió un error al cargar los datos.</div>');
                }
            });
        }

        function limpiarFiltros() {
            document.getElementById('searchInput').value = '';
            document.getElementById('filterStatus').value = '';
            document.getElementById('dateFrom').value = '';
            document.getElementById('dateTo').value = '';
            cargarDatos();
        }

        function abrirModalCliente(btn) {
            const item = JSON.parse(btn.dataset.item);
            window.clienteNotifActual = item;
            const cliente = item.cliente;
            console.log(item)
            if (!cliente) return;

            const baseUrl = "{{ url('/') }}";
            const buildFileUrl = (path) => path.startsWith('http') ? path : `${baseUrl}/${path.replace(/^\/+/, '')}`;

            document.getElementById('clienteNombre').textContent = cliente.nombre || '-';
            document.getElementById('clienteNombreVal').textContent = cliente.nombre || '-';
            document.getElementById('clienteDoc').innerHTML = cliente.contrato ? `<a href="${buildFileUrl(cliente.contrato)}" target="_blank" class="text-decoration-none"><i class="feather icon-file-text"></i> Descargar</a>` : '<span class="text-muted">-</span>';
            document.getElementById('clienteconsesion').innerHTML = cliente.copia_consesion ? `<a href="${buildFileUrl(cliente.copia_consesion)}" target="_blank" class="text-decoration-none"><i class="feather icon-file-text"></i> Descargar</a>` : '<span class="text-muted">-</span>';
            document.getElementById('clienteFactura').innerHTML = cliente.copa_factura ? `<a href="${buildFileUrl(cliente.copa_factura)}" target="_blank" class="text-decoration-none"><i class="feather icon-file-text"></i> Descargar</a>` : '<span class="text-muted">-</span>';
            document.getElementById('clienteDireccion').textContent = cliente.direccion || '-';

            // Servicios
            const serviciosHTML = (cliente.asignaciones && cliente.asignaciones.length > 0)
                ? cliente.asignaciones.map(s => `
                        <div class="card mb-2 border-0 bg-light">
                            <div class="card-body p-3">
                                <div class="row align-items-center">
                                    <div class="col-md-7">
                                        <strong class="text-dark">${s.encargado_recibir || 'Sin encargado'}</strong><br>
                                        <small class="text-muted"><i class="feather icon-map-pin"></i> ${s.location || 'Sin ubicación'}</small>
                                    </div>
                                    <div class="col-md-5 text-end">
                                        <span class="badge bg-success">Activo</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    `).join('')
                : '<div class="text-center py-3"><p class="text-muted mb-0">No hay servicios asignados</p></div>';

            document.getElementById('serviciosContainer').innerHTML = serviciosHTML;

            // Historial Context
            document.getElementById('historialContainer').innerHTML = `
                        <div class="timeline-item mb-3">
                            <div class="card border-0 bg-light">
                                <div class="card-body p-3">
                                    <div class="d-flex justify-content-between">
                                        <strong>Cobro actual</strong>
                                        <span class="badge ${item.status === 'paid' ? 'bg-success' : 'bg-warning text-dark'}">${item.status}</span>
                                    </div>
                                    <small class="text-muted">Fecha vencimiento: ${item.due_date} - Monto: $${item.amount}</small>
                                </div>
                            </div>
                        </div>
                    `;

            new bootstrap.Modal(document.getElementById('clienteModal')).show();
        }

        function abrirModalNotificacion(btn) {
            if (btn && btn.dataset && btn.dataset.item) {
                window.clienteNotifActual = JSON.parse(btn.dataset.item);
            }
            if (!window.clienteNotifActual) return;
            
            const cliente = window.clienteNotifActual.cliente;
            document.getElementById('clienteTelefonoNotif').value = cliente ? (cliente.numero_contacto || '') : '';

            new bootstrap.Modal(document.getElementById('notificacionModal')).show();
        }

        function actualizarTelefonoCliente() {
            if (!window.clienteNotifActual) return;
            const item = window.clienteNotifActual;
            const telefono = document.getElementById('clienteTelefonoNotif').value;
            const route = `{{ url('collections') }}/${item.id}/update-phone`;

            $.ajax({
                url: route,
                method: "POST",
                data: {
                    _token: '{{ csrf_token() }}',
                    telefono: telefono
                },
                success: function (res) {
                    if (res.status == true) {
                        window.clienteNotifActual.cliente.numero_contacto = telefono;
                        if (typeof Swal !== 'undefined') {
                            Swal.fire({
                                title: 'Éxito',
                                text: res.message,
                                icon: 'success',
                                timer: 1500,
                                showConfirmButton: false
                            });
                        } else {
                            alert(res.message);
                        }
                    } else {
                        if (typeof Swal !== 'undefined') {
                            Swal.fire('Error', res.message, 'error');
                        } else {
                            alert(res.message);
                        }
                    }
                },
                error: function (err) {
                    if (typeof Swal !== 'undefined') {
                        Swal.fire('Error', 'No se pudo actualizar el teléfono', 'error');
                    } else {
                        alert('No se pudo actualizar el teléfono');
                    }
                }
            });
        }

        function enviarNotificacion() {
            abrirModalNotificacion();
        }

        function enviarNotificacionConfirm() {
            if (!window.clienteNotifActual) return;

            const item = window.clienteNotifActual;
            const route = `{{ url('collections') }}/${item.id}/notify`;
            const medio = document.querySelector('input[name="envioMedio"]:checked').value;
            const mensaje = document.getElementById('mensajeNotificacion').value;

            $.ajax({
                url: route,
                method: "POST",
                data: {
                    _token: '{{ csrf_token() }}',
                    id: item.id,
                    medio: medio,
                    mensaje: mensaje
                },
                success: function (res) {
                    new bootstrap.Modal(document.getElementById('notificacionModal')).hide();
                    if (typeof Swal !== 'undefined') {
                        Swal.fire('Enviado', 'Notificación enviada correctamente', 'success');
                    } else {
                        alert('Notificación enviada correctamente');
                    }
                },
                error: function (err) {
                    const fail = err.responseJSON;
                    console.error(fail);
                    if (typeof Swal !== 'undefined') {
                        Swal.fire('Error', fail.message, 'error');
                    } else {
                        alert('Error al enviar notificación');
                    }
                }
            });
        }

        function checkToPaid(item) {
            const executePay = () => {
                const route = `{{ url('collections') }}/${item}/pay`;

                $.ajax({
                    url: route,
                    method: "POST",
                    data: {
                        _token: '{{ csrf_token() }}',
                        'id': item
                    },
                    success: function (res) {
                        if (res.status == true) {
                            if (typeof Swal !== 'undefined') {
                                Swal.fire('Éxito', res.message, 'success').then(() => {
                                    cargarDatos();
                                });
                            } else {
                                alert(res.message);
                                cargarDatos();
                            }
                        }
                    },
                    error: function (err) {
                        if (typeof Swal !== 'undefined') {
                            Swal.fire('Error', 'No se pudo procesar el pago', 'error');
                        } else {
                            alert('Error al procesar pago');
                        }
                    }
                });
            };

            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    title: '¿Registrar pago?',
                    text: 'Se marcará la cobranza como pagada y se generará el ingreso en caja.',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#28a745',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: 'Sí, marcar pagado',
                    cancelButtonText: 'Cancelar'
                }).then((result) => {
                    if (result.isConfirmed || result.value) {
                        executePay();
                    }
                });
            } else {
                if (confirm('¿Desea marcar este cobro como pagado?')) {
                    executePay();
                }
            }
        }

        function undoPayment(item) {
            const executeUndo = () => {
                const route = `{{ url('collections') }}/${item}/undo-pay`;

                $.ajax({
                    url: route,
                    method: "POST",
                    data: {
                        _token: '{{ csrf_token() }}',
                        'id': item
                    },
                    success: function (res) {
                        if (res.status == true) {
                            if (typeof Swal !== 'undefined') {
                                Swal.fire({
                                    title: 'Pago revertido',
                                    text: res.message,
                                    icon: 'success',
                                    timer: 2000,
                                    showConfirmButton: false
                                });
                            } else {
                                alert(res.message);
                            }
                            cargarDatos();
                        } else {
                            if (typeof Swal !== 'undefined') {
                                Swal.fire('Error', res.message, 'error');
                            } else {
                                alert(res.message);
                            }
                        }
                    },
                    error: function (err) {
                        if (typeof Swal !== 'undefined') {
                            Swal.fire('Error', 'No se pudo deshacer el pago', 'error');
                        } else {
                            alert('No se pudo deshacer el pago');
                        }
                    }
                });
            };

            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    title: '¿Deshacer este pago?',
                    text: 'El estatus volverá a pendiente/vencido y se revertirá el registro de pago.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: 'Sí, deshacer',
                    cancelButtonText: 'Cancelar'
                }).then((result) => {
                    if (result.isConfirmed || result.value) {
                        executeUndo();
                    }
                });
            } else {
                if (confirm('¿Está seguro de que desea deshacer este pago?')) {
                    executeUndo();
                }
            }
        }

        // Exponer globalmente con alias para evitar cualquier 'ndoPayment is not defined'
        window.undoPayment = undoPayment;
        window.ndoPayment = undoPayment;

        function toggleGlobalAlerts() {
            const btn = document.getElementById('btnToggleGlobalAlerts');
            if (!btn) return;
            const originalHtml = btn.innerHTML;
            btn.disabled = true;

            fetch("{{ route('collections.toggleGlobalAlerts') }}", {
                method: "POST",
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                }
            })
            .then(res => res.json())
            .then(data => {
                btn.disabled = false;
                if (data.ok) {
                    if (data.alertsActive) {
                        btn.className = 'btn btn-danger btn-sm me-2 mr-1';
                        btn.innerHTML = '<i class="feather icon-bell-off"></i> <span>Desactivar Alertas</span>';
                    } else {
                        btn.className = 'btn btn-outline-success btn-sm me-2 mr-1';
                        btn.innerHTML = '<i class="feather icon-bell"></i> <span>Activar Alertas</span>';
                        $('.indicator').hide();
                    }
                    initTooltips();
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            icon: 'success',
                            title: data.alertsActive ? 'Alertas Activadas' : 'Alertas Desactivadas',
                            text: data.message,
                            timer: 2200,
                            showConfirmButton: false
                        });
                    }
                } else {
                    btn.innerHTML = originalHtml;
                    if (typeof Swal !== 'undefined') {
                        Swal.fire('Error', data.message || 'No se pudo actualizar el estado.', 'error');
                    }
                }
            })
            .catch(() => {
                btn.disabled = false;
                btn.innerHTML = originalHtml;
                if (typeof Swal !== 'undefined') {
                    Swal.fire('Error', 'Error de conexión con el servidor.', 'error');
                }
            });
        }

        function toggleRowAlert(id, isMuted) {
            fetch(`{{ url('collections') }}/${id}/toggle-alert`, {
                method: "POST",
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                }
            })
            .then(res => res.json())
            .then(data => {
                if (data.ok) {
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            icon: 'success',
                            title: data.alertsDisabled ? 'Alerta Desactivada' : 'Alerta Activada',
                            text: data.message,
                            timer: 1500,
                            showConfirmButton: false
                        });
                    }
                    cargarDatos();
                } else {
                    if (typeof Swal !== 'undefined') {
                        Swal.fire('Error', data.message || 'No se pudo cambiar el estado de la alerta.', 'error');
                    }
                }
            })
            .catch(() => {
                if (typeof Swal !== 'undefined') {
                    Swal.fire('Error', 'Error de conexión con el servidor.', 'error');
                }
            });
        }

        function sincronizarCobranza() {
            const btn = document.getElementById('btnSync');
            const originalText = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status"></span> Sincronizando...';

            fetch("{{ route('collections.sync') }}", {
                method: "POST",
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                }
            })
            .then(res => res.json())
            .then(data => {
                btn.disabled = false;
                btn.innerHTML = originalText;
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'success',
                        title: 'Sincronizado',
                        text: data.message,
                        timer: 2000,
                        showConfirmButton: false
                    });
                }
                cargarDatos();
            })
            .catch(err => {
                btn.disabled = false;
                btn.innerHTML = originalText;
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'No se pudo sincronizar la cobranza.'
                    });
                }
            });
        }

        // Filtro dinámico de unidades al seleccionar cliente
        const selectClienteCob = document.getElementById('new_cob_cliente_id');
        const selectUnidadCob = document.getElementById('new_cob_unidad_id');
        if (selectClienteCob && selectUnidadCob) {
            selectClienteCob.addEventListener('change', function () {
                const clienteId = this.value;
                Array.from(selectUnidadCob.options).forEach(opt => {
                    if (!opt.value) {
                        opt.hidden = false;
                        return;
                    }
                    const optCliente = opt.getAttribute('data-cliente');
                    if (!clienteId || optCliente === clienteId) {
                        opt.hidden = false;
                        opt.disabled = false;
                    } else {
                        opt.hidden = true;
                        opt.disabled = true;
                    }
                });
                selectUnidadCob.value = '';
            });
        }

        // Enviar nueva cobranza
        const formNuevaCobranza = document.getElementById('formNuevaCobranza');
        if (formNuevaCobranza) {
            formNuevaCobranza.addEventListener('submit', async function (e) {
                e.preventDefault();
                const btn = document.getElementById('btnGuardarCobranza');
                btn.disabled = true;
                btn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status"></span> Guardando...';

                const formData = new FormData(this);

                try {
                    const response = await fetch("{{ route('collections.store') }}", {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                        },
                        body: formData
                    });

                    const data = await response.json();
                    btn.disabled = false;
                    btn.innerHTML = '<i class="feather icon-save"></i> Guardar Cobranza';

                    if (response.ok && data.ok) {
                        $('#modalNuevaCobranza').modal('hide');
                        formNuevaCobranza.reset();
                        if (typeof Swal !== 'undefined') {
                            Swal.fire({
                                icon: 'success',
                                title: '¡Éxito!',
                                text: data.message,
                                timer: 2000,
                                showConfirmButton: false
                            });
                        }
                        cargarDatos();
                    } else {
                        let msg = data.message || 'Error al guardar la cobranza.';
                        if (data.errors) {
                            msg = Object.values(data.errors).flat().join('\n');
                        }
                        if (typeof Swal !== 'undefined') {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error de validación',
                                text: msg
                            });
                        } else {
                            alert(msg);
                        }
                    }
                } catch (error) {
                    btn.disabled = false;
                    btn.innerHTML = '<i class="feather icon-save"></i> Guardar Cobranza';
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error de conexión',
                            text: 'No se pudo conectar con el servidor.'
                        });
                    }
                }
            });
        }
    </script>
@endsection

@section('styles')
    <style>
        .btn-sm {
            padding: 0.25rem 0.5rem;
            font-size: 0.875rem;
        }

        .btn-outline-primary:hover i,
        .btn-outline-secondary:hover i,
        .btn-outline-info:hover i {
            opacity: 1;
        }

        .modal-lg {
            max-width: 900px;
        }

        .nav-tabs .nav-link {
            color: #6c757d;
            border: none;
            border-bottom: 2px solid transparent;
            transition: all 0.3s ease;
        }

        .nav-tabs .nav-link.active {
            color: #0d6efd;
            border-color: #0d6efd;
            background: none;
        }

        .card {
            transition: transform 0.2s, box-shadow 0.2s;
        }

        .card:hover {
            transform: translateY(-2px);
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.1) !important;
        }

        .feather {
            display: inline-block;
            vertical-align: -0.125em;
            width: 1em;
            height: 1em;
            stroke: currentColor;
            stroke-width: 2;
            stroke-linecap: round;
            stroke-linejoin: round;
            fill: none;
            margin-right: 0.25rem;
        }
    </style>
@endsection