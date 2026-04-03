<div class="card sa-card mb-4">
    <div class="card-header">
        <h3 class="card-title">Configuración DeepSeek / IA</h3>
    </div>

    <a href="{{ route('sysadmin.tenants.ai-documents.index', $row->tenant_id) }}" class="btn btn-outline-secondary">
    Documentos manuales IA
</a>

    <form method="POST" action="{{ route('sysadmin.tenants.ai.update', $row->tenant_id) }}">
        @csrf

        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-3">
                    <label class="form-check">
                        <input
                            class="form-check-input"
                            type="checkbox"
                            name="enabled"
                            value="1"
                            {{ old('enabled', $aiSettings->enabled ?? 0) ? 'checked' : '' }}
                        >
                        <span class="form-check-label">IA habilitada</span>
                    </label>
                </div>

                <div class="col-md-3">
                    <label class="form-check">
                        <input
                            class="form-check-input"
                            type="checkbox"
                            name="allow_internal_db"
                            value="1"
                            {{ old('allow_internal_db', $aiSettings->allow_internal_db ?? 1) ? 'checked' : '' }}
                        >
                        <span class="form-check-label">Usar base interna</span>
                    </label>
                </div>

                <div class="col-md-3">
                    <label class="form-check">
                        <input
                            class="form-check-input"
                            type="checkbox"
                            name="allow_sedema_web"
                            value="1"
                            {{ old('allow_sedema_web', $aiSettings->allow_sedema_web ?? 0) ? 'checked' : '' }}
                        >
                        <span class="form-check-label">Usar fuente externa</span>
                    </label>
                </div>

                <div class="col-md-3">
                    <label class="form-check">
                        <input
                            class="form-check-input"
                            type="checkbox"
                            name="allow_attachment_text"
                            value="1"
                            {{ old('allow_attachment_text', $aiSettings->allow_attachment_text ?? 0) ? 'checked' : '' }}
                        >
                        <span class="form-check-label">Leer texto de adjuntos</span>
                    </label>
                </div>

                <div class="col-md-3">
                    <label class="form-check">
                        <input
                            class="form-check-input"
                            type="checkbox"
                            name="redact_personal_data"
                            value="1"
                            {{ old('redact_personal_data', $aiSettings->redact_personal_data ?? 1) ? 'checked' : '' }}
                        >
                        <span class="form-check-label">Redactar datos personales</span>
                    </label>
                </div>

                <div class="col-md-3">
                    <label class="form-label">Proveedor</label>
                    <select name="provider" class="form-select">
                        <option value="deepseek" {{ old('provider', $aiSettings->provider ?? 'deepseek') === 'deepseek' ? 'selected' : '' }}>
                            DeepSeek
                        </option>
                    </select>
                </div>

                <div class="col-md-3">
                    <label class="form-label">Modelo normal</label>
                    <input
                        type="text"
                        name="model_default"
                        class="form-control"
                        value="{{ old('model_default', $aiSettings->model_default ?? 'deepseek-chat') }}"
                        placeholder="deepseek-chat"
                    >
                </div>

                <div class="col-md-3">
                    <label class="form-label">Modelo reasoning</label>
                    <input
                        type="text"
                        name="model_reasoning"
                        class="form-control"
                        value="{{ old('model_reasoning', $aiSettings->model_reasoning ?? 'deepseek-reasoner') }}"
                        placeholder="deepseek-reasoner"
                    >
                </div>

                <div class="col-md-4">
                    <label class="form-label">Fuente externa primaria</label>
                    <select name="primary_external_source_id" class="form-select">
                        <option value="">Sin fuente</option>
                        @foreach($sources as $source)
                            <option
                                value="{{ $source->source_id }}"
                                {{ (string) old('primary_external_source_id', $aiSettings->primary_external_source_id ?? '') === (string) $source->source_id ? 'selected' : '' }}
                            >
                                {{ $source->source_name }} · {{ $source->source_type }}
                            </option>
                        @endforeach
                    </select>
                    <div class="form-hint">Solo fuentes del tenant. La seleccionada quedará como primaria para IA.</div>
                </div>

                <div class="col-md-2">
                    <label class="form-label">Límite diario</label>
                    <input
                        type="number"
                        min="1"
                        name="daily_query_limit"
                        class="form-control"
                        value="{{ old('daily_query_limit', $aiSettings->daily_query_limit ?? 30) }}"
                    >
                </div>

                <div class="col-md-2">
                    <label class="form-label">Límite mensual</label>
                    <input
                        type="number"
                        min="1"
                        name="monthly_query_limit"
                        class="form-control"
                        value="{{ old('monthly_query_limit', $aiSettings->monthly_query_limit ?? 500) }}"
                    >
                </div>

                <div class="col-md-2">
                    <label class="form-label">Máx. contexto</label>
                    <input
                        type="number"
                        min="1"
                        name="max_context_items"
                        class="form-control"
                        value="{{ old('max_context_items', $aiSettings->max_context_items ?? 12) }}"
                    >
                </div>

                <div class="col-md-12">
                    <label class="form-label">Notas del prompt del sistema</label>
                    <textarea
                        name="system_prompt_notes"
                        rows="4"
                        class="form-control"
                        placeholder="Ejemplo: Responder en español formal, priorizar timeline y requisitos pendientes, no inventar datos."
                    >{{ old('system_prompt_notes', $aiSettings->system_prompt_notes ?? '') }}</textarea>
                    <div class="form-hint">
                        Aquí defines comportamiento operativo del asistente para este tenant.
                    </div>
                </div>
            </div>
        </div>

        <div class="card-footer text-end">

     


            <button class="btn btn-primary">
                Guardar configuración IA
            </button>
        </div>
    </form>
        <form method="POST" action="{{ route('sysadmin.tenants.ai.sync', $row->tenant_id) }}" class="d-inline-block me-2">
    @csrf
    <button type="submit" class="btn btn-outline-secondary">
        Probar digestión ahora
    </button>
</form>
   

</div>