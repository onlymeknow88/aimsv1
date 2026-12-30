import { useCallback, useEffect, useState } from 'react';
import axios from 'axios';

export default function useAuditBundle(category, defaultStatus = '') {
    const [items, setItems] = useState([]);
    const [pagination, setPagination] = useState({ current_page: 1, last_page: 1, total: 0 });
    const [loading, setLoading] = useState(false);
    const [search, setSearch] = useState('');
    const [status, setStatus] = useState(defaultStatus);
    const [limit, setLimit] = useState(10);
    const [page, setPage] = useState(1);
    const [fetchError, setFetchError] = useState('');
    // Debounce search agar tiap ketikan tidak menembak API (bikin list
    // flicker / terasa ke-reset saat mengetik cepat).
    const [debouncedSearch, setDebouncedSearch] = useState('');
    useEffect(() => {
        const t = setTimeout(() => setDebouncedSearch(search), 400);
        return () => clearTimeout(t);
    }, [search]);

    const doFetch = useCallback(() => {
        setLoading(true);
        setFetchError('');
        axios.get('/api/audit/bundles', { params: { category, search: debouncedSearch, status, limit, page } })
            .then((res) => {
                const result = res.data?.result || {};
                setItems(result?.data ?? (Array.isArray(result) ? result : []));
                setPagination({
                    current_page: result?.current_page ?? 1,
                    last_page: result?.last_page ?? 1,
                    total: result?.total ?? 0,
                });
            })
            .catch((e) => setFetchError(e?.response?.data?.message ?? 'Gagal memuat data audit.'))
            .finally(() => setLoading(false));
    }, [category, debouncedSearch, status, limit, page]);

    useEffect(() => { doFetch(); }, [doFetch]);

    const remove = (id) => axios.delete(`/api/audit/bundles/${id}`).then(() => doFetch());
    const bulkRemove = (ids) => axios.post('/api/audit/bundles/bulk-delete', { ids }).then(() => doFetch());
    const updateStatus = (id, status, evaluator_ids = []) =>
        axios.post(`/api/audit/bundles/${id}/status`, { status, evaluator_ids }).then(() => doFetch());
    const addTeam = (id, payload) => axios.post(`/api/audit/bundles/${id}/teams`, payload);
    const removeTeam = (id, teamId) => axios.delete(`/api/audit/bundles/${id}/teams/${teamId}`);

    return {
        items, pagination, loading, fetchError,
        search, setSearch, status, setStatus,
        limit, setLimit, page, setPage,
        refresh: doFetch, remove, bulkRemove, updateStatus, addTeam, removeTeam,
    };
}
