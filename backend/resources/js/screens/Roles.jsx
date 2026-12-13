import { useEffect, useState } from 'react';
import { Panel, Table, Title } from '../components/Display';
import { api, getErrorMessage } from '../services/api';

const emptyForm = { name: '', label: '', permissions: [] };

export default function Roles({ note }) {
    const [roles, setRoles] = useState([]);
    const [permissions, setPermissions] = useState([]);
    const [editingRole, setEditingRole] = useState(null);
    const [form, setForm] = useState(emptyForm);
    const [error, setError] = useState('');
    const [loading, setLoading] = useState(true);
    const [saving, setSaving] = useState(false);

    useEffect(() => {
        Promise.all([api.get('/api/roles'), api.get('/api/permissions')])
            .then(([rolesResponse, permissionsResponse]) => {
                setRoles(rolesResponse.data);
                setPermissions(permissionsResponse.data);
            })
            .catch((failure) => setError(getErrorMessage(failure)))
            .finally(() => setLoading(false));
    }, []);

    function editRole(role) {
        setEditingRole(role.id);
        setError('');
        setForm({
            name: role.name,
            label: role.label,
            permissions: role.permissions.map((permission) => permission.id),
        });
    }

    function clearForm() {
        setEditingRole(null);
        setForm(emptyForm);
    }

    function togglePermission(permissionId) {
        setForm((currentForm) => ({
            ...currentForm,
            permissions: currentForm.permissions.includes(permissionId)
                ? currentForm.permissions.filter((id) => id !== permissionId)
                : [...currentForm.permissions, permissionId],
        }));
    }

    async function saveRole(event) {
        event.preventDefault();
        setError('');
        setSaving(true);

        try {
            const response = editingRole
                ? await api.put('/api/roles/' + editingRole, {
                      label: form.label,
                      permissions: form.permissions,
                  })
                : await api.post('/api/roles', form);
            const savedRole = response.data.data;
            setRoles((currentRoles) =>
                editingRole
                    ? currentRoles.map((role) =>
                          role.id === editingRole ? savedRole : role,
                      )
                    : [...currentRoles, savedRole],
            );
            clearForm();
            note('Rol guardado.');
        } catch (failure) {
            setError(getErrorMessage(failure));
        } finally {
            setSaving(false);
        }
    }

    async function deleteRole(role) {
        if (!window.confirm('¿Eliminar este rol?')) return;
        setError('');

        try {
            await api.delete('/api/roles/' + role.id);
            setRoles((currentRoles) =>
                currentRoles.filter((item) => item.id !== role.id),
            );
            if (editingRole === role.id) clearForm();
            note('Rol eliminado.');
        } catch (failure) {
            setError(getErrorMessage(failure));
        }
    }

    return (
        <>
            <Title
                tag="CONTROL DE ACCESO"
                title="Roles"
                desc="Administra los permisos de cada rol."
            />
            {error && (
                <p className="error" role="alert">
                    {error}
                </p>
            )}
            <Panel title="Roles y permisos">
                <Table
                    headers={['ROL', 'PERMISOS', 'ACCIONES']}
                    empty={
                        loading
                            ? 'Cargando roles…'
                            : 'No hay roles para mostrar.'
                    }
                    rows={roles.map((role) => [
                        role.label,
                        <div className="role-perms">
                            {role.permissions.map((permission) => (
                                <span key={permission.id}>
                                    {permission.label}
                                </span>
                            ))}
                        </div>,
                        role.name !== 'admin' && (
                            <>
                                <button
                                    type="button"
                                    onClick={() => editRole(role)}
                                >
                                    Editar
                                </button>
                                <button
                                    type="button"
                                    onClick={() => deleteRole(role)}
                                >
                                    Eliminar
                                </button>
                            </>
                        ),
                    ])}
                />
            </Panel>
            {!loading && permissions.length > 0 && (
                <Panel title={editingRole ? 'Editar rol' : 'Crear rol'}>
                    <form className="role-form" onSubmit={saveRole}>
                        <div className="inline">
                            <label>
                                Nombre interno
                                <input
                                    required
                                    maxLength={40}
                                    value={form.name}
                                    disabled={editingRole !== null}
                                    onChange={(event) =>
                                        setForm({
                                            ...form,
                                            name: event.target.value,
                                        })
                                    }
                                />
                            </label>
                            <label>
                                Etiqueta
                                <input
                                    required
                                    maxLength={80}
                                    value={form.label}
                                    onChange={(event) =>
                                        setForm({
                                            ...form,
                                            label: event.target.value,
                                        })
                                    }
                                />
                            </label>
                        </div>
                        <div className="permission-grid">
                            {permissions.map((permission) => (
                                <label key={permission.id}>
                                    <input
                                        type="checkbox"
                                        checked={form.permissions.includes(
                                            permission.id,
                                        )}
                                        onChange={() =>
                                            togglePermission(permission.id)
                                        }
                                    />
                                    {permission.label}
                                </label>
                            ))}
                        </div>
                        <button className="primary" disabled={saving}>
                            Guardar rol
                        </button>
                        {editingRole && (
                            <button type="button" onClick={clearForm}>
                                Cancelar
                            </button>
                        )}
                    </form>
                </Panel>
            )}
        </>
    );
}
