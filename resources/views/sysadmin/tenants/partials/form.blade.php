@php
    $row = $row ?? null;
@endphp

<div class="row g-3">
    <div class="col-md-3">
        <label class="form-label">Código</label>
        <input
            type="text"
            name="code"
            class="form-control"
            value="{{ old('code', $row->code ?? '') }}"
            required
        >
    </div>

    <div class="col-md-5">
        <label class="form-label">Nombre</label>
        <input
            type="text"
            name="name"
            class="form-control"
            value="{{ old('name', $row->name ?? '') }}"
            required
        >
    </div>

    <div class="col-md-4">
        <label class="form-label">Slug</label>
        <input
            type="text"
            name="slug"
            class="form-control"
            value="{{ old('slug', $row->slug ?? '') }}"
            required
        >
    </div>

    <div class="col-md-3">
        <label class="form-label">Estatus</label>
        <select name="status" class="form-select" required>
            <option value="active" {{ old('status', $row->status ?? 'active') === 'active' ? 'selected' : '' }}>active</option>
            <option value="inactive" {{ old('status', $row->status ?? '') === 'inactive' ? 'selected' : '' }}>inactive</option>
        </select>
    </div>

    <div class="col-md-5">
        <label class="form-label">Brand name</label>
        <input
            type="text"
            name="brand_name"
            class="form-control"
            value="{{ old('brand_name', $row->brand_name ?? '') }}"
        >
    </div>

    <div class="col-md-4">
        <label class="form-label">Timezone</label>
        <input
            type="text"
            name="timezone"
            class="form-control"
            value="{{ old('timezone', $row->timezone ?? 'America/Mexico_City') }}"
            required
        >
    </div>

    <div class="col-md-3">
        <label class="form-label">Locale</label>
        <input
            type="text"
            name="locale"
            class="form-control"
            value="{{ old('locale', $row->locale ?? 'es_MX') }}"
            required
        >
    </div>

    <div class="col-md-2">
        <label class="form-label">Currency</label>
        <input
            type="text"
            name="currency"
            class="form-control"
            value="{{ old('currency', $row->currency ?? 'MXN') }}"
            required
        >
    </div>

    <div class="col-md-4">
        <label class="form-label">Support email</label>
        <input
            type="email"
            name="support_email"
            class="form-control"
            value="{{ old('support_email', $row->support_email ?? '') }}"
        >
    </div>

    <div class="col-md-3">
        <label class="form-label">Support phone</label>
        <input
            type="text"
            name="support_phone"
            class="form-control"
            value="{{ old('support_phone', $row->support_phone ?? '') }}"
        >
    </div>

    <div class="col-md-2">
        <label class="form-label">Color</label>
        <input
            type="text"
            name="primary_color"
            class="form-control"
            value="{{ old('primary_color', $row->primary_color ?? '') }}"
            placeholder="#4682B4"
        >
    </div>
</div>

<div class="mt-4 d-flex gap-2">
    <button class="btn btn-primary">{{ $actionLabel ?? 'Guardar' }}</button>
    <a href="{{ route('sysadmin.tenants.index') }}" class="btn btn-outline-secondary">Volver</a>
</div>