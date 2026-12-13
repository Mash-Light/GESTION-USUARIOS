import { useState } from 'react';
import {
    ArrowRight,
    Eye,
    EyeOff,
    Mail,
    KeyRound,
    LockKeyhole,
    Sparkles,
    ShieldCheck,
    CircleHelp,
} from 'lucide-react';
import Brand from '../components/Brand';
import { api, getErrorMessage } from '../services/api';
export function Login({ onLogin, note, message, onResetDone }) {
    const [mode, setMode] = useState(() =>
        location.pathname.startsWith('/reset-password/') ? 'reset' : 'login',
    );
    const [form, setForm] = useState({
        identifier: '',
        email: new URLSearchParams(location.search).get('email') || '',
        password: '',
        password_confirmation: '',
    });
    const [error, setError] = useState('');
    const [busy, setBusy] = useState(false);
    const [showPassword, setShowPassword] = useState(false);
    const token = location.pathname.split('/').pop();
    const submit = async (e) => {
        e.preventDefault();
        setError('');
        setBusy(true);
        try {
            if (mode === 'login')
                onLogin((await api.post('/api/auth/login', form)).data.user);
            else if (mode === 'forgot') {
                note(
                    (
                        await api.post('/api/auth/forgot-password', {
                            email: form.email,
                        })
                    ).data.message,
                );
                setMode('login');
            } else {
                note(
                    (
                        await api.post('/api/auth/reset-password', {
                            ...form,
                            token,
                        })
                    ).data.message,
                );
                setMode('login');
                history.replaceState(null, '', '/');
                onResetDone?.();
            }
        } catch (x) {
            setError(getErrorMessage(x));
        } finally {
            setBusy(false);
        }
    };
    return (
        <main className="login-shell">
            <section className="login-visual" aria-label="Bienvenida a Umanage">
                <div className="visual-orbit orbit-one" />
                <div className="visual-orbit orbit-two" />
                <div className="visual-grid" />
                <div className="visual-content">
                    <Brand inverse />
                    <div className="visual-copy">
                        <p className="eyebrow eyebrow-light">
                            <Sparkles size={14} /> Plataforma de gestión
                        </p>
                        <h1>
                            Todo tu equipo,
                            <br />
                            <em>en movimiento.</em>
                        </h1>
                        <p>
                            Administra accesos, personas y operaciones desde un
                            solo lugar. Diseñado para que cada decisión sea más
                            clara.
                        </p>
                    </div>
                    <div className="visual-note">
                        <div className="note-icon">
                            <ShieldCheck size={20} />
                        </div>
                        <div>
                            <strong>Seguridad que acompaña</strong>
                            <span>
                                Sesiones protegidas y control de acceso por rol.
                            </span>
                        </div>
                    </div>
                </div>
                <div className="visual-footer">
                    <span>© 2026 Umanage</span>
                    <span>Privacidad y seguridad</span>
                </div>
            </section>

            <section className="login-panel">
                <div className="mobile-brand">
                    <Brand />
                </div>
                <div className="login-card-wrap">
                    <div className="login-heading">
                        <div className="heading-icon">
                            <LockKeyhole size={21} />
                        </div>
                        <p className="eyebrow">Acceso seguro</p>
                        <h2>
                            {mode === 'login'
                                ? 'Qué bueno verte.'
                                : 'Recupera tu acceso.'}
                        </h2>
                        <p>
                            {mode === 'login'
                                ? 'Ingresa tus datos para continuar con tu jornada.'
                                : 'Te enviaremos un enlace para crear una nueva contraseña.'}
                        </p>
                    </div>

                    {mode === 'reset' && (
                        <p>
                            Usa al menos 8 caracteres, una mayúscula y un signo,
                            sin espacios.
                        </p>
                    )}
                    <form className="auth-form" onSubmit={submit}>
                        <label className="field-label" htmlFor="identifier">
                            Correo o nombre de usuario
                        </label>
                        <div className="input-wrap">
                            <Mail size={18} />
                            <input
                                id="identifier"
                                type={mode === 'login' ? 'text' : 'email'}
                                value={
                                    mode === 'login'
                                        ? form.identifier
                                        : form.email
                                }
                                onChange={(event) =>
                                    setForm({
                                        ...form,
                                        [mode === 'login'
                                            ? 'identifier'
                                            : 'email']: event.target.value,
                                    })
                                }
                                autoComplete={
                                    mode === 'login' ? 'username' : 'email'
                                }
                                placeholder="nombre@empresa.com"
                                required
                            />
                        </div>

                        {mode === 'reset' &&
                            ['password', 'password_confirmation'].map((key) => (
                                <label className="field-label" key={key}>
                                    {key === 'password'
                                        ? 'Nueva contraseña'
                                        : 'Confirmar contraseña'}
                                    <div className="input-wrap">
                                        <input
                                            type="password"
                                            autoComplete="new-password"
                                            required
                                            minLength={8}
                                            pattern={
                                                key === 'password'
                                                    ? '(?=.*[A-Z])(?=.*[^A-Za-z0-9\\s])[^\\s]{8,}'
                                                    : undefined
                                            }
                                            value={form[key]}
                                            onChange={(event) =>
                                                setForm({
                                                    ...form,
                                                    [key]: event.target.value,
                                                })
                                            }
                                        />
                                    </div>
                                </label>
                            ))}
                        {mode === 'login' && (
                            <>
                                <div className="field-row">
                                    <label
                                        className="field-label"
                                        htmlFor="password"
                                    >
                                        Contraseña
                                    </label>
                                    <button
                                        type="button"
                                        className="text-button"
                                        onClick={() => setMode('forgot')}
                                    >
                                        ¿La olvidaste?
                                    </button>
                                </div>
                                <div className="input-wrap">
                                    <KeyRound size={18} />
                                    <input
                                        id="password"
                                        autoComplete="current-password"
                                        type={
                                            showPassword ? 'text' : 'password'
                                        }
                                        value={form.password}
                                        onChange={(event) =>
                                            setForm({
                                                ...form,
                                                password: event.target.value,
                                            })
                                        }
                                        placeholder="Ingresa tu contraseña"
                                        required
                                    />
                                    <button
                                        type="button"
                                        className="input-action"
                                        aria-label={
                                            showPassword
                                                ? 'Ocultar contraseña'
                                                : 'Mostrar contraseña'
                                        }
                                        onClick={() =>
                                            setShowPassword(!showPassword)
                                        }
                                    >
                                        {showPassword ? (
                                            <EyeOff size={18} />
                                        ) : (
                                            <Eye size={18} />
                                        )}
                                    </button>
                                </div>
                            </>
                        )}

                        {message && <p role="status">{message}</p>}
                        {error && (
                            <div className="error" role="alert">
                                {error}
                            </div>
                        )}
                        <button
                            className="primary-button auth-button"
                            type="submit"
                            disabled={busy}
                        >
                            {busy
                                ? 'Procesando…'
                                : mode === 'login'
                                  ? 'Ingresar a mi cuenta'
                                  : mode === 'reset'
                                    ? 'Actualizar contraseña'
                                    : 'Enviar instrucciones'}{' '}
                            <ArrowRight size={18} />
                        </button>
                    </form>

                    {mode !== 'login' ? (
                        <button
                            className="back-button"
                            type="button"
                            onClick={() => {
                                setMode('login');
                                setError('');
                            }}
                        >
                            Volver al inicio de sesión
                        </button>
                    ) : (
                        <div className="login-help">
                            <CircleHelp size={16} /> Consulta con el
                            administrador de tu organización.
                        </div>
                    )}
                </div>
                <p className="panel-legal">
                    Umanage · Gestión de personas y accesos
                </p>
            </section>
        </main>
    );
}

