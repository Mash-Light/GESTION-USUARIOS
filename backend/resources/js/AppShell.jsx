import Brand from './components/Brand';
import {
    LayoutDashboard,
    UsersRound,
    ShieldCheck,
    Activity,
    UploadCloud,
    UserRound,
    Menu,
    LogOut,
    X,
} from 'lucide-react';
import { Fragment, useEffect, useRef, useState } from 'react';
import { api, getErrorMessage } from './services/api';
import Audit from './screens/Audit';
import Dashboard from './screens/BoltDashboard';
import People from './screens/People';
import Users from './screens/Users';
import Roles from './screens/Roles';
import Import from './screens/ImportPeople';
import { Login, ChangePassword } from './screens/Authentication';
import Profile from './screens/Profile';

export default function App() {
    const [user, setUser] = useState(null);
    const [page, setPage] = useState('/welcome');
    const [loading, setLoading] = useState(true);
    const [bootError, setBootError] = useState('');
    const [toast, setToast] = useState('');
    const [mobileMenuOpen, setMobileMenuOpen] = useState(false);
    const [isMobile, setIsMobile] = useState(
        () => window.matchMedia('(max-width: 760px)').matches,
    );
    const menuButtonRef = useRef(null);
    const sidebarRef = useRef(null);
    const [sessionMessage, setSessionMessage] = useState('');
    const [resetScreen, setResetScreen] = useState(() =>
        location.pathname.startsWith('/reset-password/'),
    );
    const note = (x) => {
        setToast(x);
        setTimeout(() => setToast(''), 3500);
    };
    useEffect(() => {
        const query = window.matchMedia('(max-width: 760px)');
        const updateViewport = (event) => {
            setIsMobile(event.matches);
            setMobileMenuOpen(false);
        };
        query.addEventListener('change', updateViewport);
        return () => query.removeEventListener('change', updateViewport);
    }, []);
    useEffect(() => {
        if (!isMobile || !mobileMenuOpen) return;
        sidebarRef.current?.querySelector('nav button')?.focus();
        const closeOnEscape = (event) => {
            if (event.key === 'Tab') {
                const controls = [
                    ...sidebarRef.current.querySelectorAll(
                        'button:not(:disabled), a[href], input, select',
                    ),
                ];
                const first = controls[0];
                const last = controls[controls.length - 1];
                if (event.shiftKey && document.activeElement === first) {
                    event.preventDefault();
                    last?.focus();
                } else if (!event.shiftKey && document.activeElement === last) {
                    event.preventDefault();
                    first?.focus();
                }
                return;
            }
            if (event.key !== 'Escape') return;
            event.preventDefault();
            setMobileMenuOpen(false);
            menuButtonRef.current?.focus();
        };
        document.addEventListener('keydown', closeOnEscape);
        return () => document.removeEventListener('keydown', closeOnEscape);
    }, [isMobile, mobileMenuOpen]);
    useEffect(() => {
        api.get('/api/auth/me')
            .then((r) => setUser(r.data.user))
            .catch((failure) => {
                if (![401, 419].includes(failure.response?.status))
                    setBootError(getErrorMessage(failure));
            })
            .finally(() => setLoading(false));
    }, []);
    useEffect(() => {
        const expire = () => {
            if (!user) return;
            setUser(null);
            setSessionMessage(
                'Tu sesión venció o fue revocada. Inicia sesión nuevamente.',
            );
        };
        const requirePassword = () =>
            setUser((current) =>
                current ? { ...current, must_change_password: true } : current,
            );
        window.addEventListener('session-expired', expire);
        window.addEventListener('password-change-required', requirePassword);
        return () => {
            window.removeEventListener('session-expired', expire);
            window.removeEventListener(
                'password-change-required',
                requirePassword,
            );
        };
    }, [user]);
    if (loading)
        return (
            <div className="boot" role="status">
                Preparando tu espacio...
            </div>
        );
    if (bootError)
        return (
            <div className="boot">
                <p role="alert">{bootError}</p>
                <button type="button" onClick={() => location.reload()}>
                    Reintentar conexión
                </button>
            </div>
        );
    if (!user || resetScreen)
        return (
            <>
                <Login
                    onLogin={(loggedIn) => {
                        setUser(loggedIn);
                        setSessionMessage('');
                        setResetScreen(false);
                        setPage('/welcome');
                        history.replaceState(null, '', '/');
                    }}
                    message={sessionMessage}
                    onResetDone={() => {
                        setUser(null);
                        setResetScreen(false);
                        history.replaceState(null, '', '/');
                    }}
                    note={note}
                />
                {toast && (
                    <div className="toast" role="status">
                        {toast}
                    </div>
                )}
            </>
        );
    if (user.must_change_password)
        return (
            <ChangePassword
                onDone={() => setUser({ ...user, must_change_password: false })}
            />
        );
    const menu = user.menu || [];
    const allowedPage = menu.some((item) => item.path === page)
        ? page
        : '/welcome';
    return (
        <div className="app-shell">
            <aside
                ref={sidebarRef}
                className={mobileMenuOpen ? 'sidebar sidebar-open' : 'sidebar'}
                inert={isMobile && !mobileMenuOpen}
                aria-hidden={isMobile && !mobileMenuOpen ? true : undefined}
            >
                <div className="sidebar-top">
                    <Brand />
                    <button
                        className="sidebar-close"
                        aria-label="Cerrar menú"
                        onClick={() => setMobileMenuOpen(false)}
                    >
                        <X size={20} />
                    </button>
                </div>
                <div className="workspace-switcher">
                    <div className="workspace-avatar">U</div>
                    <div>
                        <strong>Umanage</strong>
                        <span>Administración central</span>
                    </div>
                </div>
                <p className="menu-label">Espacio de trabajo</p>
                <nav
                    className="main-nav"
                    id="main-navigation"
                    aria-label="Navegación principal"
                >
                    {[
                        ...menu.filter(
                            (item) =>
                                !['/welcome', '/roles'].includes(item.path),
                        ),
                        ...menu.filter((item) =>
                            ['/roles', '/welcome'].includes(item.path),
                        ),
                    ].map((x, index, items) => (
                        <Fragment key={x.path}>
                            {['/roles', '/welcome'].includes(x.path) &&
                                !['/roles', '/welcome'].includes(
                                    items[index - 1]?.path,
                                ) && (
                                    <>
                                        <div className="sidebar-divider" />
                                        <p className="menu-label">
                                            Configuración
                                        </p>
                                    </>
                                )}
                            <button
                                className={
                                    x.path === page
                                        ? 'nav-item nav-item-active'
                                        : 'nav-item'
                                }
                                key={x.path}
                                aria-current={
                                    x.path === allowedPage ? 'page' : undefined
                                }
                                onClick={() => {
                                    setPage(x.path);
                                    setMobileMenuOpen(false);
                                    if (isMobile)
                                        menuButtonRef.current?.focus();
                                }}
                            >
                                {(() => {
                                    const Icon =
                                        {
                                            grid: LayoutDashboard,
                                            users: UsersRound,
                                            shield: ShieldCheck,
                                            activity: Activity,
                                            upload: UploadCloud,
                                        }[x.icon] || UserRound;
                                    return <Icon size={19} />;
                                })()}
                                {x.label}
                            </button>
                        </Fragment>
                    ))}
                </nav>
                <div className="sidebar-bottom">
                    <button
                        className="profile-row"
                        onClick={() => setPage('/welcome')}
                    >
                        <div className="profile-avatar">
                            {user.name.slice(0, 2).toUpperCase()}
                        </div>
                        <div>
                            <strong>{user.name}</strong>
                            <span>Mi cuenta</span>
                        </div>
                        <UserRound size={18} />
                    </button>
                </div>
            </aside>
            {isMobile && mobileMenuOpen && (
                <button
                    className="sidebar-backdrop"
                    type="button"
                    aria-label="Cerrar menú"
                    onClick={() => {
                        setMobileMenuOpen(false);
                        menuButtonRef.current?.focus();
                    }}
                />
            )}
            <main
                className="dashboard-content"
                inert={isMobile && mobileMenuOpen}
            >
                <header className="topbar">
                    <button
                        className="mobile-menu"
                        ref={menuButtonRef}
                        aria-label="Abrir menú"
                        aria-expanded={mobileMenuOpen}
                        aria-controls="main-navigation"
                        onClick={() => setMobileMenuOpen(!mobileMenuOpen)}
                    >
                        <Menu size={22} />
                    </button>
                    <span className="breadcrumb">
                        Espacio de trabajo /{' '}
                        <b>
                            {menu.find((x) => x.path === allowedPage)?.label ||
                                'Mi cuenta'}
                        </b>
                    </span>
                    <div className="topbar-profile">
                        <div className="profile-avatar small">
                            {user.name.slice(0, 2).toUpperCase()}
                        </div>
                        <div>
                            <strong>{user.name}</strong>
                            <span>Mi cuenta</span>
                        </div>
                        <button
                            className="logout-button"
                            title="Cerrar sesión"
                            onClick={async () => {
                                try {
                                    await api.post('/api/auth/logout');
                                    setUser(null);
                                } catch (failure) {
                                    note(getErrorMessage(failure));
                                }
                            }}
                        >
                            <LogOut size={17} /> Salir
                        </button>
                    </div>
                </header>
                <section
                    className={
                        allowedPage === '/'
                            ? 'dashboard-main'
                            : 'dashboard-main module-content'
                    }
                >
                    {allowedPage === '/welcome' ? (
                        <Profile user={user} onUser={setUser} note={note} />
                    ) : allowedPage === '/' ? (
                        <Dashboard user={user} navigate={setPage} />
                    ) : allowedPage === '/people' ? (
                        <People perms={user.permissions} note={note} />
                    ) : allowedPage === '/users' ? (
                        <Users
                            perms={user.permissions}
                            userId={user.id}
                            note={note}
                        />
                    ) : allowedPage === '/audit' ? (
                        <Audit />
                    ) : allowedPage === '/import' ? (
                        <Import note={note} />
                    ) : allowedPage === '/roles' ? (
                        <Roles note={note} />
                    ) : (
                        <Profile user={user} onUser={setUser} note={note} />
                    )}
                </section>
                <footer className="dashboard-footer">
                    © 2026 Umanage · Plataforma de gestión de identidades
                </footer>
            </main>
            {toast && (
                <div className="toast" role="status">
                    {toast}
                </div>
            )}
        </div>
    );
}
