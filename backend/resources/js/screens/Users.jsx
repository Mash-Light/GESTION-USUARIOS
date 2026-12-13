import { useEffect, useState } from 'react';
import { api, getErrorMessage } from '../services/api';
import {
    Panel,
    Table,
    Title,
    Pagination,
    CollectionState,
} from '../components/Display';
import usePaginatedCollection from '../services/usePaginatedCollection';
import Modal from '../components/Modal';

export default function Users({ note, perms, userId }) {
    const [page, setPage] = useState(1);
    const [sort, setSort] = useState('name');
    const [direction, setDirection] = useState('asc');
    const [status, setStatus] = useState('');
    const [personSearch, setPersonSearch] = useState('');
    const [personPage, setPersonPage] = useState(1);
    const [busy, setBusy] = useState(false);
    const [roles, setRoles] = useState([]);
    const [search, setSearch] = useState('');
    const [personId, setPersonId] = useState('');
    const [role, setRole] = useState('viewer');
    const [error, setError] = useState('');
    const [credential, setCredential] = useState(null);
    const result = usePaginatedCollection('/api/users', {
        q: search,
        page,
        sort,
        direction,
        status,
    });
    const candidates = usePaginatedCollection(
        perms.includes('users.create') ? '/api/people' : null,
        { q: personSearch, page: personPage, without_account: 1 },
    );
    const rows = result.data;
    const people = candidates.data;
    const load = result.reload;
    const loadPeople = candidates.reload;
    useEffect(() => {
        api.get('/api/roles')
            .then((x) => setRoles(x.data))
            .catch((failure) => setError(getErrorMessage(failure)));
    }, []);
    const createAccount = async () => {
        setError('');
        setBusy(true);
        try {
            const x = await api.post('/api/users', {
                person_id: personId,
                role,
            });
            setCredential({
                user: x.data.data,
                password: x.data.temporary_password,
            });
            setPersonId('');
            load();
            loadPeople();
        } catch (x) {
            setError(getErrorMessage(x));
        } finally {
            setBusy(false);
        }
    };
    const updateRole = async (id, newRole) => {
        try {
            await api.put('/api/users/' + id, { role: newRole });
            load();
            note('Rol actualizado.');
        } catch (x) {
            note(getErrorMessage(x));
        }
    };
    const unlock = async (id) => {
        try {
            await api.post('/api/users/' + id + '/unlock');
            load();
            note('Cuenta desbloqueada.');
        } catch (x) {
            note(getErrorMessage(x));
        }
    };
    const deactivate = async (id) => {
        if (!confirm('¿Desactivar esta cuenta?')) return;
        try {
            await api.delete('/api/users/' + id);
            load();
            note('Cuenta desactivada.');
        } catch (x) {
            note(getErrorMessage(x));
        }
    };
    return (
        <>
            <Title
                tag="CONTROL DE ACCESO"
                title="Usuarios"
                desc="Administra cuentas, roles y estado de acceso."
            />
            <Panel
                title="Cuentas de usuario"
                subtitle="Cada cuenta está asociada a una persona."
                extra={
                    <input
                        className="search"
                        aria-label="Buscar usuarios"
                        placeholder="Buscar..."
                        value={search}
                        onChange={(e) => {
                            setSearch(e.target.value);
                            setPage(1);
                        }}
                    />
                }
            >
                <div className="list-controls">
                    <label>
                        Ordenar por{' '}
                        <select
                            value={sort}
                            onChange={(event) => {
                                setSort(event.target.value);
                                setPage(1);
                            }}
                        >
                            <option value="name">Nombre</option>
                            <option value="username">Usuario</option>
                            <option value="email">Correo</option>
                        </select>
                    </label>
                    <label>
                        Dirección{' '}
                        <select
                            value={direction}
                            onChange={(event) => {
                                setDirection(event.target.value);
                                setPage(1);
                            }}
                        >
                            <option value="asc">Ascendente</option>
                            <option value="desc">Descendente</option>
                        </select>
                    </label>
                    <label>
                        Estado{' '}
                        <select
                            value={status}
                            onChange={(event) => {
                                setStatus(event.target.value);
                                setPage(1);
                            }}
                        >
                            <option value="">Todos</option>
                            <option value="locked">Bloqueados</option>
                        </select>
                    </label>
                </div>
                <CollectionState result={result} />
                <Table
                    empty={
                        result.loading
                            ? 'Cargando usuarios…'
                            : 'No hay usuarios para mostrar.'
                    }
                    headers={[
                        'USUARIO',
                        'PERSONA',
                        'ROL',
                        'ESTADO',
                        'ACCIONES',
                    ]}
                    rows={rows.map((u) => [
                        <>
                            <b>{u.username || u.email}</b>
                            <br />
                            {u.email}
                        </>,
                        u.person?.identification || '-',
                        perms.includes('users.update') &&
                        u.id !== userId &&
                        !u.roles?.some((item) => item.name === 'admin') ? (
                            <select
                                aria-label={'Rol de ' + u.name}
                                value={u.roles?.[0]?.name || 'viewer'}
                                onChange={(e) =>
                                    updateRole(u.id, e.target.value)
                                }
                            >
                                {roles.map((r) => (
                                    <option key={r.id} value={r.name}>
                                        {r.label}
                                    </option>
                                ))}
                            </select>
                        ) : (
                            u.roles?.[0]?.label || '-'
                        ),
                        u.locked_at ? 'Bloqueada' : 'Activa',
                        <>
                            {u.id !== userId &&
                                !u.roles?.some(
                                    (item) => item.name === 'admin',
                                ) &&
                                u.locked_at &&
                                perms.includes('users.update') && (
                                    <button onClick={() => unlock(u.id)}>
                                        Desbloquear
                                    </button>
                                )}
                            {u.id !== userId &&
                                !u.roles?.some(
                                    (item) => item.name === 'admin',
                                ) &&
                                perms.includes('users.delete') && (
                                    <button onClick={() => deactivate(u.id)}>
                                        Desactivar
                                    </button>
                                )}
                        </>,
                    ])}
                />
                <Pagination result={result} onPage={setPage} />
            </Panel>
            {perms.includes('users.create') && (
                <Panel
                    title="Crear acceso"
                    subtitle="La contraseña temporal se entrega una vez y debe cambiarse al iniciar."
                >
                    {error && <div className="error">{error}</div>}
                    <div className="inline">
                        <input
                            aria-label="Buscar persona sin cuenta"
                            placeholder="Buscar persona sin cuenta"
                            value={personSearch}
                            onChange={(event) => {
                                setPersonSearch(event.target.value);
                                setPersonPage(1);
                                setPersonId('');
                            }}
                        />
                        <select
                            aria-label="Persona"
                            value={personId}
                            onChange={(e) => setPersonId(e.target.value)}
                        >
                            <option value="">Selecciona persona</option>
                            {people.map((x) => (
                                <option key={x.id} value={x.id}>
                                    {x.first_name} {x.first_surname} ·{' '}
                                    {x.identification}
                                </option>
                            ))}
                        </select>
                        <select
                            aria-label="Rol"
                            value={role}
                            onChange={(e) => setRole(e.target.value)}
                        >
                            {roles.map((x) => (
                                <option key={x.id} value={x.name}>
                                    {x.label}
                                </option>
                            ))}
                        </select>
                        <button
                            className="primary"
                            disabled={
                                !personId ||
                                busy ||
                                !roles.some((item) => item.name === role)
                            }
                            onClick={createAccount}
                        >
                            {busy ? 'Creando…' : 'Crear cuenta'}
                        </button>
                    </div>
                    <CollectionState result={candidates} />
                    <Pagination
                        result={candidates}
                        onPage={(next) => {
                            setPersonPage(next);
                            setPersonId('');
                        }}
                    />
                </Panel>
            )}
            {credential && (
                <Modal
                    title="Acceso inicial creado"
                    close={() => setCredential(null)}
                >
                    <p>
                        Comparte la clave por un canal seguro. El usuario deberá
                        cambiarla al ingresar.
                    </p>
                    <label>
                        Nombre de usuario
                        <input readOnly value={credential.user.username} />
                    </label>
                    <label>
                        Correo de acceso
                        <input readOnly value={credential.user.email} />
                    </label>
                    <label>
                        Contraseña temporal
                        <input
                            readOnly
                            type="text"
                            autoComplete="off"
                            value={credential.password}
                        />
                    </label>
                    <button
                        className="primary"
                        onClick={() =>
                            navigator.clipboard?.writeText(credential.password)
                        }
                    >
                        Copiar contraseña
                    </button>
                </Modal>
            )}
        </>
    );
}
