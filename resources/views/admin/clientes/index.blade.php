@extends('layouts.app')
@section('title')
    Clientes
@endsection
@section('content')
    <nav class="page-breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ url('./') }}">Inicio</a></li>
            <li class="breadcrumb-item active" aria-current="page">Clientes</li>
        </ol>
    </nav>

    <div class="row">
        <div class="col-lg-12 grid-margin stretch-card">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h4>Lista de Clientes</h4> 
                    <div class="d-flex justify-content-between align-items-center">
                        <a href="{{ route('clientes.exportExcel') }}" class="btn btn-success btn-sm mr-3">
                            <i data-feather="download"></i> Exportar Excel
                        </a>
                        <button class="btn btn-danger btn-sm mr-3" id="delete_selected">
                            <i data-feather="trash-2"></i> Eliminar Selección
                        </button>
                        <a href="{{ route('clientes.create') }}" class="btn btn-primary btn-sm">
                            <i data-feather="plus"></i> Nuevo Cliente
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="dataTableResponsive" class="w-100 table table-bordered table-hover">
                            <thead class="table-light">
                                <tr>
                                    <th></th>
                                    <th>Identidad</th>
                                    <th>Imagen</th>
                                    <th>Identificación</th>
                                    <th>Nombre</th>
                                    <th>Dirección</th>
                                    <th>Contácto</th>
                                    <th>Contácto alterno</th>
                                    <th>Empresa</th>
                                    <th>Tipo de empresa</th>
                                    <th class="w-100 d-flex justify-content-end align-items-center">Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($clientes as $cliente)
                                    <tr @if (!App\Models\Cliente::checkDocuments($cliente->id)) class="table-warning" @endif>
                                        <td>
                                            <input type="checkbox" id="select_element_{{ $cliente->id }}" name="select_element_{{ $cliente->id }}">
                                        </td>
                                        <td>
                                            {{-- Agregamos una imagen Avatar segun su identidad --}}
                                            @if ($cliente->sex == 'male')
                                                <img src="{{ asset('assets/images/men.png') }}"
                                                    alt="Imagen de {{ $cliente->nombre }}">
                                            @elseif ($cliente->sex == 'female')
                                                <img src="{{ asset('assets/images/women.jpg') }}"
                                                    alt="Imagen de {{ $cliente->nombre }}">
                                            @else
                                                <img src="{{ asset('assets/images/placeholder.jpg') }}"
                                                    alt="Sin Imagen">
                                            @endif
                                        </td>
                                        <td>
                                            @if ($cliente->avatar != null)
                                                <a href="{{ asset($cliente->avatar) }}" target="_blank">
                                                    <img src="{{ asset($cliente->avatar) }}" alt="Imagen de {{ $cliente->nombre }}">
                                                </a>
                                            @else
                                                <img src="{{ asset('assets/images/placeholder.jpg') }}"
                                                    alt="Sin Imagen">
                                            @endif
                                        </td>
                                        <td>
                                            @if ($cliente->identificacion != null)
                                            <a href="{{ asset($cliente->identificacion) }}" target="_blank">
                                                @if(Str::endsWith(strtolower($cliente->identificacion), '.pdf'))
                                                    <span class="badge bg-danger text-white mb-1 d-inline-block"><i data-feather="file-text"></i> PDF Frontal</span>
                                                @else
                                                    <img src="{{ asset($cliente->identificacion) }}"
                                                        alt="Frontal de {{ $cliente->nombre }}"
                                                        style="border-radius: 12px !important">
                                                @endif
                                            </a>
                                            @endif
                                            @if ($cliente->identificacion_trasera != null)
                                            <a href="{{ asset($cliente->identificacion_trasera) }}" target="_blank">
                                                @if(Str::endsWith(strtolower($cliente->identificacion_trasera), '.pdf'))
                                                    <span class="badge bg-danger text-white mb-1 d-inline-block"><i data-feather="file-text"></i> PDF Trasera</span>
                                                @else
                                                    <img src="{{ asset($cliente->identificacion_trasera) }}"
                                                        alt="Trasera de {{ $cliente->nombre }}"
                                                        style="border-radius: 12px !important">
                                                @endif
                                            </a>
                                            @endif
                                            @if ($cliente->identificacion == null && $cliente->identificacion_trasera == null)
                                                <img src="{{ asset('assets/images/placeholder.jpg') }}"
                                                    alt="Sin Imagen">
                                            @endif
                                        </td>
                                        <td>{{ ucwords($cliente->nombre) }}</td>
                                        <td>{{ $cliente->direccion }}</td>
                                        <td>{{ $cliente->numero_contacto ?? 'Indefinido' }}</td>
                                        <td>{{ $cliente->numero_alterno ?? 'Indefinido' }}</td>
                                        <td>{{ $cliente->empresa }}</td>
                                        <td>{{ $cliente->tipo_empresa }}</td>
                                        <td class="d-flex justify-content-end">
                                            <div class="btn-group">
                                                <button type="button" class="btn btn-primary dropdown-toggle"
                                                    data-toggle="dropdown" aria-haspopup="true"
                                                    aria-expanded="false">Opciones</button>
                                                <div class="dropdown-menu">
                                                    <a class="dropdown-item"
                                                        href="{{ route('clientes.show', $cliente->id) }}">
                                                        <i data-feather="eye" class="icon-sm mr-2"></i> Ver detalles
                                                    </a>
                                                    <a class="dropdown-item"
                                                        href="{{ route('clientes.edit', $cliente->id) }}">
                                                        <i data-feather="edit-2" class="icon-sm mr-2"></i> Editar
                                                    </a>
                                                    <a class="dropdown-item"
                                                        href="{{ route('clientes.downloadDocs', $cliente->id) }}">Descargar
                                                        Zip de Documentos</a>
                                                    <hr />
                                                    <form action="{{ route('clientes.destroy', $cliente) }}" method="POST"
                                                        style="display:inline-block;">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button class="btn btn-sm dropdown-item"
                                                            type="submit">Eliminar</button>
                                                    </form>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection


