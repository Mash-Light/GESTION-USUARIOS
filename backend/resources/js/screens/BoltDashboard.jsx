import { useEffect, useState } from 'react';
import {
    UsersRound,
    CheckCircle2,
    Activity,
    AlertTriangle,
    RefreshCw,
    Sparkles,
    ArrowRight,
    Search,
    Filter,
    UserRound,
    Clock3,
} from 'lucide-react';
import { api, getErrorMessage } from '../services/api';
import usePaginatedCollection from '../services/usePaginatedCollection';
import { CollectionState, Pagination } from '../components/Display';
import DashboardCharts from '../components/DashboardCharts';

export default function Dashboard({ user, navigate }) {
    const [dashboard, setDashboard] = useState(null);
    const [error, setError] = useState('');
    const [refresh, setRefresh] = useState(0);
    const [loading, setLoading] = useState(true);
    const [search, setSearch] = useState('');
    const [status, setStatus] = useState('');
    const [page, setPage] = useState(1);
    const can = (path) => user.menu?.some((item) => item.path === path);
    const users = usePaginatedCollection(can('/users') ? '/api/users' : null, {
        q: search,
        status,
        page,
        sort: 'created_at',
        direction: 'desc',
        per_page: 10,
    });
    useEffect(() => {
        const controller = new AbortController();
        setLoading(true);
        setError('');
        api.get('/api/dashboard', { signal: controller.signal })
            .then((response) => setDashboard(response.data))
            .catch((failure) => {
                if (!controller.signal.aborted)
                    setError(getErrorMessage(failure));
            })
            .finally(() => {
                if (!controller.signal.aborted) setLoading(false);
            });
        return () => controller.abort();
    }, [refresh]);
    const stats = dashboard?.stats;
    return (
        <>
            <div className="welcome-row">
                <div>
                    <p className="eyebrow">
                        {new Date().toLocaleDateString('es', {
                            weekday: 'long',
                            day: 'numeric',
                            month: 'long',
                            year: 'numeric',
                        })}
                    </p>
                    <h1>
                        Hola, {user.name.split(' ')[0]} <span>✦</span>
                    </h1>
                    <p className="welcome-subtitle">
                        Aquí tienes una vista general de lo que está pasando
                        hoy.
                    </p>
                </div>
                <button
                    className="secondary-button"
                    disabled={loading}
                    onClick={() => {
                        setRefresh((value) => value + 1);
                        users.reload();
                    }}
                >
                    <RefreshCw size={17} />
                    {loading ? 'Actualizando…' : 'Actualizar datos'}
                </button>
            </div>
            {error && (
                <p className="error" role="alert">
                    {error}
                </p>
            )}
            <section className="insight-banner">
                <div className="insight-mark">
                    <Sparkles size={20} />
                </div>
                <div>
                    <strong>
                        La actividad de tu espacio, en un solo lugar
                    </strong>
                    <p>
                        Consulta los registros reales de acceso y
                        administración.
                    </p>
                </div>
                {can('/audit') && (
                    <button onClick={() => navigate('/audit')}>
                        Ver actividad <ArrowRight size={16} />
                    </button>
                )}
            </section>
            <section
                className="stats-grid"
                aria-label="Indicadores principales"
                aria-busy={loading}
            >
                {[
                    [
                        UsersRound,
                        'Usuarios registrados',
                        stats?.total_users,
                        'stat-blue',
                    ],
                    [
                        CheckCircle2,
                        'Personas registradas',
                        stats?.total_people,
                        'stat-green',
                    ],
                    [
                        Activity,
                        'Sesiones activas',
                        stats?.active_sessions,
                        'stat-orange',
                    ],
                    [
                        AlertTriangle,
                        'Cuentas bloqueadas',
                        stats?.locked_users,
                        'stat-red',
                    ],
                ].map(([Icon, label, value, tone]) => (
                    <article className="stat-card" key={label}>
                        <div className={`stat-icon ${tone}`}>
                            <Icon size={20} />
                        </div>
                        <div className="stat-topline">
                            <span>{label}</span>
                        </div>
                        <strong>{value ?? '—'}</strong>
                        <div className="stat-change">
                            Estado actual del sistema
                        </div>
                    </article>
                ))}
            </section>
            {!dashboard && loading && (
                <p className="collection-status" role="status">
                    Cargando actividad…
                </p>
            )}
            {dashboard && (
                <DashboardCharts
                    activity={dashboard?.activity}
                    onAudit={
                        can('/audit') ? () => navigate('/audit') : undefined
                    }
                />
            )}
            {can('/users') && (
                <section className="panel users-panel">
                    <div className="panel-header users-header">
                        <div>
                            <p className="eyebrow">Directorio</p>
                            <h2>Usuarios recientes</h2>
                            <p className="panel-description">
                                Cuentas de tu espacio, ordenadas por fecha de
                                creación.
                            </p>
                        </div>
                        {user.permissions.includes('users.create') && (
                            <button
                                className="primary-button"
                                onClick={() => navigate('/users')}
                            >
                                <UserRound size={17} />
                                Gestionar usuarios
                            </button>
                        )}
                    </div>
                    <div className="table-toolbar">
                        <div className="search-field">
                            <Search size={17} />
                            <input
                                aria-label="Buscar usuarios recientes"
                                type="search"
                                placeholder="Buscar por nombre o correo"
                                value={search}
                                onChange={(event) => {
                                    setSearch(event.target.value);
                                    setPage(1);
                                }}
                            />
                        </div>
                        <label className="filter-button">
                            <Filter size={16} />
                            <select
                                aria-label="Filtrar estado"
                                value={status}
                                onChange={(event) => {
                                    setStatus(event.target.value);
                                    setPage(1);
                                }}
                            >
                                <option value="">Todos los estados</option>
                                <option value="active">Sin bloqueo</option>
                                <option value="locked">Bloqueados</option>
                            </select>
                        </label>
                    </div>
                    <CollectionState result={users} />
                    <div className="user-table-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th>Usuario</th>
                                    <th>Rol</th>
                                    <th>Creación</th>
                                    <th>Estado</th>
                                </tr>
                            </thead>
                            <tbody>
                                {users.data.map((account, index) => (
                                    <tr key={account.id}>
                                        <td>
                                            <div className="user-cell">
                                                <div
                                                    className={`table-avatar ${['avatar-sky', 'avatar-mint', 'avatar-peach', 'avatar-lilac'][index % 4]}`}
                                                >
                                                    {account.name
                                                        .slice(0, 2)
                                                        .toUpperCase()}
                                                </div>
                                                <div>
                                                    <strong>
                                                        {account.name}
                                                    </strong>
                                                    <span>{account.email}</span>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <span className="role-text">
                                                {account.roles
                                                    .map(
                                                        (role) =>
                                                            role.label ||
                                                            role.name,
                                                    )
                                                    .join(', ')}
                                            </span>
                                        </td>
                                        <td>
                                            <span className="last-access">
                                                <Clock3 size={14} />
                                                {new Date(
                                                    account.created_at,
                                                ).toLocaleDateString('es')}
                                            </span>
                                        </td>
                                        <td>
                                            <span
                                                className={`status-badge ${account.locked_at ? 'status-blocked' : account.must_change_password ? 'status-pending' : 'status-active'}`}
                                            >
                                                {account.locked_at ? (
                                                    <AlertTriangle size={13} />
                                                ) : (
                                                    <CheckCircle2 size={13} />
                                                )}
                                                {account.locked_at
                                                    ? 'Bloqueado'
                                                    : account.must_change_password
                                                      ? 'Contraseña pendiente'
                                                      : 'Activo'}
                                            </span>
                                        </td>
                                    </tr>
                                ))}
                                {!users.loading &&
                                    !users.error &&
                                    !users.data.length && (
                                        <tr>
                                            <td colSpan={4}>
                                                No hay usuarios para estos
                                                filtros.
                                            </td>
                                        </tr>
                                    )}
                            </tbody>
                        </table>
                    </div>
                    <div className="table-footer">
                        <span>{users.total} usuarios</span>
                        <Pagination result={users} onPage={setPage} />
                    </div>
                </section>
            )}
        </>
    );
}
