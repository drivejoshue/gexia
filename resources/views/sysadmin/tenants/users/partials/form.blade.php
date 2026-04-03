@php
    $membershipRow = $membershipRow ?? null;
@endphp

<div class="row g-3">
    <div class="col-md-6">
        <label class="form-label">Nombre</label>
        <input
            type="text"
            name="name"
            class="form-control"
            value="{{ old('name', $membershipRow->user_name ?? '') }}"
            required
        >
    </div>

    <div class="col-md-6">
        <label class="form-label">Email</label>
        <input
            type="email"
            name="email"
            class="form-control"
            value="{{ old('email', $membershipRow->email ?? '') }}"
            required
        >
    </div>

    <div class="col-md-4">
        <label class="form-label">
            {{ $membershipRow ? 'Nueva contraseña (opcional)' : 'Contraseña' }}
        </label>
        <input
            type="password"
            name="password"
            class="form-control"
            {{ $membershipRow ? '' : 'required' }}
        >
    </div>

    <div class="col-md-4">
        <label class="form-label">Estatus usuario</label>
        <select name="user_status" class="form-select" required>
            @foreach(['active', 'inactive', 'blocked'] as $status)
                <option
                    value="{{ $status }}"
                    {{ old('user_status', $membershipRow->user_status ?? 'active') === $status ? 'selected' : '' }}
                >
                    {{ $status }}
                </option>
            @endforeach
        </select>
    </div>

    <div class="col-md-4">
        <label class="form-label">Estatus membership</label>
        <select name="membership_status" class="form-select" required>
            @foreach(['active', 'inactive'] as $status)
                <option
                    value="{{ $status }}"
                    {{ old('membership_status', $membershipRow->membership_status ?? 'active') === $status ? 'selected' : '' }}
                >
                    {{ $status }}
                </option>
            @endforeach
        </select>
    </div>

    <div class="col-md-6">
        <label class="form-label">Rol</label>
        <select name="role_id" class="form-select" required>
            <option value="">-- Selecciona rol --</option>
            @foreach($availableRoles as $role)
                <option
                    value="{{ $role->id }}"
                    {{ (string) old('role_id', $membershipRow->role_id ?? '') === (string) $role->id ? 'selected' : '' }}
                >
                    {{ $role->name }}
                </option>
            @endforeach
        </select>
    </div>

    <div class="col-md-6">
        <label class="form-label">Organización</label>
        <select name="organization_id" class="form-select">
            <option value="">-- Sin organización específica --</option>
            @foreach($organizations as $org)
                <option
                    value="{{ $org->id }}"
                    {{ (string) old('organization_id', $membershipRow->organization_id ?? '') === (string) $org->id ? 'selected' : '' }}
                >
                    {{ $org->name }}
                </option>
            @endforeach
        </select>
    </div>
</div>

<div class="mt-4 d-flex gap-2">
    <button class="btn btn-primary">{{ $actionLabel ?? 'Guardar' }}</button>
    <a href="{{ route('sysadmin.tenants.show', $tenantRow->tenant_id) }}" class="btn btn-outline-secondary">Volver</a>
</div>