@section('js')
    <script>
        $(document).ready(function() {
            const table = $('#dataTableResponsive').DataTable({
                responsive: true,
            });

            // Limpiamos todos los Checkbox al cargar la tabla
            $("input[type='checkbox']").prop('checked', false);

            // Detectamos el clic en cualquier fila de la tabla
            table.on('click', 'input[type="checkbox"]', function(e) {
                let classList = e.currentTarget.parentElement.parentElement.classList;
                classList.toggle('selected');
            });

            // Manejar el clic en el botón de eliminar prospectos seleccionados
            $('#delete_selected').on('click', function() {
                let selectedProspectIds = [];
                table.rows('.selected').every(function(rowIdx, tableLoop, rowLoop) {
                    let prospectId = $(this.node()).find('input[type="checkbox"]').attr('id')
                        .replace('select_element_', '');
                    selectedProspectIds.push(prospectId);
                });

                if (selectedProspectIds.length === 0) {
                    alertSwwet('Error', 'No hay Elementos seleccionados para eliminar.');
                    return;
                }

                // Confirmar la eliminación
                if (!confirm(
                        `¿Estás seguro de que deseas eliminar ${selectedProspectIds.length} Elemento(s)?`
                        )) {
                    return;
                }

                // Enviar la solicitud AJAX para eliminar los prospectos seleccionados
                $.ajax({
                    url: '{{ route('clientes.bulkDelete') }}',
                    method: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}',
                        ids: selectedProspectIds
                    },
                    success: function(response) {
                        if (response.ok) {
                            alertSwwet('Éxito', response.message);
                            // Recargar la página o eliminar las filas de la tabla
                            location.reload();
                        } else {
                            alertSwwet('Error', response.message);
                        }
                    },
                    error: function(xhr) {
                        alertSwwet('Error', 'Ocurrió un error al eliminar los prospectos.');
                    }
                });
            });
        });
    </script>
@endsection
