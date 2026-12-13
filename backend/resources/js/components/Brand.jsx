export default function Brand({ inverse = false }) {
    return (
        <div className={`brand ${inverse ? 'brand-inverse' : ''}`}>
            <div className="brand-mark" aria-hidden="true">
                <span />
                <span />
            </div>
            <div>
                <strong>Umanage</strong>
                <small>GESTIÓN DE IDENTIDADES</small>
            </div>
        </div>
    );
}
