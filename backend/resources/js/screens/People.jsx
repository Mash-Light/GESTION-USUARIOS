import { useState } from 'react';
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

export default function People({ note, perms }) {
    const [page, setPage] = useState(1);
    const [sort, setSort] = useState('first_surname');
    const [direction, setDirection] = useState('asc');
    const [saving, setSaving] = useState(false);
    const [search, setSearch] = useState('');
    const [formOpen, setFormOpen] = useState(false);
    const [editing, setEditing] = useState(null);
    const [error, setError] = useState('');
    const [form, setForm] = useState({
        first_name: '',
        first_surname: '',
        second_surname: '',
        identification: '',
        birth_date: '',
    });
    const blank = {
        first_name: '',
        first_surname: '',
        second_surname: '',
        identification: '',
        birth_date: '',
    };
    const result = usePaginatedCollection('/api/people', {
        q: search,
        page,
        sort,
        direction,
    });
    const rows = result.data;
    const load = result.reload;
    const openForm = (p) => {
        setEditing(p || null);
        setForm(
            p
                ? {
                      first_name: p.first_name,
                      first_surname: p.first_surname,
                      second_surname: p.second_surname || '',
                      identification: p.identification,
                      birth_date: p.birth_date?.slice(0, 10) || '',
                  }
                : blank,
        );
        setError('');
        setSaving(false);
        setFormOpen(true);
    };
    const savePerson = async (e) => {
        e.preventDefault();
        setError('');
        setSaving(true);
        try {
            if (editing) await api.put('/api/people/' + editing.id, form);
            else await api.post('/api/people', form);
            setFormOpen(false);
            load();
            note(editing ? 'Persona actualizada.' : 'Persona registrada.');
        } catch (x) {
            setError(getErrorMessage(x));
        } finally {
            setSaving(false);
        }
    };
    const deletePerson = async (id) => {
        if (!confirm('¿Eliminar esta persona?')) return;
        try {
            await api.delete('/api/people/' + id);
            load();
            note('Persona eliminada.');
        } catch (x) {
            note(getErrorMessage(x));
        }
    };
    const headers = ['PERSONA', 'IDENTIFICACIÓN', 'NACIMIENTO', 'CUENTA'];
    if (perms.includes('people.update') || perms.includes('people.delete'))
        headers.push('ACCIONES');
    return (
        <>
            <Title
                tag="DIRECTORIO"
                title="Personas"
                desc="Gestiona los registros personales de la organización."
                action={
                    perms.includes('people.create') && (
                        <button
                            className="primary"
                            onClick={() => openForm(null)}
                        >
                            + Nueva persona
                        </button>
                    )
                }
            />
            <Panel
                title="Directorio"
                subtitle="Identidad y estado de cada registro"
                extra={
                    <input
                        className="search"
                        aria-label="Buscar personas"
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
                            <option value="first_surname">Apellido</option>
                            <option value="first_name">Nombre</option>
                            <option value="identification">
                                Identificación
                            </option>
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
                </div>
                <CollectionState result={result} />
                <Table
                    headers={headers}
                    empty={
                        result.loading
                            ? 'Cargando personas…'
                            : 'No hay personas para mostrar.'
                    }
                    rows={rows.map((p) => {
                        const row = [
                            <>
                                <b>
                                    {p.first_name} {p.first_surname}{' '}
                                    {p.second_surname || ''}
                                </b>
                                <br />
                                Registro #{p.id}
                            </>,
                            p.identification,
                            p.birth_date || '-',
                            p.user ? 'Cuenta activa' : 'Sin cuenta',
                        ];
                        if (headers.includes('ACCIONES'))
                            row.push(
                                <>
                                    {perms.includes('people.update') && (
                                        <button onClick={() => openForm(p)}>
                                            Editar
                                        </button>
                                    )}
                                    {perms.includes('people.delete') &&
                                        !p.user && (
                                            <button
                                                onClick={() =>
                                                    deletePerson(p.id)
                                                }
                                            >
                                                Eliminar
                                            </button>
                                        )}
                                </>,
                            );
                        return row;
                    })}
                />
                <Pagination result={result} onPage={setPage} />
            </Panel>
            {formOpen && (
                <Modal
                    title={editing ? 'Editar persona' : 'Agregar persona'}
                    close={() => setFormOpen(false)}
                >
                    <form onSubmit={savePerson}>
                        {[
                            ['first_name', 'Nombres', 'text'],
                            ['first_surname', 'Primer apellido', 'text'],
                            ['second_surname', 'Segundo apellido', 'text'],
                            [
                                'identification',
                                'Identificación (10 dígitos)',
                                'text',
                            ],
                            ['birth_date', 'Fecha de nacimiento', 'date'],
                        ].map(([k, l, t]) => (
                            <label key={k}>
                                {l}
                                <input
                                    type={t}
                                    required={
                                        k !== 'second_surname' &&
                                        k !== 'birth_date'
                                    }
                                    maxLength={k === 'identification' ? 10 : 80}
                                    pattern={
                                        k === 'identification'
                                            ? '(?!.*([0-9])\\1{3})[0-9]{10}'
                                            : undefined
                                    }
                                    value={form[k]}
                                    onChange={(e) =>
                                        setForm({
                                            ...form,
                                            [k]:
                                                k === 'identification'
                                                    ? e.target.value.replace(
                                                          /\D/g,
                                                          '',
                                                      )
                                                    : e.target.value,
                                        })
                                    }
                                />
                            </label>
                        ))}
                        {error && (
                            <div className="error" role="alert">
                                {error}
                            </div>
                        )}
                        <button className="primary wide" disabled={saving}>
                            {saving
                                ? 'Guardando…'
                                : editing
                                  ? 'Guardar cambios'
                                  : 'Guardar persona'}
                        </button>
                    </form>
                </Modal>
            )}
        </>
    );
}
