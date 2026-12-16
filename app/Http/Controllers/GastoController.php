<?php 

namespace App\Http\Controllers;

use App\Models\{
    User,
    Gasto,
    HistorialCaja
};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class GastoController extends Controller
{
    public function index()
    {
        Gasto::syncRecurringExpenses();
        $gastos = Gasto::orderBy('fecha', 'desc')->orderBy('id', 'desc')->where('tipo','egreso')->with(['Autoriza','Solicita'])->paginate(15);
      
        return view('admin.gastos.index', compact('gastos'));
    }

    public function create()
    {
        
        $tecnicos = User::whereRole('tecnico')->whereIsActive('1')->get();
        $listPerms = ['gastos.index','gastos.create','gastos.edit','historial-caja.index','historial-caja.create','collections.index','collections.create'];
 
        $administradores = User::whereRole('subadmin')
        ->whereIsActive('1') // Que este activo
        ->where('id','!=',1) // Que no sea el super admin
        // Validamos si cuenta con los permisos para gestion de caja
        ->where(function ($query) use ($listPerms) {
            foreach ($listPerms as $perm) {
                $query->orWhere('permissions', 'like', "%{$perm}%");
            }
        })
        ->get();
        return view('admin.gastos.create', compact('tecnicos','administradores'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'fecha' => 'required|date',
            'hora' => 'required',
            'autorizado_por' => 'nullable|string|max:255',
            'monto' => 'required|min:0',
            'descripcion' => 'required|string',
            'solicitado_por' => 'nullable|string|max:255',
            'motivo' => 'required|string|max:255',
            'tipo' => 'required|string|max:255',
            'is_recurring' => 'nullable',
            'frecuencia' => 'nullable|in:semanal,quincenal,mensual,bimestral,anual',
            'proxima_fecha' => 'nullable|date',
        ]);

        try {
            $data  = $request->all();
            $monto = floatval(str_replace(',', '', $request->get('monto')));
            $data['monto'] = $monto;
            $data['autorizado_por'] = $request->input('autorizado_por') ?? '';
            $data['solicitado_por'] = $request->input('solicitado_por') ?? '';

            $isRecurring = $request->boolean('is_recurring');
            if (Schema::hasColumn('gastos', 'is_recurring')) {
                $data['is_recurring'] = $isRecurring;
                if ($isRecurring) {
                    $frecuencia = $request->input('frecuencia') ?: 'mensual';
                    $data['frecuencia'] = $frecuencia;
                    $data['proxima_fecha'] = $request->filled('proxima_fecha')
                        ? $request->input('proxima_fecha')
                        : Gasto::calculateNextDate($request->fecha, $frecuencia);
                    $data['recurring_active'] = $request->has('recurring_active') ? $request->boolean('recurring_active') : true;
                } else {
                    $data['frecuencia'] = null;
                    $data['proxima_fecha'] = null;
                    $data['recurring_active'] = false;
                }
            }

            $gasto = Gasto::create($data);

            // Registrar en el historial de caja
            HistorialCaja::create([
                'fecha' => $gasto->fecha,
                'hora' => $gasto->hora,
                'tipo' => $gasto->tipo,
                'concepto' => $gasto->descripcion,
                'monto' => $gasto->monto,
                'autorizado_por' => $gasto->autorizado_por ?: null,
                'descripcion' => $gasto->motivo,
                'user_id' => auth()->id(),
            ]);


            return response()->json([
                'data' => $data,
                'ok' => true,
                'message' => $isRecurring
                    ? 'Cargo recurrente creado con éxito.'
                    : 'Elemento creado con éxito.',
                'code' => 200,
                'redirect' => route('gastos.index')
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'ok' => false,
                'message' => 'Error al crear el movimiento: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function edit(Gasto $gasto)
    {
        
        $tecnicos = User::whereRole('tecnico')->whereIsActive('1')->get();
        $listPerms = ['gastos.index','gastos.create','gastos.edit','historial-caja.index','historial-caja.create','collections.index','collections.create'];
 
        $administradores = User::whereRole('subadmin')
        ->whereIsActive('1') // Que este activo
        ->where('id','!=',1) // Que no sea el super admin
        // Validamos si cuenta con los permisos para gestion de caja
        ->where(function ($query) use ($listPerms) {
            foreach ($listPerms as $perm) {
                $query->orWhere('permissions', 'like', "%{$perm}%");
            }
        })
        ->get();
        return view('admin.gastos.edit', compact('gasto','tecnicos','administradores'));
    }

    public function update(Request $request, Gasto $gasto)
    {
        $request->validate([
            'fecha' => 'required|date',
            'hora' => 'required',
            'autorizado_por' => 'nullable|string|max:255',
            'monto' => 'required|min:0',
            'descripcion' => 'required|string',
            'solicitado_por' => 'nullable|string|max:255',
            'motivo' => 'required|string|max:255',
            'tipo' => 'required|string|max:255',
            'is_recurring' => 'nullable',
            'frecuencia' => 'nullable|in:semanal,quincenal,mensual,bimestral,anual',
            'proxima_fecha' => 'nullable|date',
        ]);

        try {
            $data  = $request->all();
            $monto = floatval(str_replace(',', '', $request->get('monto')));
            $data['monto'] = $monto;
            $data['autorizado_por'] = $request->input('autorizado_por') ?? '';
            $data['solicitado_por'] = $request->input('solicitado_por') ?? '';

            $isRecurring = $request->boolean('is_recurring');
            if (Schema::hasColumn('gastos', 'is_recurring')) {
                $data['is_recurring'] = $isRecurring;
                if ($isRecurring) {
                    $frecuencia = $request->input('frecuencia') ?: 'mensual';
                    $data['frecuencia'] = $frecuencia;
                    $data['proxima_fecha'] = $request->filled('proxima_fecha')
                        ? $request->input('proxima_fecha')
                        : Gasto::calculateNextDate($request->fecha, $frecuencia);
                    $data['recurring_active'] = $request->has('recurring_active') ? $request->boolean('recurring_active') : true;
                } else {
                    $data['frecuencia'] = null;
                    $data['proxima_fecha'] = null;
                    $data['recurring_active'] = false;
                }
            }

            $oldDescripcion = $gasto->descripcion;
            $oldMonto = $gasto->monto;
            $oldFecha = $gasto->fecha;

            $gasto->update($data);

            // Actualizar en el historial de caja
            $historial = HistorialCaja::where('concepto', $oldDescripcion)
                ->where('monto', $oldMonto)
                ->where('fecha', $oldFecha)
                ->first();
            if ($historial) {
                $historial->update([
                    'fecha' => $gasto->fecha,
                    'hora' => $gasto->hora,
                    'tipo' => $gasto->tipo,
                    'concepto' => $gasto->descripcion,
                    'monto' => $gasto->monto,
                    'autorizado_por' => $gasto->autorizado_por ?: null,
                    'descripcion' => $gasto->motivo,
                ]);
            }


            return response()->json([
                'data' => $data,
                'ok' => true,
                'message' => 'Elemento actualizado con éxito.',
                'code' => 200,
                'redirect' => route('gastos.index')
            ]);
        }catch (\Exception $e) {
            return response()->json([
                'ok' => false,
                'message' => 'Error al actualizar el movimiento: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Pausar o reactivar un cargo recurrente
     */
    public function toggleRecurring(Gasto $gasto)
    {
        if (!Schema::hasColumn('gastos', 'is_recurring')) {
            return response()->json([
                'ok' => false,
                'message' => 'Falta ejecutar la migración de gastos recurrentes.'
            ], 422);
        }

        if (!$gasto->is_recurring) {
            $gasto->update([
                'is_recurring' => true,
                'frecuencia' => $gasto->frecuencia ?: 'mensual',
                'proxima_fecha' => $gasto->proxima_fecha ?: Gasto::calculateNextDate($gasto->fecha, $gasto->frecuencia ?: 'mensual'),
                'recurring_active' => true,
            ]);
        } else {
            $gasto->update([
                'recurring_active' => !$gasto->recurring_active,
            ]);
        }

        return response()->json([
            'ok' => true,
            'recurring_active' => (bool) $gasto->recurring_active,
            'message' => $gasto->recurring_active
                ? 'Recurrencia activada correctamente.'
                : 'Recurrencia pausada correctamente.',
        ]);
    }

    public function destroy(Gasto $gasto)
    {
        $gasto->delete();
        return redirect()->route('gastos.index')->with('success', 'Gasto eliminado correctamente.');
    }

    public function deleteSelected(Request $request)
    {
        $ids = $request->input('ids', []);

        if (empty($ids)) {
            return response()->json([
                'ok' => false,
                'message' => 'No hay elementos seleccionados para eliminar.',
            ]);
        }

        try {
            Gasto::whereIn('id', $ids)->delete();

            return response()->json([
                'ok' => true,
                'message' => 'Elementos eliminados correctamente.',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'ok' => false,
                'message' => 'Error al eliminar los elementos: ' . $e->getMessage(),
            ]);
        }
    }
}
