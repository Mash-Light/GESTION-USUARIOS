import { useState } from 'react';
import { api, getErrorMessage } from '../services/api';
import { Panel, Title } from '../components/Display';

export default function Profile({ user, onUser, note }) {
    const [form, setForm] = useState({
        first_name: user.person?.first_name || '',
        first_surname: user.person?.first_surname || '',
        second_surname: user.person?.second_surname || '',
        birth_date: user.person?.birth_date?.slice(0, 10) || '',
    });
    const [error, setError] = useState('');
    const [saving, setSaving] = useState(false);
    async function save(event) {
        event.preventDefault();
        setError('');
        setSaving(true);
        try {
            const response = await api.put('/api/auth/profile', form);
            onUser(response.data.user);
            note('Tus datos se actualizaron.');
        } catch (failure) {
            setError(getErrorMessage(failure));
        } finally {
            setSaving(false);
        }
    }
    return (
        <>
            <Title
                tag="MI CUENTA"
                title={'Bienvenido, ' + user.name}
                desc="Consulta tu actividad y actualiza tus datos personales."
            />
            <Panel title="Información de acceso">
                <dl className="account-details">
                    <div>
                        <dt>Usuario</dt>
                        <dd>{user.username}</dd>
                    </div>
                    <div>
                        <dt>Correo</dt>
                        <dd>{user.email}</dd>
                    </div>
                    <div>
                        <dt>Última sesión anterior</dt>
                        <dd>
                            {user.last_session_at
                                ? new Date(user.last_session_at).toLocaleString(
                                      'es',
                                  )
                                : 'Primer acceso registrado'}
                        </dd>
                    </div>
                    <div>
                        <dt>Intentos fallidos</dt>
                        <dd>{user.failed_attempts ?? 0}</dd>
                    </div>
                </dl>
            </Panel>
            {user.person && (
                <Panel
                    title="Mis datos"
                    subtitle="La identificación y los permisos solo pueden modificarse mediante el procedimiento administrativo autorizado."
                >
                    <form className="profile-form" onSubmit={save}>
                        {Object.entries({
                            first_name: 'Nombres',
                            first_surname: 'Primer apellido',
                            second_surname: 'Segundo apellido',
                            birth_date: 'Fecha de nacimiento',
                        }).map(([field, label]) => (
                            <label key={field}>
                                {label}
                                <input
                                    type={
                                        field === 'birth_date' ? 'date' : 'text'
                                    }
                                    maxLength={80}
                                    required={[
                                        'first_name',
                                        'first_surname',
                                    ].includes(field)}
                                    value={form[field]}
                                    onChange={(event) =>
                                        setForm({
                                            ...form,
                                            [field]: event.target.value,
                                        })
                                    }
                                />
                            </label>
                        ))}
                        {error && (
                            <p className="error" role="alert">
                                {error}
                            </p>
                        )}
                        <button className="primary" disabled={saving}>
                            {saving ? 'Guardando…' : 'Guardar mis datos'}
                        </button>
                    </form>
                </Panel>
            )}
        </>
    );
}
