<div class="row g-3">
    <div class="col-md-6">
        <label class="form-label">Nombre</label>
        <input
            type="text"
            name="name"
            class="form-control"
            value="{{ old('name', $row->user_name ?? '') }}"
            required
        >
    </div>

    <div class="col-md-6">
        <label class="form-label">Email</label>
        <input
            type="email"
            name="email"
            class="form-control"
            value="{{ old('email', $row->email ?? '') }}"
            required
        >
    </div>

    <div class="col-md-4">
        <label class="form-label">
            {{ $row ? 'Nueva contraseña (opcional)' : 'Contraseña' }}
        </label>
        <input
            type="password"
            name="password"
            class="form-control"
            {{ $row ? '' : 'required' }}
        >
    </div>

    <div class="col-md-4">
        <label class="form-label">Estatus usuario</label>
        <select name="user_status" class="form-select" required>
            @foreach(['active', 'inactive', 'blocked'] as $status)
                <option
                    value="{{ $status }}"
                    {{ old('user_status', $row->user_status ?? 'active') === $status ? 'selected' : '' }}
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
                    {{ old('membership_status', $row->membership_status ?? 'active') === $status ? 'selected' : '' }}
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
                    {{ (string) old('role_id', $row->role_id ?? '') === (string) $role->id ? 'selected' : '' }}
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
                    {{ (string) old('organization_id', $row->organization_id ?? '') === (string) $org->id ? 'selected' : '' }}
                >
                    {{ $org->name }}
                </option>
            @endforeach
        </select>
    </div>
</div>

<div class="mt-4 d-flex gap-2">
    <button class="btn btn-primary">{{ $actionLabel }}</button>
    <a href="{{ route('portal.users.index') }}" class="btn btn-outline-secondary">Volver</a>
</div>