export function ChangePassword({ onDone }) {
    const [form, setForm] = useState({
        current_password: '',
        password: '',
        password_confirmation: '',
    });
    const [error, setError] = useState('');
    const [busy, setBusy] = useState(false);
    return (
        <div className="auth">
            <div className="password-change-form">
                <small>SEGURIDAD DE LA CUENTA</small>
                <h2>Actualiza tu contraseña</h2>
                <p>
                    Por seguridad, elige una contraseña propia para continuar.
                </p>
                {error && <div className="error">{error}</div>}
                <form
                    onSubmit={async (x) => {
                        x.preventDefault();
                        setBusy(true);
                        setError('');
                        try {
                            await api.put('/api/auth/password', form);
                            onDone();
                        } catch (z) {
                            setError(getErrorMessage(z));
                        } finally {
                            setBusy(false);
                        }
                    }}
                >
                    {[
                        ['current_password', 'Contraseña actual'],
                        ['password', 'Nueva contraseña'],
                        ['password_confirmation', 'Confirmar contraseña'],
                    ].map(([k, l]) => (
                        <label key={k}>
                            {l}
                            <input
                                type="password"
                                minLength={k === 'current_password' ? 1 : 8}
                                autoComplete={
                                    k === 'current_password'
                                        ? 'current-password'
                                        : 'new-password'
                                }
                                pattern={
                                    k === 'password'
                                        ? '(?=.*[A-Z])(?=.*[^A-Za-z0-9\\s])[^\\s]{8,}'
                                        : undefined
                                }
                                required
                                value={form[k]}
                                onChange={(x) =>
                                    setForm({ ...form, [k]: x.target.value })
                                }
                            />
                        </label>
                    ))}
                    <button className="primary wide" disabled={busy}>
                        {busy ? 'Guardando…' : 'Guardar y continuar'}
                    </button>
                </form>
            </div>
        </div>
    );
}
