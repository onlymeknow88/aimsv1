import React, { useMemo } from "react";
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from "@/components/ui/table";
import {
    flexRender,
    getCoreRowModel,
    useReactTable,
} from "@tanstack/react-table";

import { Checkbox } from "@/components/ui/checkbox";
import { DebouncedInput } from "@/lib/utils";
import { Eye, Edit, CheckCircle } from "lucide-react";
import TablePagination from "@/Components/TablePagination";
import SearchableSelect from "@/Components/SearchableSelect";
import ExpandableTextListCell from "@FLS/Components/ExpandableTextListCell";

const STATUS_CONFIG = {
    Open: { text: "OPEN", color: "#ffffff", bg: "#D97706" },
    "On Review PJA": { text: "ON REVIEW PJA", color: "#ffffff", bg: "#2563EB" },
    "Pending CRS": { text: "PENDING CRS", color: "#ffffff", bg: "#7C3AED" },
    "Pending Verifikasi": { text: "PENDING VERIFIKASI", color: "#ffffff", bg: "#0284C7" },
    "On Review CRS": { text: "ON REVIEW CRS", color: "#ffffff", bg: "#0284C7" },
    "Not Followed Up": { text: "NOT FOLLOWED UP", color: "#ffffff", bg: "#DC2626" },
    Overdue: { text: "OVERDUE", color: "#ffffff", bg: "#B91C1C" },
    Closed: { text: "CLOSED", color: "#ffffff", bg: "#16A34A" },
    Draft: { text: "DRAFT", color: "#ffffff", bg: "#64748B" },
};

const TYPE_CONFIG = {
    "Planned Task Observation": { text: "PTO", color: "#ffffff", bg: "#1D4ED8" },
    "Take Time Talk": { text: "TTT", color: "#ffffff", bg: "#7E22CE" },
    "Hazard Report": { text: "HR", color: "#ffffff", bg: "#DC2626" },
};

// ID kolom yang menggunakan dropdown SearchableSelect
const SELECT_FILTER_COLUMNS = ["company", "department", "section"];

// ID kolom yang tampilkan DebouncedInput search
const SEARCHABLE_COLUMNS = [
    "fl_number", "ccow", "detail_company",
    "location", "detail_location", "repair_action",
];

// Style input date kecil di header
const DATE_INPUT_STYLE = {
    width: "100%",
    padding: "3px 6px",
    fontSize: "10px",
    fontWeight: "normal",
    border: "1px solid #e2e8f0",
    borderRadius: "4px",
    outline: "none",
    boxSizing: "border-box",
    color: "#334155",
    backgroundColor: "#fff",
    cursor: "pointer",
};

