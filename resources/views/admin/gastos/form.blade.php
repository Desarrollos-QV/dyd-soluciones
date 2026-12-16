<input type="hidden" name="tipo" value="egreso">

<div class="col-lg-4 grid-margin stretch-card">
    <div class="card">
        <div class="card-header">
            <h4 class="card-title">
                @yield('title')
            </h4>
        </div>

        <div class="card-body">
            <div class="form-group">
                <div class="row">
                    <div class="col-lg-12">
                        <div class="mb-3">
                            <label for="number">Monto</label>
                            <input  name="monto" class="form-control mb-4 mb-md-0" step="0.01" data-inputmask="'alias': 'currency'"
                            value="{{ $gasto->monto ?? old('monto') }}" required/>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-lg-12">
                        <div class="mb-3">
                            <label for="descripcion">Descripción de lo adquirido <span class="text-danger">*</span></label>
                            <textarea name="descripcion" id="descripcion" class="form-control" maxlength="250" rows="4" placeholder="Ej. Renta de oficina, Pago de luz CFE, Nómina..." required>{!! $gasto->descripcion ?? old('descripcion') !!}</textarea>
                        </div>
                    </div>
                    <div class="col-lg-12">
                        <div class="mb-3">
                            <label for="motivo">Motivo <span class="text-danger">*</span></label>
                            <textarea name="motivo" id="motivo" class="form-control" maxlength="250" rows="4" placeholder="Describe el motivo del gasto" required>{!! $gasto->motivo ?? old('motivo') !!}</textarea>
                        </div>
                    </div>
                </div>
            </div>

            <div class="form-group">
                <div class="row">
                    <div class="col-lg-12">
                        <button type="submit"
                            class="btn btn-primary">{{ isset($gasto->id) ? 'Actualizar' : 'Guardar' }}</button>
                        <a href="{{ route('gastos.index') }}" class="btn btn-secondary">Cancelar</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="col-lg-8">
    <div class="card">
       
        <div class="card-body">
            <div class="form-group">
                <div class="row">
                    <div class="col-lg-6">
                        <div class="mb-3">
                            <label for="date">Fecha</label>
                            <input type="date" name="fecha" class="form-control" value="{{ $gasto->fecha ?? old('fecha') }}" required>
                        </div>
                    </div>
                    <div class="col-lg-6">
                        <div class="mb-3">
                            <label for="time">Hora</label>
                            <input type="time" name="hora" class="form-control" value="{{ $gasto->hora ?? old('hora') }}" required>
                        </div>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-lg-6">
                        <div class="mb-3">
                            <label for="autorizado_por">Quien lo autoriza</label>
                            <select name="autorizado_por" id="autorizado_por" class="form-select">
                                <option value="">Seleccion un elemento</option>
                                <option value="1" @if(($gasto->autorizado_por ?? '') == '1') selected @endif>SuperAdmin <sub>(SuperAdmin)</sub> </option>
                                @foreach ($administradores as $admin)
                                    <option value="{{ $admin->id }}" @if(($gasto->autorizado_por ?? '') == $admin->id) selected @endif>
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
                                    <option value="{{ $tecns->id }}" @if(($gasto->solicitado_por ?? '') == $tecns->id) selected @endif>
                                        {{ $tecns->name }} <sub>({{ $tecns->role }})</sub>
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>

                <hr />
                <div class="row mt-3">
                    <div class="col-12 mb-3">
                        <div class="form-check form-switch pl-4">
                            <input class="form-check-input" type="checkbox" name="is_recurring" id="is_recurring" value="1"
                                @if(old('is_recurring', $gasto->is_recurring ?? false)) checked @endif>
                            <label class="form-check-label font-weight-bold text-primary" for="is_recurring">
                                ¿Hacer este cargo recurrente? <small class="text-muted">(Sueldos, Luz, Renta, Internet, Agua, etc.)</small>
                            </label>
                        </div>
                    </div>
                </div>

                <div class="row p-3 rounded bg-light border mx-0" id="recurring_fields_container"
                    style="{{ old('is_recurring', $gasto->is_recurring ?? false) ? '' : 'display: none;' }}">
                    <div class="col-lg-4 mb-2">
                        <label for="frecuencia" class="form-label font-weight-bold">Frecuencia</label>
                        <select name="frecuencia" id="frecuencia" class="form-select">
                            <option value="mensual" @if(old('frecuencia', $gasto->frecuencia ?? 'mensual') == 'mensual') selected @endif>Mensual</option>
                            <option value="quincenal" @if(old('frecuencia', $gasto->frecuencia ?? '') == 'quincenal') selected @endif>Quincenal (Cada 15 días)</option>
                            <option value="semanal" @if(old('frecuencia', $gasto->frecuencia ?? '') == 'semanal') selected @endif>Semanal</option>
                            <option value="bimestral" @if(old('frecuencia', $gasto->frecuencia ?? '') == 'bimestral') selected @endif>Bimestral</option>
                            <option value="anual" @if(old('frecuencia', $gasto->frecuencia ?? '') == 'anual') selected @endif>Anual</option>
                        </select>
                    </div>
                    <div class="col-lg-4 mb-2">
                        <label for="proxima_fecha" class="form-label font-weight-bold">Próxima fecha automática</label>
                        <input type="date" name="proxima_fecha" id="proxima_fecha" class="form-control"
                            value="{{ old('proxima_fecha', $gasto->proxima_fecha ?? '') }}">
                        <small class="text-muted">Si se deja vacío, se calcula automáticamente.</small>
                    </div>
                    <div class="col-lg-4 mb-2">
                        <label for="recurring_active" class="form-label font-weight-bold">Estado de recurrencia</label>
                        <select name="recurring_active" id="recurring_active" class="form-select">
                            <option value="1" @if(old('recurring_active', $gasto->recurring_active ?? true)) selected @endif>Activa</option>
                            <option value="0" @if(!old('recurring_active', $gasto->recurring_active ?? true)) selected @endif>Pausada</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const chkRecurring = document.getElementById('is_recurring');
    const container = document.getElementById('recurring_fields_container');
    const fechaInput = document.querySelector('input[name="fecha"]');
    const freqSelect = document.getElementById('frecuencia');
    const nextInput = document.getElementById('proxima_fecha');

    function calcNextDate() {
        if (!fechaInput || !fechaInput.value || !freqSelect || !nextInput) return;
        const base = new Date(fechaInput.value + 'T00:00:00');
        const freq = freqSelect.value;
        if (freq === 'semanal') base.setDate(base.getDate() + 7);
        else if (freq === 'quincenal') base.setDate(base.getDate() + 15);
        else if (freq === 'bimestral') base.setMonth(base.getMonth() + 2);
        else if (freq === 'anual') base.setFullYear(base.getFullYear() + 1);
        else base.setMonth(base.getMonth() + 1);

        const yyyy = base.getFullYear();
        const mm = String(base.getMonth() + 1).padStart(2, '0');
        const dd = String(base.getDate()).padStart(2, '0');
        nextInput.value = `${yyyy}-${mm}-${dd}`;
    }

    if (chkRecurring && container) {
        chkRecurring.addEventListener('change', function() {
            container.style.display = this.checked ? '' : 'none';
            if (this.checked && !nextInput.value) {
                calcNextDate();
            }
        });
    }
    if (freqSelect) {
        freqSelect.addEventListener('change', calcNextDate);
    }
});
</script>