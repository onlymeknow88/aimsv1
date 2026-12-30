import { useCallback, useEffect, useState } from 'react';
import axios from 'axios';
import { buildActiveDocumentQueryParams } from '@PICA/Utils/activeDocumentFilters';

const BASE_URL = '/api/pica/documents';

const DEFAULT_PARAMS = {
    published: 'Publish',
    status: 'Open,On Review PJA,On Review CRS,Overdue,Closed',
};

export default function useActiveDocument() {
    const [documents, setDocuments]   = useState([]);
    const [pagination, setPagination] = useState({ current_page: 1, last_page: 1, total: 0 });
    const [loading, setLoading]       = useState(false);
    const [error, setError]           = useState(null);
    const [departments, setDepartments] = useState([]);
    const [locations, setLocations]     = useState([]);

    const [search, setSearch]               = useState('');
    const [status, setStatus]               = useState('');
    const [source, setSource]               = useState('');
    const [type, setType]                   = useState('');
    const [month, setMonth]                 = useState('');
    const [year, setYear]                   = useState('');
    const [dateFrom, setDateFrom]           = useState('');
    const [dateTo, setDateTo]               = useState('');
    const [targetFrom, setTargetFrom]       = useState('');
    const [targetTo, setTargetTo]           = useState('');
    const [settlementFrom, setSettlementFrom] = useState('');
    const [settlementTo, setSettlementTo]   = useState('');
    const [locationId, setLocationId]       = useState('');
    const [departmentIds, setDepartmentIds] = useState([]);
    const [limit, setLimit]                 = useState(10);
    const [page, setPage]                   = useState(1);

    useEffect(() => {
        let cancelled = false;
        axios.get('/api/pica/master-data')
            .then(res => {
                if (cancelled) return;
                const data = res.data?.result ?? {};
                setDepartments(Array.isArray(data.departments) ? data.departments : []);
                setLocations(Array.isArray(data.locations) ? data.locations : []);
            })
            .catch(() => {
                if (!cancelled) {
                    setDepartments([]);
                    setLocations([]);
                }
            });
        return () => { cancelled = true; };
    }, []);

    const doFetch = useCallback(() => {
        setLoading(true);
        setError(null);
        const filterParams = buildActiveDocumentQueryParams({
            search,
            status: status || DEFAULT_PARAMS.status,
            source,
            type,
            month,
            year,
            dateFrom,
            dateTo,
            targetFrom,
            targetTo,
            settlementFrom,
            settlementTo,
            locationId,
            departmentIds,
        });

        axios.get(BASE_URL, {
            params: {
                ...DEFAULT_PARAMS,
                ...filterParams,
                limit,
                page,
            },
        })
        .then(res => {
            const result = res.data?.result;
            setDocuments(result?.data ?? []);
            setPagination({
                current_page: result?.current_page ?? 1,
                last_page:    result?.last_page    ?? 1,
                total:        result?.total        ?? 0,
            });
        })
        .catch(() => setError('Gagal memuat data.'))
        .finally(() => setLoading(false));
    }, [search, status, source, type, month, year, dateFrom, dateTo, targetFrom, targetTo, settlementFrom, settlementTo, locationId, departmentIds, limit, page]);

    useEffect(() => { doFetch(); }, [doFetch]);

    const resetFilters = () => {
        setSearch('');
        setStatus('');
        setSource('');
        setType('');
        setMonth('');
        setYear('');
        setDateFrom('');
        setDateTo('');
        setTargetFrom('');
        setTargetTo('');
        setSettlementFrom('');
        setSettlementTo('');
        setLocationId('');
        setDepartmentIds([]);
        setPage(1);
    };

    return {
        documents, pagination, loading, error,
        departments, locations,
        search, setSearch,
        status, setStatus,
        source, setSource,
        type, setType,
        month, setMonth,
        year, setYear,
        dateFrom, setDateFrom,
        dateTo, setDateTo,
        targetFrom, setTargetFrom,
        targetTo, setTargetTo,
        settlementFrom, setSettlementFrom,
        settlementTo, setSettlementTo,
        locationId, setLocationId,
        departmentIds, setDepartmentIds,
        limit, setLimit,
        page, setPage,
        resetFilters,
        refresh: doFetch,
    };
}