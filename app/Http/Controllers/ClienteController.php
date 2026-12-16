<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Cliente;
use App\Exports\ClientesExport;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;


use Illuminate\Support\Facades\Auth;
class ClienteController extends Controller
{

    public function index()
    {
        $clientes = Cliente::orderBy('created_at', 'DESC')->with([
            'unidades',
            'unidades.simcontrol',
            'unidades.inventario'
        ])->get();

        

        return view('admin.clientes.index', compact('clientes'));
    }

    public function create(Cliente $cliente)
    {
        return view('admin.clientes.create', compact('cliente'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'nombre' => 'required',
            'email' => 'nullable|email|max:255',
            'sex' => 'required',
            'direccion' => 'required',
            'numero_contacto' => 'required',
            'numero_alterno' => 'nullable',
            'tipo_empresa' => 'required',
            'empresa' => 'required',
            'direccion_empresa' => 'required',
            'identificacion' => 'nullable|file|mimes:jpeg,png,jpg,gif,pdf|max:10240',
            'identificacion_trasera' => 'nullable|file|mimes:jpeg,png,jpg,gif,pdf|max:10240',
        ], [
            'email.email' => 'El formato del correo electrónico no es válido.',
            'identificacion.mimes' => 'La identificación frontal debe ser una imagen (JPG, PNG) o un archivo PDF.',
            'identificacion_trasera.mimes' => 'La identificación trasera debe ser una imagen (JPG, PNG) o un archivo PDF.',
        ]);

        try {
            $data = $request->except([
                'avatar',
                'identificacion',
                'identificacion_trasera',
                'comprobante_domicilio',
                'copa_factura',
                'tarjeta_circulacion',
                'copia_consesion',
                'contrato',
                'anexo',
            ]);

            // Manejo de la imagen ine_comprobante
            if ($request->hasFile('avatar')) {
                $file = $request->file('avatar');
                $filename = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                $file->move(public_path('uploads/avatars'), $filename); // Guardar en la carpeta 'uploads/ine_comprobantes'
                $data['avatar'] = 'uploads/avatars/' . $filename; // Ruta relativa para guardar en la base de datos
            }

            // Manejo de la imagen ine_comprobante
            if ($request->hasFile('identificacion')) {
                $file = $request->file('identificacion');
                $filename = time() . '_identificacion_' . uniqid() . '.' . $file->getClientOriginalExtension();
                $file->move(public_path('uploads/identificaciones'), $filename); // Guardar en la carpeta 'uploads/ine_comprobantes'
                $data['identificacion'] = 'uploads/identificaciones/' . $filename; // Ruta relativa para guardar en la base de datos
            }

            // Manejo de la imagen identificacion_trasera
            if ($request->hasFile('identificacion_trasera')) {
                $file = $request->file('identificacion_trasera');
                $filename = time() . '_identificacion_trasera_' . uniqid() . '.' . $file->getClientOriginalExtension();
                $file->move(public_path('uploads/identificaciones'), $filename);
                $data['identificacion_trasera'] = 'uploads/identificaciones/' . $filename;
            }

            // Manejo de Documentacion Adicional
            if ($request->hasFile('comprobante_domicilio')) {
                $file = $request->file('comprobante_domicilio');
                $filename = time() . '_comprobante_domicilio_' . uniqid() . '.' . $file->getClientOriginalExtension();
                $file->move(public_path('uploads/documentacion'), $filename); // Guardar en la carpeta 'uploads/ine_comprobantes'
                $data['comprobante_domicilio'] = 'uploads/documentacion/' . $filename; // Ruta relativa para guardar en la base de datos
            }
            if ($request->hasFile('copa_factura')) {
                $file = $request->file('copa_factura');
                $filename = time() . '_factura_' . uniqid() . '.' . $file->getClientOriginalExtension();
                $file->move(public_path('uploads/documentacion'), $filename); // Guardar en la carpeta 'uploads/ine_comprobantes'
                $data['copa_factura'] = 'uploads/documentacion/' . $filename; // Ruta relativa para guardar en la base de datos
            }
            if ($request->hasFile('tarjeta_circulacion')) {
                $file = $request->file('tarjeta_circulacion');
                $filename = time() . '_tarjeta_circulacion_' . uniqid() . '.' . $file->getClientOriginalExtension();
                $file->move(public_path('uploads/documentacion'), $filename); // Guardar en la carpeta 'uploads/ine_comprobantes'
                $data['tarjeta_circulacion'] = 'uploads/documentacion/' . $filename; // Ruta relativa para guardar en la base de datos
            }
            if ($request->hasFile('copia_consesion')) {
                $file = $request->file('copia_consesion');
                $filename = time() . '_consesion_' . uniqid() . '.' . $file->getClientOriginalExtension();
                $file->move(public_path('uploads/documentacion'), $filename); // Guardar en la carpeta 'uploads/ine_comprobantes'
                $data['copia_consesion'] = 'uploads/documentacion/' . $filename; // Ruta relativa para guardar en la base de datos
            }
            if ($request->hasFile('contrato')) {
                $file = $request->file('contrato');
                $filename = time() . '_contrato_' . uniqid() . '.' . $file->getClientOriginalExtension();
                $file->move(public_path('uploads/documentacion'), $filename); // Guardar en la carpeta 'uploads/ine_comprobantes'
                $data['contrato'] = 'uploads/documentacion/' . $filename; // Ruta relativa para guardar en la base de datos
            }
            if ($request->hasFile('anexo')) {
                $file = $request->file('anexo');
                $filename = time() . '_anexo_' . uniqid() . '.' . $file->getClientOriginalExtension();
                $file->move(public_path('uploads/documentacion'), $filename); // Guardar en la carpeta 'uploads/ine_comprobantes'
                $data['anexo'] = 'uploads/documentacion/' . $filename; // Ruta relativa para guardar en la base de datos
            }

            $cliente = Cliente::create($data);
            return response()->json([
                'ok' => true,
                'message' => 'Cliente creado con éxito.',
                'code' => 200,
                'data' => $cliente,
                'redirect' => route('clientes.index')
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'ok' => false,
                'message' => 'Error al crear el cliente: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function edit(Cliente $cliente)
    {

        return view('admin.clientes.edit', compact('cliente'));
    }

    public function update(Request $request, Cliente $cliente)
    {
        $request->validate([
            'nombre' => 'required',
            'email' => 'nullable|email|max:255',
            'direccion' => 'required',
            'numero_contacto' => 'required',
            'numero_alterno' => 'nullable',
            'tipo_empresa' => 'required',
            'empresa' => 'required',
            'direccion_empresa' => 'required',
            'identificacion' => 'nullable|file|mimes:jpeg,png,jpg,gif,pdf|max:10240',
            'identificacion_trasera' => 'nullable|file|mimes:jpeg,png,jpg,gif,pdf|max:10240',
        ], [
            'email.email' => 'El formato del correo electrónico no es válido.',
            'identificacion.mimes' => 'La identificación frontal debe ser una imagen (JPG, PNG) o un archivo PDF.',
            'identificacion_trasera.mimes' => 'La identificación trasera debe ser una imagen (JPG, PNG) o un archivo PDF.',
        ]);

        try {
            $data = $request->except([
                'avatar',
                'identificacion',
                'identificacion_trasera',
                'comprobante_domicilio',
                'copa_factura',
                'tarjeta_circulacion',
                'copia_consesion',
                'contrato',
                'anexo',
            ]);

            // Manejo de la imagen avatar
            if ($request->hasFile('avatar')) {
                // Eliminar el archivo anterior si existe
                if ($cliente->avatar && file_exists(public_path($cliente->avatar))) {
                    unlink(public_path($cliente->avatar));
                }

                // Subir el nuevo archivo
                $file = $request->file('avatar');
                $filename = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                $file->move(public_path('uploads/avatars'), $filename); // Guardar en la carpeta 'uploads/ine_comprobantes'
                $data['avatar'] = 'uploads/avatars/' . $filename; // Ruta relativa para guardar en la base de datos
            }

            // Manejo de la imagen avatar
            if ($request->hasFile('identificacion')) {
                // Eliminar el archivo anterior si existe
                if ($cliente->identificacion && file_exists(public_path($cliente->identificacion))) {
                    unlink(public_path($cliente->identificacion));
                }

                // Subir el nuevo archivo
                $file = $request->file('identificacion');
                $filename = time() . '_identificacion_' . uniqid() . '.' . $file->getClientOriginalExtension();
                $file->move(public_path('uploads/identificaciones'), $filename); // Guardar en la carpeta 'uploads/ine_comprobantes'
                $data['identificacion'] = 'uploads/identificaciones/' . $filename; // Ruta relativa para guardar en la base de datos
            }

            // Manejo de la imagen identificacion_trasera
            if ($request->hasFile('identificacion_trasera')) {
                // Eliminar el archivo anterior si existe
                if ($cliente->identificacion_trasera && file_exists(public_path($cliente->identificacion_trasera))) {
                    unlink(public_path($cliente->identificacion_trasera));
                }

                // Subir el nuevo archivo
                $file = $request->file('identificacion_trasera');
                $filename = time() . '_identificacion_trasera_' . uniqid() . '.' . $file->getClientOriginalExtension();
                $file->move(public_path('uploads/identificaciones'), $filename);
                $data['identificacion_trasera'] = 'uploads/identificaciones/' . $filename;
            }

            // Manejo de Documentacion Adicional
            if ($request->hasFile('comprobante_domicilio')) {
                $file = $request->file('comprobante_domicilio');
                $filename = time() . '_comprobante_domicilio_' . uniqid() . '.' . $file->getClientOriginalExtension();
                $file->move(public_path('uploads/documentacion'), $filename); // Guardar en la carpeta 'uploads/ine_comprobantes'
                $data['comprobante_domicilio'] = 'uploads/documentacion/' . $filename; // Ruta relativa para guardar en la base de datos
            }
            if ($request->hasFile('copa_factura')) {
                $file = $request->file('copa_factura');
                $filename = time() . '_factura_' . uniqid() . '.' . $file->getClientOriginalExtension();
                $file->move(public_path('uploads/documentacion'), $filename); // Guardar en la carpeta 'uploads/ine_comprobantes'
                $data['copa_factura'] = 'uploads/documentacion/' . $filename; // Ruta relativa para guardar en la base de datos
            }
            if ($request->hasFile('tarjeta_circulacion')) {
                $file = $request->file('tarjeta_circulacion');
                $filename = time() . '_tarjeta_circulacion_' . uniqid() . '.' . $file->getClientOriginalExtension();
                $file->move(public_path('uploads/documentacion'), $filename); // Guardar en la carpeta 'uploads/ine_comprobantes'
                $data['tarjeta_circulacion'] = 'uploads/documentacion/' . $filename; // Ruta relativa para guardar en la base de datos
            }
            if ($request->hasFile('copia_consesion')) {
                $file = $request->file('copia_consesion');
                $filename = time() . '_consesion_' . uniqid() . '.' . $file->getClientOriginalExtension();
                $file->move(public_path('uploads/documentacion'), $filename); // Guardar en la carpeta 'uploads/ine_comprobantes'
                $data['copia_consesion'] = 'uploads/documentacion/' . $filename; // Ruta relativa para guardar en la base de datos
            }
            if ($request->hasFile('contrato')) {
                $file = $request->file('contrato');
                $filename = time() . '_contrato_' . uniqid() . '.' . $file->getClientOriginalExtension();
                $file->move(public_path('uploads/documentacion'), $filename); // Guardar en la carpeta 'uploads/ine_comprobantes'
                $data['contrato'] = 'uploads/documentacion/' . $filename; // Ruta relativa para guardar en la base de datos
            }
            if ($request->hasFile('anexo')) {
                $file = $request->file('anexo');
                $filename = time() . '_anexo_' . uniqid() . '.' . $file->getClientOriginalExtension();
                $file->move(public_path('uploads/documentacion'), $filename); // Guardar en la carpeta 'uploads/ine_comprobantes'
                $data['anexo'] = 'uploads/documentacion/' . $filename; // Ruta relativa para guardar en la base de datos
            }


            $cliente->update($data);
            return response()->json([
                'ok' => true,
                'message' => 'Cliente actualizado con éxito.',
                'code' => 200,
                'redirect' => route('clientes.index')
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'ok' => false,
                'message' => 'Error al actualizar el cliente: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function show(Cliente $cliente)
    {
        try {
            $cliente = Cliente::findOrFail($cliente->id);
            $documentosAdicionales = false; 
            $comprobante_domicilio = $cliente->comprobante_domicilio;
            $copa_factura = $cliente->copa_factura;
            $tarjeta_circulacion = $cliente->tarjeta_circulacion;
            $copia_consesion = $cliente->copia_consesion;
            $contrato = $cliente->contrato;
            $anexo = $cliente->anexo;

            if($comprobante_domicilio != null || $copa_factura != null || $tarjeta_circulacion != null || $copia_consesion != null || $contrato != null || $anexo != null) {
                $documentosAdicionales = true;
            }

            return view('admin.clientes.show', compact('cliente', 'documentosAdicionales'));
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Ha ocurrido un problema: ' . $e->getMessage());
        }
    }

    public function destroy(Cliente $cliente)
    {
        try {
            \Illuminate\Support\Facades\DB::transaction(function () use ($cliente) {
                $cliente->delete();
                Cliente::deleteClientDocuments($cliente);
            });
            return redirect()->route('clientes.index')->with('success', 'Cliente eliminado exitosamente.');
        } catch (\Illuminate\Database\QueryException $e) {
            $mensaje = $e->getCode() == '23000'
                ? 'No se puede eliminar el cliente porque tiene unidades, asignaciones o cobros asociados. Elimine primero sus unidades.'
                : 'Ocurrió un problema en la base de datos al intentar eliminar el cliente.';
            return redirect()->back()->with('error', $mensaje);
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'No se pudo eliminar el cliente. Verifique que no tenga registros dependientes.');
        }
    }

    public function downloadDocs($clienteId)
    {
        $cliente = Cliente::findOrFail($clienteId);

        $zip = new \ZipArchive();
        $zipFileName = $cliente->id . '_documentos_cliente_' . Str::slug($cliente->nombre, "_", "es") . '.zip';
        $zipFilePath = public_path($zipFileName);

        if ($zip->open($zipFilePath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) === TRUE) {
            $documentFields = [
                'identificacion',
                'identificacion_trasera',
                'comprobante_domicilio',
                'copa_factura',
                'tarjeta_circulacion',
                'copia_consesion',
                'contrato',
                'anexo'
            ];

            foreach ($documentFields as $field) {
                if ($cliente->$field && file_exists(public_path($cliente->$field))) {
                    $filePath = public_path($cliente->$field);
                    if (is_file($filePath)) {
                        $zip->addFile($filePath, basename($filePath));
                    }
                }
            }


            $zip->close();

            if ($zip->lastId == -1) {
                return redirect()->back()->with('error', 'No hay documentos disponibles para descargar.');
            }

            return response()->download($zipFilePath)->deleteFileAfterSend(true);
        } else {
            return redirect()->back()->with('error', 'No se pudo crear el archivo zip.');
        }
    }

    public function deleteSelected(Request $request)
    {
        $ids = $request->input('ids', []);

        try {
            \Illuminate\Support\Facades\DB::transaction(function () use ($ids) {
                $clientes = Cliente::whereIn('id', $ids)->get();
                Cliente::whereIn('id', $ids)->delete();

                foreach ($clientes as $cliente) {
                    Cliente::deleteClientDocuments($cliente);
                }
            });

            return response()->json([
                'ok' => true,
                'message' => 'Clientes eliminados con éxito.',
            ]);
        } catch (\Illuminate\Database\QueryException $e) {
            $mensaje = $e->getCode() == '23000'
                ? 'No se pueden eliminar uno o más clientes porque tienen unidades, asignaciones o cobros asociados. Elimine primero sus unidades.'
                : 'Ocurrió un problema en la base de datos al intentar eliminar los clientes.';
            return response()->json([
                'ok' => false,
                'message' => $mensaje,
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'ok' => false,
                'message' => 'No se pudieron eliminar los clientes seleccionados.',
            ], 500);
        }
    }

    public function getUnidades($clienteId)
    {
        $cliente = Cliente::findOrFail($clienteId);
        $unidades = $cliente->unidades()->get();
        return response()->json($unidades);
    }

    public function exportExcel()
    {
        $fileName = 'Lista_Clientes_' . now()->format('d-m-Y_H-i-s') . '.xlsx';
        return Excel::download(new ClientesExport(), $fileName);
    }
}