export default function FieldLeadershipTable({
    documents = [],
    selectedIds = [],
    onSelectionChange,
    visibleColumns,
    loading = false,
    pagination,
    onPageChange,
    limit = 10,
    onLimitChange,
    onView,
    onBatchApprove,
    columnFilters = {},
    onColumnFilterChange,
    masterOptions = {},
}) {
    const isAllSelected = documents.length > 0 && selectedIds.length === documents.length;

    const handleSelectAll = (checked) => {
        onSelectionChange(checked ? documents.map((d) => d.id) : []);
    };

    const handleSelectRow = (id, checked) => {
        onSelectionChange(
            checked ? [...selectedIds, id] : selectedIds.filter((x) => x !== id),
        );
    };

    const columns = useMemo(
        () => [
            {
                id: "select",
                header: () => (
                    <Checkbox checked={isAllSelected} onCheckedChange={handleSelectAll} />
                ),
                cell: ({ row }) => (
                    <Checkbox
                        checked={selectedIds.includes(row.original.id)}
                        onCheckedChange={(c) => handleSelectRow(row.original.id, c)}
                    />
                ),
            },
            {
                id: "fl_number",
                header: "Nomor FL",
                cell: ({ row }) => (
                    <span
                        onClick={() => onView?.(row.original)}
                        style={{ fontSize: "12px", fontWeight: 700, color: "var(--primary)", cursor: "pointer", textDecoration: "underline", whiteSpace: "nowrap" }}
                    >
                        {row.original.fl_number || "—"}
                    </span>
                ),
            },
            {
                id: "company",
                header: "Company",
                cell: ({ row }) => <span style={{ fontSize: "12px" }}>{row.original.company_name || "—"}</span>,
            },
            {
                id: "date",
                header: "Date",
                cell: ({ row }) => (
                    <span style={{ fontSize: "12px" }}>
                        {row.original.date
                            ? new Date(row.original.date).toLocaleDateString("id-ID", { day: "2-digit", month: "short", year: "numeric" })
                            : "—"}
                    </span>
                ),
            },
            {
                id: "ccow",
                header: "CCOW",
                cell: ({ row }) => <span style={{ fontSize: "12px" }}>{row.original.ccow_name || "—"}</span>,
            },
            {
                id: "detail_company",
                header: "Detail Company",
                cell: ({ row }) => <span style={{ fontSize: "12px" }}>{row.original.detail_company || "—"}</span>,
            },
            {
                id: "department",
                header: "Department",
                cell: ({ row }) => <span style={{ fontSize: "12px" }}>{row.original.department_name || "—"}</span>,
            },
            {
                id: "section",
                header: "Section",
                cell: ({ row }) => <span style={{ fontSize: "12px" }}>{row.original.section_name || "—"}</span>,
            },
            {
                id: "location",
                header: "Location",
                cell: ({ row }) => <span style={{ fontSize: "12px" }}>{row.original.area_location_name || "—"}</span>,
            },
            {
                id: "detail_location",
                header: "Detail Location",
                cell: ({ row }) => <span style={{ fontSize: "12px" }}>{row.original.detail_location || "—"}</span>,
            },
            {
                id: "type",
                header: () => <div style={{ textAlign: "center" }}>Type</div>,
                cell: ({ row }) => {
                    const cfg = TYPE_CONFIG[row.original.type] ?? { text: row.original.type, color: "#ffffff", bg: "#64748b" };
                    return (
                        <div style={{ display: "flex", justifyContent: "center" }}>
                            <span style={{ fontSize: "10px", fontWeight: 700, color: cfg.color, backgroundColor: cfg.bg, padding: "3px 10px", borderRadius: "10px", whiteSpace: "nowrap" }}>
                                {cfg.text}
                            </span>
                        </div>
                    );
                },
            },
            {
                id: "members",
                header: () => <div style={{ textAlign: "center" }}>Members</div>,
                cell: ({ row }) => (
                    <div style={{ textAlign: "center", fontSize: "12px", fontWeight: 600 }}>
                        {row.original.members_count || row.original.members?.length || "—"}
                    </div>
                ),
            },
            {
                id: "positive_condition",
                header: () => <div style={{ textAlign: "center" }}>Positive Condition</div>,
                cell: ({ row }) => (
                    <div style={{ textAlign: "center", fontSize: "12px", fontWeight: 600 }}>
                        {row.original.positives_count || row.original.positives?.length || "—"}
                    </div>
                ),
            },
            {
                id: "risk_condition",
                header: () => <div style={{ textAlign: "center" }}>Risk Condition</div>,
                cell: ({ row }) => (
                    <div style={{ textAlign: "center", fontSize: "12px", fontWeight: 600 }}>
                        {row.original.risks_count || row.original.risks?.length || "—"}
                    </div>
                ),
            },
            {
                id: "description_non_compliance",
                header: "Description Non Compliance",
                cell: ({ row }) => (
                    <ExpandableTextListCell
                        items={row.original.non_compliances}
                        fallback={row.original.risk_condition}
                    />
                ),
            },
            {
                id: "repair_action",
                header: "Repair Action",
                cell: ({ row }) => (
                    <ExpandableTextListCell
                        items={row.original.repair_actions}
                        fallback={row.original.repair_action}
                        accentColor="var(--primary)"
                    />
                ),
            },
            {
                id: "status",
                header: () => <div style={{ textAlign: "center" }}>Status</div>,
                cell: ({ row }) => {
                    const cfg = STATUS_CONFIG[row.original.status] ?? { text: row.original.status, color: "#ffffff", bg: "#64748b" };
                    return (
                        <div style={{ display: "flex", justifyContent: "center" }}>
                            <span style={{ fontSize: "10px", fontWeight: 700, color: cfg.color, backgroundColor: cfg.bg, padding: "3px 10px", borderRadius: "10px", whiteSpace: "nowrap" }}>
                                {cfg.text}
                            </span>
                        </div>
                    );
                },
            },
            {
                id: "actions",
                header: "Aksi",
                cell: ({ row }) => (
                    <div style={{ display: "inline-flex", gap: "6px" }}>
                        <button
                            onClick={() => onView?.(row.original)}
                            style={{ display: "inline-flex", alignItems: "center", gap: "4px", backgroundColor: "transparent", border: "1px solid var(--border-color)", borderRadius: "6px", padding: "4px 8px", fontSize: "11px", fontWeight: 600, color: "var(--primary)", cursor: "pointer" }}
                        >
                            <Eye size={12} /> Detail
                        </button>
                        {Boolean(row.original.can_edit) && (
                            <a
                                href={`/field-leadership/${row.original.id}/edit`}
                                style={{ display: "inline-flex", alignItems: "center", gap: "4px", backgroundColor: "var(--primary)", border: "none", borderRadius: "6px", padding: "4px 8px", fontSize: "11px", fontWeight: 600, color: "#fff", textDecoration: "none" }}
                            >
                                <Edit size={12} /> Edit
                            </a>
                        )}
                    </div>
                ),
            },
        ],
        [selectedIds, isAllSelected],
    );

    const columnVisibility = useMemo(() => {
        if (!visibleColumns) return {};
        return {
            fl_number: visibleColumns["Nomor FL"] ?? true,
            date: visibleColumns["Date"] ?? true,
            ccow: visibleColumns["CCOW"] ?? true,
            company: visibleColumns["Company"] ?? true,
            detail_company: visibleColumns["Detail Company"] ?? false,
            department: visibleColumns["Department"] ?? true,
            section: visibleColumns["Section"] ?? true,
            location: visibleColumns["Location"] ?? true,
            detail_location: visibleColumns["Detail Location"] ?? true,
            type: visibleColumns["Type"] ?? true,
            members: visibleColumns["Members"] ?? true,
            positive_condition: visibleColumns["Positive Condition"] ?? true,
            risk_condition: visibleColumns["Risk Condition"] ?? true,
            description_non_compliance: visibleColumns["Description Non Compliance"] ?? true,
            repair_action: visibleColumns["Repair Action"] ?? true,
            status: visibleColumns["Status"] ?? true,
        };
    }, [visibleColumns]);

    const filteredSections = useMemo(() => {
        const allSections = masterOptions?.sections || [];
        const currentDept = columnFilters?.department;
        if (!currentDept) return allSections;
        return allSections.filter((s) => !s.department_name || s.department_name === currentDept);
    }, [masterOptions?.sections, columnFilters?.department]);

    const table = useReactTable({
        data: documents,
        columns,
        state: { columnVisibility },
        getCoreRowModel: getCoreRowModel(),
    });

    const visibleColsCount = table.getVisibleFlatColumns().length;

    return (
        <div>
            <div
                role="region"
                aria-label="Daftar observasi Field Leadership"
                tabIndex={0}
                className="table-region"
                style={{ width: "100%", overflowX: "auto", WebkitOverflowScrolling: "touch" }}
            >
                <Table style={{ fontSize: "12px", minWidth: "1200px" }}>
                    <TableHeader style={{ backgroundColor: "var(--header-bg, #f8fafc)" }}>
                        {table.getHeaderGroups().map((hg) => (
                            <TableRow key={hg.id}>
                                {hg.headers.map((h) => {
                                    const isSelectFilter = SELECT_FILTER_COLUMNS.includes(h.id);
                                    const isSearchable = SEARCHABLE_COLUMNS.includes(h.id);
                                    const isDate = h.id === "date";
                                    return (
                                        <TableHead
                                            key={h.id}
                                            style={{ fontWeight: 700, fontSize: "11px", color: "var(--text-secondary)", padding: "10px 12px", verticalAlign: "top", whiteSpace: "nowrap" }}
                                        >
                                            <div style={{ display: "flex", flexDirection: "column", gap: "6px", minWidth: isSelectFilter ? "150px" : isSearchable ? "110px" : isDate ? "130px" : "auto" }}>
                                                <span>
                                                    {flexRender(h.column.columnDef.header, h.getContext())}
                                                </span>
                                                {/* Date input */}
                                                {isDate && onColumnFilterChange && (
                                                    <div onClick={(e) => e.stopPropagation()}>
                                                        <input
                                                            type="date"
                                                            value={columnFilters.date || ""}
                                                            onChange={(e) => onColumnFilterChange("date", e.target.value)}
                                                            style={DATE_INPUT_STYLE}
                                                        />
                                                    </div>
                                                )}
                                                {/* Select filter (company, department, section) */}
                                                {isSelectFilter && onColumnFilterChange && (
                                                    <div onClick={(e) => e.stopPropagation()} style={{ minWidth: "140px" }}>
                                                        <SearchableSelect
                                                            options={
                                                                h.id === "company"
                                                                    ? [{ id: "", name: "Semua Perusahaan" }, ...(masterOptions.companies || [])]
                                                                    : h.id === "department"
                                                                    ? [{ id: "", name: "Semua Departemen" }, ...(masterOptions.departments || [])]
                                                                    : [
                                                                        { id: "", name: "Semua Seksi" },
                                                                        ...filteredSections,
                                                                      ]
                                                            }
                                                            value={columnFilters[h.id] || ""}
                                                            onChange={(val) => onColumnFilterChange(h.id, val || "")}
                                                            placeholder={
                                                                h.id === "company"
                                                                    ? "Pilih Perusahaan..."
                                                                    : h.id === "department"
                                                                    ? "Pilih Departemen..."
                                                                    : "Pilih Seksi..."
                                                            }
                                                            portal={true}
                                                            compact={true}
                                                            autoSelectOnSearch={true}
                                                        />
                                                    </div>
                                                )}
                                                {/* Text search inputs */}
                                                {isSearchable && onColumnFilterChange && (
                                                    <DebouncedInput
                                                        type="text"
                                                        placeholder="Cari..."
                                                        value={columnFilters[h.id] || ""}
                                                        onChange={(val) => onColumnFilterChange(h.id, val)}
                                                        onClick={(e) => e.stopPropagation()}
                                                        style={{ width: "100%", padding: "4px 8px", fontSize: "11px", fontWeight: "normal", border: "1px solid #e2e8f0", borderRadius: "4px", outline: "none", boxSizing: "border-box", color: "#334155", backgroundColor: "#fff" }}
                                                    />
                                                )}
                                            </div>
                                        </TableHead>
                                    );
                                })}
                            </TableRow>
                        ))}
                    </TableHeader>
                    <TableBody>
                        {loading ? (
                            <TableRow>
                                <TableCell colSpan={visibleColsCount} style={{ textAlign: "center", padding: "40px 24px", color: "var(--text-secondary)" }}>
                                    Memuat data Field Leadership...
                                </TableCell>
                            </TableRow>
                        ) : table.getRowModel().rows.length === 0 ? (
                            <TableRow>
                                <TableCell colSpan={visibleColsCount} style={{ textAlign: "center", padding: "32px", color: "var(--text-muted)" }}>
                                    Belum ada data Field Leadership.
                                </TableCell>
                            </TableRow>
                        ) : (
                            table.getRowModel().rows.map((row) => (
                                <TableRow key={row.id} className="hover:bg-slate-50">
                                    {row.getVisibleCells().map((cell) => (
                                        <TableCell key={cell.id} style={{ padding: "10px 12px", whiteSpace: "nowrap" }}>
                                            {flexRender(cell.column.columnDef.cell, cell.getContext())}
                                        </TableCell>
                                    ))}
                                </TableRow>
                            ))
                        )}
                    </TableBody>
                </Table>
            </div>

            <TablePagination
                pagination={pagination}
                onPageChange={onPageChange}
                limit={limit}
                onLimitChange={onLimitChange}
            />
        </div>
    );
}
