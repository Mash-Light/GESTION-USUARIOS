export function Title({ tag, title, desc, action }) {
    return (
        <div className="title">
            <div>
                <small>{tag}</small>
                <h1>{title}</h1>
                <p>{desc}</p>
            </div>
            {action}
        </div>
    );
}

export function Panel({ title, subtitle, children, extra }) {
    return (
        <section className="panel">
            <div className="panel-head">
                <div>
                    <b>{title}</b>
                    <p>{subtitle}</p>
                </div>
                {extra}
            </div>
            {children}
        </section>
    );
}

export function Table({
    headers,
    rows,
    empty = 'No hay registros para mostrar.',
}) {
    return (
        <div className="table-wrap">
            <table>
                <thead>
                    <tr>
                        {headers.map((x) => (
                            <th key={x}>{x}</th>
                        ))}
                    </tr>
                </thead>
                <tbody>
                    {rows.length ? (
                        rows.map((r, i) => (
                            <tr key={i}>
                                {r.map((x, j) => (
                                    <td key={j}>{x}</td>
                                ))}
                            </tr>
                        ))
                    ) : (
                        <tr>
                            <td className="empty" colSpan={headers.length}>
                                {empty}
                            </td>
                        </tr>
                    )}
                </tbody>
            </table>
        </div>
    );
}

export function Events({ rows }) {
    return (
        <Table
            headers={['EVENTO', 'ACTOR', 'RESULTADO', 'FECHA']}
            rows={rows.map((x) => [
                x.event,
                x.actor?.name || 'Sistema',
                x.result,
                new Date(x.created_at).toLocaleString('es'),
            ])}
        />
    );
}

export function Pagination({ result, onPage }) {
    return (
        <nav className="pagination" aria-label="Paginación">
            <span aria-live="polite">
                {result.total} registros · Página {result.current_page} de{' '}
                {result.last_page}
            </span>
            <button
                type="button"
                disabled={result.loading || result.current_page <= 1}
                onClick={() => onPage(result.current_page - 1)}
            >
                Anterior
            </button>
            <button
                type="button"
                disabled={
                    result.loading || result.current_page >= result.last_page
                }
                onClick={() => onPage(result.current_page + 1)}
            >
                Siguiente
            </button>
        </nav>
    );
}

export function CollectionState({ result }) {
    if (result.error)
        return (
            <p className="error" role="alert">
                {result.error}{' '}
                <button type="button" onClick={result.reload}>
                    Reintentar
                </button>
            </p>
        );
    if (result.loading)
        return (
            <p className="collection-status" role="status">
                Cargando registros…
            </p>
        );
    return null;
}
