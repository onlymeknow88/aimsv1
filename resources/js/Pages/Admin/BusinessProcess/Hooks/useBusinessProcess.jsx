import { useCallback, useEffect, useState } from "react";

import axios from "axios";

const BASE = "/api/admin/business-processes";

const emptyForm = {
    name: "",
    code: "",
    document_code: "",
    head_id: "",
};

export default function useBusinessProcess() {
    // Data
    const [businessProcesses, setBusinessProcesses] = useState([]);
    const [users, setUsers] = useState([]);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState(null);
    const [search, setSearch] = useState("");
    const [page, setPage] = useState(1);
    const [limit, setLimit] = useState(10);
    const [pagination, setPagination] = useState({ current_page: 1, last_page: 1, total: 0 });

    // Modal (create/edit)
    const [modalOpen, setModalOpen] = useState(false);
    const [editId, setEditId] = useState(null);
    const [form, setForm] = useState(emptyForm);
    const [submitting, setSubmitting] = useState(false);
    const [formError, setFormError] = useState(null);

    // Modal (delete confirmation)
    const [deleteTarget, setDeleteTarget] = useState(null);
    const [deleting, setDeleting] = useState(false);
    const [deleteError, setDeleteError] = useState(null);

    // ── Fetch ──────────────────────────────────────────────────────────────────
    const fetchMasterData = useCallback(async () => {
        try {
            const response = await axios.get(`${BASE}/master-data`);
            setUsers(response.data?.result?.users || []);
        } catch (e) {
            console.error("Gagal memuat master data users:", e);
        }
    }, []);

    const fetchBusinessProcesses = useCallback(async () => {
        setLoading(true);
        setError(null);
        try {
            const response = await axios.get(BASE, { params: { search, page, limit } });
            setBusinessProcesses(response.data?.result?.data || []);
            setPagination({
                current_page: response.data?.result?.current_page || 1,
                last_page: response.data?.result?.last_page || 1,
                total: response.data?.result?.total || 0,
            });
        } catch (e) {
            setError("Gagal memuat data bisnis proses.");
            console.error(e);
        } finally {
            setLoading(false);
        }
    }, [search, page, limit]);

    // Reset page to 1 on search change
    useEffect(() => {
        setPage(1);
    }, [search]);

    // Reset page to 1 on limit change
    useEffect(() => {
        setPage(1);
    }, [limit]);

    useEffect(() => {
        fetchMasterData();
        fetchBusinessProcesses();
    }, [fetchMasterData, fetchBusinessProcesses]);

    // ── Modal helpers (create/edit) ──────────────────────────────────────────
    const openCreateModal = () => {
        setEditId(null);
        setForm(emptyForm);
        setFormError(null);
        setModalOpen(true);
    };

    const openEditModal = (bp) => {
        setEditId(bp.id);
        setForm({
            name: bp.name || "",
            code: bp.code || "",
            document_code: bp.document_code || "",
            head_id: bp.head_id || "",
        });
        setFormError(null);
        setModalOpen(true);
    };

    const closeModal = () => {
        setModalOpen(false);
        setEditId(null);
        setForm(emptyForm);
        setFormError(null);
    };

    const setField = (field, value) => {
        setForm((prev) => ({ ...prev, [field]: value }));
    };

    const handleSubmit = async (e) => {
        e.preventDefault();
        setSubmitting(true);
        setFormError(null);
        try {
            if (editId) {
                await axios.post(`${BASE}/${editId}/update`, form);
            } else {
                await axios.post(BASE, form);
            }
            closeModal();
            fetchBusinessProcesses();
        } catch (e) {
            const message =
                e.response?.data?.message ||
                Object.values(e.response?.data?.errors || {})[0]?.[0] ||
                "Gagal menyimpan data.";
            setFormError(message);
            console.error(e);
        } finally {
            setSubmitting(false);
        }
    };

    // ── Modal helpers (delete confirmation) ──────────────────────────────────
    const openDeleteModal = (bp) => {
        setDeleteTarget(bp);
        setDeleteError(null);
    };

    const closeDeleteModal = () => {
        if (deleting) return;
        setDeleteTarget(null);
        setDeleteError(null);
    };

    const confirmDelete = async () => {
        if (!deleteTarget) return;
        setDeleting(true);
        setDeleteError(null);
        try {
            await axios.post(`${BASE}/${deleteTarget.id}/delete`);
            setDeleteTarget(null);
            fetchBusinessProcesses();
        } catch (e) {
            const message = e.response?.data?.message || "Gagal menghapus data.";
            setDeleteError(message);
            console.error(e);
        } finally {
            setDeleting(false);
        }
    };

    return {
        businessProcesses,
        users,
        loading,
        error,
        search,
        setSearch,
        fetchBusinessProcesses,
        page,
        setPage,
        limit,
        setLimit,
        pagination,
        // modal create/edit
        modalOpen,
        setModalOpen,
        editId,
        form,
        setField,
        submitting,
        formError,
        openCreateModal,
        openEditModal,
        closeModal,
        handleSubmit,
        // modal delete confirmation
        deleteTarget,
        deleting,
        deleteError,
        openDeleteModal,
        closeDeleteModal,
        confirmDelete,
    };
}
