import { useState } from 'react';
import usePaginatedCollection from '../services/usePaginatedCollection';
import {
    Panel,
    Table,
    Title,
    Pagination,
    CollectionState,
} from '../components/Display';

export default function Audit() {
    const [page, setPage] = useState(1);
    const [event, setEvent] = useState('');
    const result = usePaginatedCollection('/api/audit', { page, event });
    const events = result.data;
    return (
        <>
            <Title
                tag="TRAZABILIDAD"
                title="Auditoría"
                desc="Acciones de autenticación y administración."
            />
            <Panel title="Registro de eventos" subtitle="Historial reciente">
                <div className="list-controls">
                    <label>
                        Evento{' '}
                        <input
                            placeholder="auth.login.failed"
                            value={event}
                            onChange={(change) => {
                                setEvent(change.target.value);
                                setPage(1);
                            }}
                        />
                    </label>
                </div>
                <CollectionState result={result} />
                <Table
                    empty={
                        result.loading
                            ? 'Cargando eventos…'
                            : 'No hay eventos para mostrar.'
                    }
                    headers={[
                        'ACCIÓN',
                        'ACTOR',
                        'OBJETIVO',
                        'RESULTADO',
                        'FECHA',
                    ]}
                    rows={events.map((x) => [
                        x.event,
                        x.actor?.name || 'Sistema',
                        x.subject?.name || '-',
                        x.result,
                        new Date(x.created_at).toLocaleString('es'),
                    ])}
                />
                <Pagination result={result} onPage={setPage} />
            </Panel>
        </>
    );
}
