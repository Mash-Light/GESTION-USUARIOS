import { useCallback, useEffect, useState } from 'react';
import { api, getErrorMessage } from './api';

export default function usePaginatedCollection(endpoint, parameters = {}) {
    const [result, setResult] = useState({
        data: [],
        current_page: 1,
        last_page: 1,
        total: 0,
    });
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState('');
    const [revision, setRevision] = useState(0);
    const query = JSON.stringify(parameters);
    useEffect(() => {
        if (!endpoint) {
            setLoading(false);
            return;
        }
        const controller = new AbortController();
        setLoading(true);
        setError('');
        api.get(endpoint, {
            params: JSON.parse(query),
            signal: controller.signal,
        })
            .then((response) => setResult(response.data))
            .catch((failure) => {
                if (!controller.signal.aborted)
                    setError(getErrorMessage(failure));
            })
            .finally(() => {
                if (!controller.signal.aborted) setLoading(false);
            });
        return () => controller.abort();
    }, [endpoint, query, revision]);
    const reload = useCallback(() => setRevision((value) => value + 1), []);
    return { ...result, loading, error, reload };
}
