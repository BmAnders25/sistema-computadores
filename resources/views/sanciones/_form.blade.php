@php
    $informeUso = $informeUso ?? null;
    $sancionContextoId = $informeUso?->id ?? 'usuario';
    $modalId = 'src-sanction-modal-'.$sancionContextoId;
    $hayErroresSancion = $errors->hasAny(['tipo', 'dias', 'motivo', 'informe_uso_id']);
    $motivoSugerido = $informeUso && $informeUso->resultado_revision === 'con_novedad'
        ? 'Informe INF-'.str_pad((string) $informeUso->id, 4, '0', STR_PAD_LEFT)
            .' · Reserva #'.$informeUso->reserva_id.' · '.($informeUso->observaciones ?? '')
        : '';
@endphp

<button class="src-catalog-primary-action" type="button" data-toggle="modal" data-target="#{{ $modalId }}">
    <i class="fas fa-user-lock" aria-hidden="true"></i> Aplicar sanción
</button>

<div class="modal fade {{ $hayErroresSancion ? 'show' : '' }}" id="{{ $modalId }}" tabindex="-1" role="dialog" aria-labelledby="{{ $modalId }}-title" aria-hidden="{{ $hayErroresSancion ? 'false' : 'true' }}" @if ($hayErroresSancion) style="display:block;" @endif>
    <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
        <div class="modal-content">
            <header class="modal-header text-white" style="background:#8e1921;">
                <h2 class="modal-title h5 mb-0" id="{{ $modalId }}-title" style="color:#fff !important;">Aplicar sanción / suspensión de cuenta</h2>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Cerrar"><span aria-hidden="true">&times;</span></button>
            </header>
            <form class="src-sanction-form" method="POST" action="{{ route('users.sanciones.store', $user) }}" data-sanction-form>
                @csrf
                @if ($informeUso)
                    <input type="hidden" name="informe_uso_id" value="{{ $informeUso->id }}">
                @endif

                <div class="modal-body">
                    <div class="src-sanction-context">
                        <div><span>Usuario</span><strong>{{ $user->name }}</strong></div>
                        <div><span>Correo institucional</span><strong>{{ $user->email }}</strong></div>
                        <div><span>Rol</span><strong>{{ $user->getRoleNames()->implode(', ') ?: 'No asignado' }}</strong></div>
                        @if ($informeUso)
                            <div><span>Reserva / informe</span><strong>#{{ $informeUso->reserva_id }} / INF-{{ str_pad((string) $informeUso->id, 4, '0', STR_PAD_LEFT) }}</strong></div>
                        @endif
                    </div>

                    <div class="form-group">
                        <label for="sancion-tipo-{{ $sancionContextoId }}">Sanción</label>
                        <select class="form-control" id="sancion-tipo-{{ $sancionContextoId }}" name="tipo" data-sanction-type required>
                            <option value="sin_sancion" @selected(old('tipo', 'sin_sancion') === 'sin_sancion')>Sin sanción</option>
                            <option value="temporal" @selected(old('tipo') === 'temporal')>Baneo temporal</option>
                            <option value="definitiva" @selected(old('tipo') === 'definitiva')>Baneo definitivo</option>
                        </select>
                        @error('tipo')<span class="text-danger small">{{ $message }}</span>@enderror
                    </div>

                    <div class="form-group" data-sanction-days-group hidden>
                        <label for="sancion-dias-{{ $sancionContextoId }}">Cantidad de días</label>
                        <input class="form-control" id="sancion-dias-{{ $sancionContextoId }}" type="number" name="dias" min="1" max="3650" value="{{ old('dias', 15) }}" data-sanction-days>
                        <small class="form-text text-muted">La fecha y hora de vencimiento se calcularán desde el momento de aplicación, en la zona horaria institucional.</small>
                        @error('dias')<span class="text-danger small">{{ $message }}</span>@enderror
                    </div>

                    <div class="form-group" data-sanction-reason-group hidden>
                        <label for="sancion-motivo-{{ $sancionContextoId }}">Motivo de la sanción</label>
                        <textarea class="form-control" id="sancion-motivo-{{ $sancionContextoId }}" name="motivo" rows="3" maxlength="2000" data-sanction-reason>{{ old('motivo', $motivoSugerido) }}</textarea>
                        @error('motivo')<span class="text-danger small">{{ $message }}</span>@enderror
                        @error('informe_uso_id')<span class="text-danger small">{{ $message }}</span>@enderror
                    </div>
                </div>

                <div class="modal-footer">
                    <button class="src-catalog-primary-action" type="submit" data-sanction-submit disabled>
                        <i class="fas fa-user-lock" aria-hidden="true"></i> Confirmar sanción
                    </button>
                    <button class="src-catalog-secondary-action" type="button" data-dismiss="modal">Cancelar</button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('js')
    <script>
        (function () {
            document.querySelectorAll('[data-sanction-form]').forEach(function (form) {
                var type = form.querySelector('[data-sanction-type]');
                var daysGroup = form.querySelector('[data-sanction-days-group]');
                var days = form.querySelector('[data-sanction-days]');
                var reasonGroup = form.querySelector('[data-sanction-reason-group]');
                var reason = form.querySelector('[data-sanction-reason]');
                var submit = form.querySelector('[data-sanction-submit]');

                function updateFields() {
                    var isTemporal = type.value === 'temporal';
                    var needsSanction = type.value !== 'sin_sancion';
                    daysGroup.hidden = !isTemporal;
                    days.disabled = !isTemporal;
                    days.required = isTemporal;
                    reasonGroup.hidden = !needsSanction;
                    reason.disabled = !needsSanction;
                    reason.required = needsSanction;
                    submit.disabled = !needsSanction;
                }

                type.addEventListener('change', updateFields);
                updateFields();
            });
        })();
    </script>
@endpush
