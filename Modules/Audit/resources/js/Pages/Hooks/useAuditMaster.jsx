import { useCallback, useEffect, useState } from 'react';
import axios from 'axios';

export default function useAuditMaster() {
    const [master, setMaster] = useState({
        companies: [], users: [], team_roles: [], risk_severities: [],
        methods: [], eligibilities: [], safety_performances: [],
        adjustment_factors: [], categories: [], audit_types: [],
    });
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState('');

    const doFetch = useCallback(() => {
        setLoading(true);
        setError('');
        axios.get('/api/audit/master-data')
            .then((res) => setMaster((p) => ({ ...p, ...(res.data?.result ?? {}) })))
            .catch((e) => setError(e?.response?.data?.message ?? 'Gagal memuat data master'))
            .finally(() => setLoading(false));
    }, []);

    useEffect(() => { doFetch(); }, [doFetch]);

    const calcMandays = (params) =>
        axios.get('/api/audit/manday-calc', { params }).then((res) => res.data?.result);

    return { master, loading, error, refresh: doFetch, calcMandays };
}
