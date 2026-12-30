import { useState, useCallback, useEffect, useRef } from 'react';
import axios from 'axios';
import { useDatatableReload } from '@DS/Utils/datatableReload';

export default function useDraft() {
    const [search, setSearch] = useState('');
    const [page, setPage] = useState(1);
    const [limit, setLimit] = useState(10);
     const [pagination, setPagination] = useState({ current_page: 1, last_page: 1, total: 0 });
    const [docs, setDocs] = useState([]);
    const [loading, setLoading] = useState(true);
    const [fetchError, setFetchError] = useState('');
    const [selectedIds, setSelectedIds] = useState([]);
    const [columnFilters, setColumnFilters] = useState({
        company: '',
        business_process: '',
        department: '',
        pic: '',
        module: '',
        category: '',
        document_level: '',
        mapping: '',
        document_number: '',
        title: '',
        status: '',
    });

    const abortControllerRef = useRef(null);
    const inFlightRef = useRef(false);

    const fetchDocuments = useCallback((silent = false) => {
        if (silent && inFlightRef.current) return Promise.resolve();
        if (!silent && abortControllerRef.current) {
            abortControllerRef.current.abort();
        }
        const controller = new AbortController();
        abortControllerRef.current = controller;
        inFlightRef.current = true;
        if (!silent) setLoading(true);
        setFetchError('');
        return axios.get('/api/document-system/documents?status=2',{
            signal: controller.signal,
            params: {
                page: page,
                limit: limit,
                search: search,
                _t: Date.now(),
                filter_company: columnFilters.company,
                filter_business_process: columnFilters.business_process,
                filter_department: columnFilters.department,
                filter_pic: columnFilters.pic,
                filter_module: columnFilters.module,
                filter_category: columnFilters.category,
                filter_document_level: columnFilters.document_level,
                filter_mapping: columnFilters.mapping,
                filter_document_number: columnFilters.document_number,
                filter_title: columnFilters.title,
                filter_status: columnFilters.status,
            }
        })
            .then(res => {
                setDocs(res.data?.result?.data || []);
                setPagination({
                    current_page: res.data?.result?.current_page || 1,
                    last_page: res.data?.result?.last_page || 1,
                    total: res.data?.result?.total || 0,
                });
            })
            .catch(err => {
                if (axios.isCancel(err)) return;
                console.error("Error fetching draft documents", err);
                setFetchError(err?.response?.data?.message ?? 'Gagal memuat draf.');
            })
            .finally(() => {
                if (abortControllerRef.current === controller) {
                    inFlightRef.current = false;
                    abortControllerRef.current = null;
                    if (!silent) setLoading(false);
                }
            });
    }, [search, page, limit, columnFilters]);

    useEffect(() => {
        return () => abortControllerRef.current?.abort();
    }, []);

     // Reset page to 1 on search change
    useEffect(() => {
        setPage(1);
    }, [search]);

    // Reset page to 1 on limit change
    useEffect(() => {
        setPage(1);
    }, [limit]);

     // reset page to 1 on columnFilters change
    useEffect(() => {
        setPage(1);
    }, [columnFilters]);

    useEffect(() => {
        fetchDocuments();
    }, [fetchDocuments]);

    useDatatableReload(fetchDocuments, 'document');

    const handleEdit = useCallback(() => {
        if (selectedIds.length === 1) {
            window.location.href = `/document-system/active/edit/${selectedIds[0]}`;
        }
    }, [selectedIds]);

    const handleDelete = useCallback(async () => {
        if (selectedIds.length === 0) return;
        if (confirm(`Apakah Anda yakin ingin menghapus ${selectedIds.length} draf terpilih?`)) {
            try {
                await axios.post('/api/document-system/documents/destroy', {
                    ids: selectedIds
                });
                setSelectedIds([]);
                fetchDocuments();
            } catch (err) {
                console.error("Delete failed", err);
                alert('Gagal menghapus draf. Silakan coba lagi.');
            }
        }
    }, [selectedIds, fetchDocuments]);

    return { 
        search, 
        setSearch, 
        docs, 
        loading, 
        fetchError,
        selectedIds, 
        setSelectedIds, 
        handleEdit, 
        handleDelete,
        limit,
        setLimit,
        page,
        setPage,
        pagination,
        setPagination,
        fetchDocuments,
        columnFilters,
        setColumnFilters,
    };
}
