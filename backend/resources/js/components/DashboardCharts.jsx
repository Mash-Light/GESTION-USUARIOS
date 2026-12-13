import { ArrowRight } from 'lucide-react';

export default function DashboardCharts({ activity, onAudit }) {
    const days = activity?.days || [];
    const total = (activity?.success || 0) + (activity?.failed || 0);
    const percent = total ? (100 * activity.success) / total : null;
    const maximum = Math.max(1, ...days.map((day) => day.success));
    const points = days
        .map(
            (day, index) =>
                `${(index / 6) * 640},${190 - (day.success / maximum) * 170}`,
        )
        .join(' ');
    return (
        <section className="content-grid">
            <article className="panel activity-panel">
                <div className="panel-header">
                    <div>
                        <p className="eyebrow">Últimos 7 días</p>
                        <h2>Actividad de sesiones</h2>
                    </div>
                    <span className="select-button">Esta semana</span>
                </div>
                <div className="chart-summary">
                    <strong>{activity?.success ?? '—'}</strong>
                    <span>inicios de sesión registrados</span>
                </div>
                {total ? (
                    <div className="chart">
                        <div className="chart-y">
                            <span>{maximum}</span>
                            <span>{Math.round(maximum / 2)}</span>
                            <span>0</span>
                        </div>
                        <div className="chart-area">
                            <div className="chart-lines">
                                <i />
                                <i />
                                <i />
                                <i />
                            </div>
                            <svg
                                className="chart-svg"
                                viewBox="0 0 640 210"
                                preserveAspectRatio="none"
                                role="img"
                                aria-label="Inicios de sesión diarios"
                            >
                                <title>
                                    {days
                                        .map(
                                            (day) =>
                                                `${day.date}: ${day.success}`,
                                        )
                                        .join('; ')}
                                </title>
                                <defs>
                                    <linearGradient
                                        id="chartFill"
                                        x1="0"
                                        x2="0"
                                        y1="0"
                                        y2="1"
                                    >
                                        <stop
                                            offset="0%"
                                            stopColor="#45b5df"
                                            stopOpacity=".28"
                                        />
                                        <stop
                                            offset="100%"
                                            stopColor="#45b5df"
                                            stopOpacity="0"
                                        />
                                    </linearGradient>
                                </defs>
                                <polygon
                                    points={`0,210 ${points} 640,210`}
                                    fill="url(#chartFill)"
                                />
                                <polyline
                                    points={points}
                                    fill="none"
                                    stroke="#1395c7"
                                    strokeWidth="3"
                                />
                                {days.map((day, index) => (
                                    <circle
                                        key={day.date}
                                        cx={(index / 6) * 640}
                                        cy={190 - (day.success / maximum) * 170}
                                        r="4"
                                        fill="#1395c7"
                                    >
                                        <title>
                                            {day.date}: {day.success}
                                        </title>
                                    </circle>
                                ))}
                            </svg>
                            <div className="chart-x">
                                {days.map((day) => (
                                    <span key={day.date}>
                                        {new Date(
                                            `${day.date}T12:00:00`,
                                        ).toLocaleDateString('es', {
                                            weekday: 'short',
                                        })}
                                    </span>
                                ))}
                            </div>
                        </div>
                    </div>
                ) : (
                    <p className="chart-empty">
                        No hay accesos registrados en este período.
                    </p>
                )}
            </article>
            <article className="panel access-panel">
                <div className="panel-header">
                    <div>
                        <p className="eyebrow">Últimos 7 días</p>
                        <h2>Resumen de acceso</h2>
                    </div>
                </div>
                <div
                    className="access-ring"
                    style={{
                        background: total
                            ? `conic-gradient(#18ad99 ${percent * 3.6}deg, #f2a17e 0deg)`
                            : '#edf2f4',
                    }}
                >
                    <div className="ring-inner">
                        <strong>
                            {percent === null ? '—' : `${percent.toFixed(1)}%`}
                        </strong>
                        <span>{total ? 'exitosos' : 'Sin registros'}</span>
                    </div>
                </div>
                <div className="access-legend">
                    <div>
                        <span className="legend-dot dot-success" />
                        <span>Accesos exitosos</span>
                        <strong>{activity?.success ?? '—'}</strong>
                    </div>
                    <div>
                        <span className="legend-dot dot-danger" />
                        <span>Intentos fallidos</span>
                        <strong>{activity?.failed ?? '—'}</strong>
                    </div>
                </div>
                {onAudit && (
                    <button className="outline-button" onClick={onAudit}>
                        Ver reporte completo <ArrowRight size={16} />
                    </button>
                )}
            </article>
        </section>
    );
}
