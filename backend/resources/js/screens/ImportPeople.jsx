import { useState } from 'react';
import { api, getErrorMessage } from '../services/api';
import { Panel, Title, Table } from '../components/Display';

export default function Import({ note }) {
    const [file, setFile] = useState(null);
    const [batch, setBatch] = useState(null);
    const [error, setError] = useState('');
    const [busy, setBusy] = useState(false);
    return (
        <>
            <Title
                tag="CARGA MASIVA"
                title="Importar personas"
                desc="Importación CSV idempotente, con validación de filas."
            />
            <Panel
                title="Archivo CSV"
                subtitle="Hasta 2 MB. Encabezados requeridos: identification, first_name, first_surname, second_surname, birth_date"
            >
                <form
                    className="import-form"
                    onSubmit={async (x) => {
                        x.preventDefault();
                        setError('');
                        setBatch(null);
                        setBusy(true);
                        const d = new FormData();
                        d.append('file', file);
                        try {
                            const a = await api.post('/api/imports/people', d);
                            setBatch(a.data.data);
                            note(
                                a.data.idempotent_replay
                                    ? 'Archivo ya procesado sin duplicar.'
                                    : 'Importación completada.',
                            );
                        } catch (z) {
                            setError(getErrorMessage(z));
                        } finally {
                            setBusy(false);
                        }
                    }}
                >
                    <input
                        type="file"
                        aria-label="Archivo de personas CSV"
                        disabled={busy}
                        accept=".csv,text/csv"
                        required
                        onChange={(x) => setFile(x.target.files[0])}
                    />
                    {error && (
                        <div className="error" role="alert">
                            {error}
                        </div>
                    )}
                    <button className="primary" disabled={!file || busy}>
                        {busy ? 'Procesando archivo…' : 'Importar CSV'}
                    </button>
                </form>
                {batch && (
                    <div role="status">
                        <p className="success">
                            Lote procesado: {batch.created_count} creadas,{' '}
                            {batch.skipped_count} omitidas de {batch.rows_seen}{' '}
                            filas.
                        </p>
                        {batch.errors?.length > 0 && (
                            <Table
                                headers={['FILA', 'CAMPO', 'ERROR']}
                                rows={batch.errors.map((item) => [
                                    item.row,
                                    item.field ||
                                        Object.keys(item.fields || {}).join(
                                            ', ',
                                        ) ||
                                        'Registro',
                                    Array.isArray(item.message)
                                        ? item.message.join(' ')
                                        : item.message,
                                ])}
                            />
                        )}
                        {batch.errors_truncated && (
                            <p>
                                El informe muestra los primeros errores. Revisa
                                y corrige el archivo antes de cargarlo de nuevo.
                            </p>
                        )}
                    </div>
                )}
                <a
                    className="link"
                    href={
                        'data:text/csv;charset=utf-8,' +
                        encodeURIComponent(
                            'identification,first_name,first_surname,second_surname,birth_date\n0123456789,Ana,Pérez,López,1995-03-10',
                        )
                    }
                    download="plantilla-personas.csv"
                >
                    Descargar plantilla
                </a>
            </Panel>
        </>
    );
}
