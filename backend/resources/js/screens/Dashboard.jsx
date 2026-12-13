import { useEffect, useState } from 'react';
import { api, getErrorMessage } from '../services/api';
import { Events, Panel, Title } from '../components/Display';

export default function Dashboard() {
    const [dashboard, setDashboard] = useState(null);
    const [error, setError] = useState('');
    useEffect(() => {
        api.get('/api/dashboard')
            .then((x) => setDashboard(x.data))
            .catch((x) => setError(getErrorMessage(x)));
    }, []);
    return (
        <>
            <Title
                tag="VISTA GENERAL"
                title="Resumen"
                desc="Una mirada clara al estado de tu organización."
            />
            {!dashboard && !error && (
                <p className="collection-status" role="status">
                    Cargando indicadores…
                </p>
            )}
            <div className="stats" aria-busy={!dashboard && !error}>
                {[
                    [
                        'Personas',
                        dashboard?.stats.total_people,
                        'Registros del directorio',
                    ],
                    [
                        'Usuarios',
                        dashboard?.stats.total_users,
                        'Cuentas activas',
                    ],
                    [
                        'Bloqueadas',
                        dashboard?.stats.locked_users,
                        'Requieren atención',
                    ],
                    [
                        'Sesiones activas',
                        dashboard?.stats.active_sessions,
                        'Sesiones vigentes',
                    ],
                    [
                        'Sesiones registradas',
                        dashboard?.stats.total_sessions,
                        'Inicios de sesión',
                    ],
                    [
                        'Intentos fallidos',
                        dashboard?.stats.failed_login_attempts,
                        'Intentos registrados',
                    ],
                ].map((x) => (
                    <article key={x[0]}>
                        <small>{x[0]}</small>
                        <b>{x[1] ?? '-'}</b>
                        <span>{x[2]}</span>
                    </article>
                ))}
            </div>
            <Panel
                title="Actividad reciente"
                subtitle="Eventos de seguridad y administración"
            >
                {error ? (
                    <p className="error" role="alert">
                        {error}
                    </p>
                ) : (
                    <Events rows={dashboard?.recent_events || []} />
                )}
            </Panel>
        </>
    );
}
