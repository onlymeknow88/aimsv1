import { useCallback, useEffect, useState } from 'react';

import axios from 'axios';

export default function useObservations(defaultType = '') {
    const [search, setSearch]         = useState('');
    const [page, setPage]             = useState(1);
    const [limit, setLimit]           = useState(10);
    const [pagination, setPagination] = useState({ current_page: 1, last_page: 1, total: 0 });
    const [docs, setDocs]             = useState([]);
    const [loading, setLoading]       = useState(true);
    const [fetchError, setFetchError] = useState('');
    const [selectedIds, setSelectedIds] = useState([]);
    const [drawerOpen, setDrawerOpen] = useState(false);
    const [selectedItem, setSelectedItem] = useState(null);

    const [columnFilters, setColumnFilters] = useState({
        type:           defaultType,
        status:         '',
        company:        '',
        department:     '',
        date_from:      '',
        date_to:        '',
        // Header column search
        fl_number:      '',
        date:           '',
        ccow:           '',
        detail_company: '',
        section:        '',
        location:       '',
        detail_location:'',
        repair_action:  '',
    });

    useEffect(() => {
        if (defaultType) {
            setColumnFilters(prev => ({ ...prev, type: defaultType }));
        }
    }, [defaultType]);

    const [masterOptions, setMasterOptions] = useState({
        companies: [],
        departments: [],
        sections: [],
    });

    useEffect(() => {
        axios.get('/api/field-leadership/master-data')
            .then(res => {
                const r = res.data?.result ?? {};
                const compMap = new Map();
                (r.companies ?? []).forEach(c => {
                    const name = (c.name || c.company_name || '').trim();
                    if (name && !compMap.has(name)) {
                        compMap.set(name, { id: name, name });
                    }
                });
                const deptMap = new Map();
                (r.departments ?? []).forEach(d => {
                    const name = (d.name || '').trim();
                    if (name && !deptMap.has(name)) {
                        deptMap.set(name, { id: name, name, dep_id: d.id });
                    }
                });
                const secMap = new Map();
                (r.sections ?? []).forEach(s => {
                    const name = (s.name || '').trim();
                    if (name && !secMap.has(name)) {
                        secMap.set(name, {
                            id: name,
                            name,
                            department_name: s.department_name,
                            department_id: s.department_id,
                        });
                    }
                });

                setMasterOptions({
                    companies: Array.from(compMap.values()),
                    departments: Array.from(deptMap.values()),
                    sections: Array.from(secMap.values()),
                });
            })
            .catch(err => {
                console.error('Failed to load master-data for table filters', err);
            });
    }, []);

    // Helper: update satu key di columnFilters (reset section jika department berganti)
    const setColumnFilter = useCallback((key, val) => {
        setColumnFilters(prev => {
            if (key === 'department' && prev.department !== val) {
                return { ...prev, department: val, section: '' };
            }
            return { ...prev, [key]: val };
        });
    }, []);

    const fetchDocs = useCallback(() => {
        setLoading(true);
        axios.get('/api/field-leadership', {
            params: {
                search,
                page,
                limit,
                type:               columnFilters.type           || undefined,
                status:             columnFilters.status         || undefined,
                date_from:          columnFilters.date_from      || undefined,
                date_to:            columnFilters.date_to        || undefined,
                // Header column search
                col_fl_number:      columnFilters.fl_number      || undefined,
                col_date:           columnFilters.date           || undefined,
                col_company:        columnFilters.company        || undefined,
                col_ccow:           columnFilters.ccow           || undefined,
                col_detail_company: columnFilters.detail_company || undefined,
                col_department:     columnFilters.department     || undefined,
                col_section:        columnFilters.section        || undefined,
                col_location:       columnFilters.location       || undefined,
                col_detail_location:columnFilters.detail_location|| undefined,
                col_repair_action:  columnFilters.repair_action  || undefined,
            },
        })
            .then(res => {
                const result = res.data?.result;
                if (result?.data) {
                    setDocs(result.data);
                    setPagination({
                        current_page: result.current_page || 1,
                        last_page:    result.last_page    || 1,
                        total:        result.total        || 0,
                    });
                } else {
                    setDocs([]);
                    setPagination({ current_page: 1, last_page: 1, total: 0 });
                }
            })
            .catch(err => {
                console.error('Fetch observations failed', err);
                setFetchError(err?.response?.data?.message ?? 'Gagal memuat data observasi.');
            })
            .finally(() => setLoading(false));
    }, [search, page, limit, columnFilters]);

    useEffect(() => { setPage(1); }, [search]);
    useEffect(() => { setPage(1); }, [limit]);
    useEffect(() => { setPage(1); }, [columnFilters]);
    useEffect(() => { fetchDocs(); }, [fetchDocs]);

    const [deleteConfirmOpen, setDeleteConfirmOpen] = useState(false);
    const [deleting, setDeleting]                     = useState(false);
    const [deleteError, setDeleteError]               = useState('');

    const requestDelete = useCallback(() => {
        if (selectedIds.length === 0) return;
        setDeleteError('');
        setDeleteConfirmOpen(true);
    }, [selectedIds]);

    const confirmDelete = useCallback(async () => {
        setDeleting(true);
        setDeleteError('');
        try {
            await axios.delete('/api/field-leadership', { data: { ids: selectedIds } });
            setSelectedIds([]);
            setDeleteConfirmOpen(false);
            fetchDocs();
        } catch (err) {
            console.error('Delete failed', err);
            setDeleteError(err?.response?.data?.message ?? 'Gagal menghapus dokumen.');
            throw err;
        } finally {
            setDeleting(false);
        }
    }, [selectedIds, fetchDocs]);

    const cancelDelete = useCallback(() => setDeleteConfirmOpen(false), []);

    const openDrawer = useCallback((item) => {
        setSelectedItem(item);
        setDrawerOpen(true);
    }, []);

    const closeDrawer = useCallback(() => {
        setDrawerOpen(false);
        setSelectedItem(null);
    }, []);

    return {
        docs, loading, fetchError,
        search, setSearch,
        page, setPage,
        limit, setLimit,
        pagination,
        selectedIds, setSelectedIds,
        columnFilters, setColumnFilters, setColumnFilter,
        fetchDocs,
        requestDelete, confirmDelete, cancelDelete,
        deleteConfirmOpen, deleting, deleteError,
        drawerOpen, openDrawer, closeDrawer,
        selectedItem,
        masterOptions,
    };
}
