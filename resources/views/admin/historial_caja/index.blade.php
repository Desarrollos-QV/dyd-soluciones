@extends('layouts.app')
@section('title')
    Historial de Caja y Administración
@endsection
@section('content')
    <nav class="page-breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ url('./') }}">Inicio</a></li>
            <li class="breadcrumb-item active" aria-current="page">Historial de Caja y Administración</li>
        </ol>
    </nav>

    <div class="row">
        <div class="col-lg-12">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h4 class="mb-0">Caja y Administración</h4>
                <a href="javascript:void(0)" class="btn btn-primary btn-sm" data-toggle="modal"
                    data-target="#addMovementModal">
                    <i data-feather="plus"></i> Nuevo Movimiento
                </a>
            </div>
        </div>

        <!-- Agregar Ingresos, Egresos y Sumatoria en 3 Cards -->
        <!-- Cards de Totales -->
        <div class="col-md-4 grid-margin stretch-card">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-baseline">
                        <h6 class="card-title mb-0">Total Ingresos</h6>
                    </div>
                    <div class="row">
                        <div class="col-12 mt-2">
                            <h3 class="mb-2 text-success">${{ number_format($totalIngresos, 2) }}</h3>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4 grid-margin stretch-card">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-baseline">
                        <h6 class="card-title mb-0">Total Egresos</h6>
                    </div>
                    <div class="row">
                        <div class="col-12 mt-2">
                            <h3 class="mb-2 text-danger">${{ number_format($totalEgresos, 2) }}</h3>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4 grid-margin stretch-card">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-baseline">
                        <h6 class="card-title mb-0">Balance Total</h6>
                    </div>
                    <div class="row">
                        <div class="col-12 mt-2">
                            <h3 class="mb-2 {{ $totalBalance >= 0 ? 'text-primary' : 'text-danger' }}">
                                ${{ number_format($totalBalance, 2) }}
                            </h3>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-12 grid-margin stretch-card">
            <div class="card">
                <div class="card-body">
                    <form method="GET" class="row align-items-center g-2 mb-4">
                        <div class="col-md-2">
                            <label for="fecha_inicio">Fecha Inicio</label>
                            <input type="date" name="fecha_inicio" class="form-control"
                                value="{{ request('fecha_inicio') }}">
                        </div>

                        <div class="col-md-2">
                            <label for="fecha_fin">Fecha Fin</label>
                            <input type="date" name="fecha_fin" class="form-control" value="{{ request('fecha_fin') }}">
                        </div>

                        <div class="col-md-2">
                            <label for="tipo">Tipo</label>
                            <select name="tipo" class="form-select">
                                <option value="">Todos</option>
                                <option value="ingreso" {{ request('tipo') == 'ingreso' ? 'selected' : '' }}>Ingreso
                                </option>
                                <option value="egreso" {{ request('tipo') == 'egreso' ? 'selected' : '' }}>Egreso</option>
                            </select>
                        </div>

                        <div class="col-md-2 mt-4">
                            <button class="btn btn-success">Filtrar</button>
                        </div>

                        <div class="col-md-4" style="display: flex;justify-content: end; gap: 5px;">
                            <a href="{{ route('historial-caja.exportarExcel', ['fecha_inicio' => request('fecha_inicio'), 'fecha_fin' => request('fecha_fin'), 'tipo' => request('tipo')]) }}" class="btn btn-info text-white">
                                <i data-feather="download"></i> Descargar Excel
                            </a>
                        </div>
                    </form>

                    <table class="table table-striped align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Fecha</th>
                                <th>Tipo</th>
                                <th>Concepto</th>
                                <th>Método de Pago</th>
                                <th>Monto</th>
                                <th>Autorizado por</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($historial as $item)
                                <tr>
                                    <td>{{ $item->fecha }}</td>
                                    <td>
                                        <span class="badge bg-{{ $item->tipo == 'ingreso' ? 'success' : 'danger' }} text-white">
                                            {{ ucfirst($item->tipo) }}
                                        </span>
                                    </td>
                                    <td>{{ $item->concepto }}</td>
                                    <td>{{ $item->metodo_pago ?? '- Sin Especificar' }}</td>
                                    <td>${{ $item->monto }}</td>
                                    <td>{{ $item->Autoriza ? ucfirst($item->Autoriza->name . ' ' . $item->Autoriza->lastname) : '-' }}</td>
                                    <td>
                                        <a href="javascript:void(0)" data-id="{{ $item->id }}"
                                            class="btn btn-warning btn-sm btnEdit">Editar</a>
                                        <form method="POST" action="{{ route('historial-caja.destroy', $item) }}"
                                            class="d-inline">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-danger btn-sm"
                                                onclick="return confirm('¿Eliminar registro?')">Eliminar</button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>

                    <div class="mt-3">
                        {{ $historial->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ModalBox para agregar nuevo movimiento -->
    <div class="modal fade" id="addMovementModal" tabindex="-1" aria-labelledby="addMovementModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="addMovementModalLabel">Agregar Nuevo Movimiento</h5>
                    <button type="button" class="btn-close" data-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" id="createMovementModal">
                    @csrf
                    <input type="hidden" name="movement" value="">
                    <div class="modal-body">
                        <div class="form-group">
                            <div class="row">
                                <div class="col-lg-6">
                                    <div class="mb-3">
                                        <label for="number">Monto <span class="text-danger">*</span></label>
                                        <input name="monto" class="form-control mb-4 mb-md-0" step="0.01"
                                            data-inputmask="'alias': 'currency'" required />
                                    </div>
                                </div>
                                <div class="col-lg-6">
                                    <div class="mb-3">
                                        <label for="tipo">Tipo de Movimiento <span class="text-danger">*</span></label>
                                        <select name="tipo" id="tipo" class="form-select" required>
                                            <option value="">Seleccion un elemento</option>
                                            <option value="ingreso">Ingreso</option>
                                            <option value="egreso">Egreso</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
 
                            <div class="row">
                                <div class="col-lg-6">
                                    <div class="mb-3">
                                        <label for="date">Fecha <span class="text-danger">*</span></label>
                                        <input type="date" name="fecha" class="form-control" required>
                                    </div>
                                </div>
                                <div class="col-lg-6">
                                    <div class="mb-3">
                                        <label for="time">Hora <span class="text-danger">*</span></label>
                                        <input type="time" name="hora" class="form-control" required>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-lg-6">
                                    <div class="mb-3">
                                        <label for="autorizado_por">Quien lo autoriza</label>
                                        <select name="autorizado_por" id="autorizado_por" class="form-select">
                                            <option value="">Seleccion un elemento</option>
                                            <option value="1">SuperAdmin <sub>(SuperAdmin)</sub> </option>
                                            @foreach ($administradores as $admin)
                                                <option value="{{ $admin->id }}">
                                                    {{ $admin->name }} <sub>({{ $admin->role }})</sub>
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <div class="col-lg-6">
                                    <div class="mb-3">
                                        <label for="solicitado_por">Quien lo solicita</label>
                                        <select name="solicitado_por" id="solicitado_por" class="form-select">
                                            <option value="">Seleccion un elemento</option>
                                            @foreach ($tecnicos as $tecns)
                                                <option value="{{ $tecns->id }}">
                                                    {{ $tecns->name }} <sub>({{ $tecns->role }})</sub>
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                            </div>
                        

                            <div class="row">
                                <div class="col-lg-12">
                                    <div class="mb-3">
                                        <label for="descripcion">Descripción de lo adquirido <span class="text-danger">*</span></label>
                                        <textarea name="descripcion" id="descripcion" class="form-control" maxlength="250" rows="4"
                                            placeholder="Describe lo que se adquiere (ej. Luz, Renta, Sueldos, Internet...)" required></textarea>
                                    </div>
                                </div>
                                <div class="col-lg-12">
                                    <div class="mb-3">
                                        <label for="motivo">Motivo <span class="text-danger">*</span></label>
                                        <textarea name="motivo" id="motivo" class="form-control" maxlength="250" rows="3"
                                            placeholder="Describe el motivo del movimiento" required></textarea>
                                    </div>
                                </div>
                            </div>

                            <div class="row border-top pt-3 mt-2" id="modal_recurring_wrapper">
                                <div class="col-12 mb-2">
                                    <div class="form-check form-switch pl-4">
                                        <input class="form-check-input" type="checkbox" id="modal_is_recurring" name="is_recurring" value="1">
                                        <label class="form-check-label font-weight-bold text-primary" for="modal_is_recurring">
                                            ¿Cargo recurrente automático? <small class="text-muted">(Sueldos, Renta, Luz, Agua, Internet...)</small>
                                        </label>
                                    </div>
                                </div>
                                <div class="col-lg-6 mb-2 recurring-modal-field" style="display: none;">
                                    <label for="modal_frecuencia" class="form-label">Frecuencia</label>
                                    <select name="frecuencia" id="modal_frecuencia" class="form-select">
                                        <option value="mensual">Mensual</option>
                                        <option value="quincenal">Quincenal (Cada 15 días)</option>
                                        <option value="semanal">Semanal</option>
                                        <option value="bimestral">Bimestral</option>
                                        <option value="anual">Anual</option>
                                    </select>
                                </div>
                                <div class="col-lg-6 mb-2 recurring-modal-field" style="display: none;">
                                    <label for="modal_proxima_fecha" class="form-label">Próximo cobro automático</label>
                                    <input type="date" name="proxima_fecha" id="modal_proxima_fecha" class="form-control">
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="submit" class="btn btn-primary">Guardar</button>
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@section('js')
    <script src="{{ asset('assets/vendors/bootstrap-maxlength/bootstrap-maxlength.min.js') }}"></script>
    <script src="{{ asset('assets/vendors/inputmask/jquery.inputmask.min.js') }}"></script>
    <script src="{{ asset('assets/js/inputmask.js') }}"></script>
    <script>
        $(document).ready(function() {
            $('[data-target="#addMovementModal"]').on('click', function() {
                $("#addMovementModal input[name='movement']").val('');
                $('#createMovementModal')[0].reset();
                $('#modal_recurring_wrapper').show();
                $('.recurring-modal-field').hide();
            });

            function updateModalNextDate() {
                const fecha = $('#createMovementModal input[name="fecha"]').val();
                if (!fecha || !$('#modal_is_recurring').is(':checked')) return;
                const d = new Date(fecha + 'T00:00:00');
                const freq = $('#modal_frecuencia').val();
                if (freq === 'semanal') d.setDate(d.getDate() + 7);
                else if (freq === 'quincenal') d.setDate(d.getDate() + 15);
                else if (freq === 'bimestral') d.setMonth(d.getMonth() + 2);
                else if (freq === 'anual') d.setFullYear(d.getFullYear() + 1);
                else d.setMonth(d.getMonth() + 1);
                const yyyy = d.getFullYear();
                const mm = String(d.getMonth() + 1).padStart(2, '0');
                const dd = String(d.getDate()).padStart(2, '0');
                $('#modal_proxima_fecha').val(`${yyyy}-${mm}-${dd}`);
            }

            $('#modal_is_recurring').on('change', function() {
                if ($(this).is(':checked')) {
                    $('.recurring-modal-field').show();
                    if (!$('#modal_proxima_fecha').val()) {
                        updateModalNextDate();
                    }
                } else {
                    $('.recurring-modal-field').hide();
                }
            });
            $('#modal_frecuencia').on('change', updateModalNextDate);

            /**
             * Guardar nuevo movimiento via AJAX
             */
            $('#createMovementModal').on('submit', function(event) {
                event.preventDefault();
                var form = $(this);
                let id = $("#addMovementModal input[name='movement']").val();
                const url    = id ? 'historial-caja/' + id : "{{ route('gastos.store') }}";
                const method = id ? 'PUT' : 'POST';
                console.log(url, method);
                fetch(url, {
                        method: method,
                        headers: {
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                        },
                        credentials: 'same-origin',
                        body: JSON.stringify({
                            monto: form.find('input[name="monto"]').val(),
                            tipo: form.find('select[name="tipo"]').val(),
                            fecha: form.find('input[name="fecha"]').val(),
                            hora: form.find('input[name="hora"]').val(),
                            autorizado_por: form.find('select[name="autorizado_por"]').val(),
                            solicitado_por: form.find('select[name="solicitado_por"]').val(),
                            descripcion: form.find('textarea[name="descripcion"]').val(),
                            motivo: form.find('textarea[name="motivo"]').val(),
                            is_recurring: $('#modal_is_recurring').is(':checked') ? 1 : 0,
                            frecuencia: $('#modal_frecuencia').val(),
                            proxima_fecha: $('#modal_proxima_fecha').val(),
                        })
                    })
                   .then(async res => {
                        const data = await res.json().catch(() => ({}));
                        if (res.ok && data.ok !== false) {
                            Swal.fire(
                                'Éxito',
                                data.message || 'Movimiento guardado correctamente.',
                                'success'
                            ).then(() => location.reload());
                        } else {
                            let msg = data.message || 'Hubo un problema al guardar el movimiento.';
                            if (data.errors) {
                                msg = Object.values(data.errors).flat().join('\n');
                            }
                            Swal.fire(
                                'Error de validación',
                                msg,
                                'error'
                            );
                        }
                    })
                    .catch(err => {
                        Swal.fire(
                            'Error',
                            'Error de conexión al guardar el movimiento. Por favor, inténtelo de nuevo.',
                            'error'
                        );
                    });
                
            });

            /**
             * Editar movimiento
             */
            $('.btnEdit').on('click', function() {
                let id = $(this).attr('data-id');
                let route = 'historial-caja/getElement/' + id;
                
                $.ajax({
                    url: route,
                    method: 'GET',
                    success: function(response) {
                        console.log(response);
                        if(response.status !== 'success'){
                            alert('Error al obtener los datos del movimiento.');
                            return;
                        }

                        let data = response.data;
                        $("#addMovementModal input[name='movement']").val(data.id);
                        // Rellenar el formulario del modal con los datos obtenidos
                        $('#addMovementModal input[name="monto"]').val(data.monto);
                        $('#addMovementModal select[name="tipo"]').val(data.tipo);
                        $('#addMovementModal input[name="fecha"]').val(data.fecha);
                        $('#addMovementModal input[name="hora"]').val(data.hora);
                        $('#addMovementModal select[name="autorizado_por"]').val(data.autorizado_por);
                        $('#addMovementModal select[name="solicitado_por"]').val(data.solicitado_por);
                        $('#addMovementModal textarea[name="descripcion"]').val(data.descripcion);
                        $('#addMovementModal textarea[name="motivo"]').val(data.motivo);
                        $('#modal_recurring_wrapper').hide();
                        // Mostrar el modal
                        $('#addMovementModal').modal('show');
                    },
                    error: function(xhr) {
                        alert('Error al cargar el formulario de edición. Por favor, inténtelo de nuevo.');
                    }
                });
                
            });
                
        });
    </script>
@endsection
