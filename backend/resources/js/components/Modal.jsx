import { useEffect, useId, useRef } from 'react';

export default function Modal({ title, close, children }) {
    const dialogRef = useRef(null);
    const titleId = useId();

    useEffect(() => {
        const dialog = dialogRef.current;
        dialog.showModal();
        return () => dialog.close();
    }, []);

    return (
        <dialog
            ref={dialogRef}
            className="modal"
            aria-labelledby={titleId}
            onCancel={(event) => {
                event.preventDefault();
                close();
            }}
        >
            <h2 id={titleId}>{title}</h2>
            <button
                type="button"
                className="x"
                aria-label="Cerrar"
                onClick={close}
            >
                ×
            </button>
            {children}
        </dialog>
    );
}
