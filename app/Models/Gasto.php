<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class Gasto extends Model
{
    use HasFactory;

    protected $fillable = [
        'fecha',
        'hora',
        'autorizado_por',
        'monto',
        'descripcion',
        'solicitado_por',
        'motivo',
        'tipo',
        'is_recurring',
        'frecuencia',
        'proxima_fecha',
        'recurring_active',
        'parent_gasto_id',
    ];

    protected $casts = [
        'is_recurring' => 'boolean',
        'recurring_active' => 'boolean',
    ];

    public function Autoriza()
    {
        return $this->hasOne(User::class, 'id', 'autorizado_por');
    }

    public function Solicita()
    {
        return $this->hasOne(User::class, 'id', 'solicitado_por');
    }

    public function parentGasto()
    {
        return $this->belongsTo(self::class, 'parent_gasto_id');
    }

    /**
     * Calcula la próxima fecha de ejecución según la frecuencia elegida.
     */
    public static function calculateNextDate($fromDate, ?string $frecuencia): string
    {
        $date = Carbon::parse($fromDate);

        switch ($frecuencia) {
            case 'semanal':
                return $date->addWeek()->toDateString();
            case 'quincenal':
                return $date->addDays(15)->toDateString();
            case 'bimestral':
                return $date->addMonthsNoOverflow(2)->toDateString();
            case 'anual':
                return $date->addYearNoOverflow()->toDateString();
            case 'mensual':
            default:
                return $date->addMonthNoOverflow()->toDateString();
        }
    }

    /**
     * Etiqueta legible para la frecuencia de recurrencia.
     */
    public static function frequencyLabel(?string $frecuencia): string
    {
        return match ($frecuencia) {
            'semanal'   => 'Semanal',
            'quincenal' => 'Quincenal',
            'mensual'   => 'Mensual',
            'bimestral' => 'Bimestral',
            'anual'     => 'Anual',
            default     => ucfirst((string) $frecuencia),
        };
    }

    /**
     * Genera automáticamente los cargos recurrentes cuya fecha programada ya venció o es hoy.
     */
    public static function syncRecurringExpenses(): int
    {
        try {
            if (!Schema::hasColumn('gastos', 'is_recurring') || !Schema::hasColumn('gastos', 'proxima_fecha')) {
                return 0;
            }

            $today = Carbon::today();
            $templates = self::where('is_recurring', true)
                ->where('recurring_active', true)
                ->whereNotNull('proxima_fecha')
                ->whereDate('proxima_fecha', '<=', $today->toDateString())
                ->get();

            $generatedCount = 0;

            foreach ($templates as $template) {
                DB::transaction(function () use ($template, $today, &$generatedCount) {
                    $locked = self::where('id', $template->id)->lockForUpdate()->first();
                    if (!$locked || !$locked->is_recurring || !$locked->recurring_active || empty($locked->proxima_fecha)) {
                        return;
                    }

                    $dueDate = Carbon::parse($locked->proxima_fecha);
                    $iterations = 0;

                    while ($dueDate->lte($today) && $iterations < 24) {
                        $dueDateStr = $dueDate->toDateString();

                        $alreadyExists = self::where('parent_gasto_id', $locked->id)
                            ->whereDate('fecha', $dueDateStr)
                            ->exists();

                        if (!$alreadyExists) {
                            $child = self::create([
                                'fecha'            => $dueDateStr,
                                'hora'             => $locked->hora ?: '09:00',
                                'autorizado_por'   => $locked->autorizado_por ?? '',
                                'monto'            => $locked->monto,
                                'descripcion'      => $locked->descripcion,
                                'solicitado_por'   => $locked->solicitado_por ?? '',
                                'motivo'           => $locked->motivo,
                                'tipo'             => $locked->tipo ?: 'egreso',
                                'is_recurring'     => false,
                                'frecuencia'       => $locked->frecuencia,
                                'proxima_fecha'    => null,
                                'recurring_active' => false,
                                'parent_gasto_id'  => $locked->id,
                            ]);

                            HistorialCaja::create([
                                'fecha'          => $child->fecha,
                                'hora'           => $child->hora,
                                'tipo'           => $child->tipo ?: 'egreso',
                                'concepto'       => $child->descripcion,
                                'monto'          => $child->monto,
                                'autorizado_por' => $child->autorizado_por ?: null,
                                'descripcion'    => trim(($child->motivo ?? '') . ' (Cargo recurrente)'),
                                'user_id'        => auth()->id() ?? 1,
                            ]);

                            $generatedCount++;
                        }

                        $dueDate = Carbon::parse(self::calculateNextDate($dueDateStr, $locked->frecuencia));
                        $iterations++;
                    }

                    $locked->update([
                        'proxima_fecha' => $dueDate->toDateString(),
                    ]);
                });
            }

            return $generatedCount;
        } catch (\Throwable $e) {
            Log::error('Error en syncRecurringExpenses: ' . $e->getMessage());
            return 0;
        }
    }
}
