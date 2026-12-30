import React, { useRef, useState } from "react";
import { AlertCircle, CheckCircle2, Download, FileSpreadsheet, UploadCloud, X } from "lucide-react";

export default function ImportSectionModal({
    isOpen,
    onClose,
    onImport,
    onDownloadTemplate,
    importing,
    importError,
    importRowErrors = [],
    importResult,
}) {
    const [file, setFile] = useState(null);
    const [localError, setLocalError] = useState(null);
    const fileInputRef = useRef(null);

    if (!isOpen) return null;

    const handleFileChange = (e) => {
        const selected = e.target.files?.[0];
        if (selected) {
            setFile(selected);
            setLocalError(null);
        }
    };

    const handleDrop = (e) => {
        e.preventDefault();
        const dropped = e.dataTransfer.files?.[0];
        if (dropped && (dropped.name.endsWith(".xlsx") || dropped.name.endsWith(".xls"))) {
            setFile(dropped);
            setLocalError(null);
        } else {
            setLocalError("Format berkas harus berupa Excel (.xlsx atau .xls).");
        }
    };

    const handleSubmit = async (e) => {
        e.preventDefault();
        if (!file) {
            setLocalError("Silakan pilih berkas Excel terlebih dahulu.");
            return;
        }
        setLocalError(null);
        await onImport(file);
    };

    const handleClose = () => {
        setFile(null);
        setLocalError(null);
        onClose();
    };

    const displayError = localError || importError;

    return (
        <div
            style={{
                position: "fixed",
                top: 0,
                left: 0,
                right: 0,
                bottom: 0,
                backgroundColor: "rgba(15, 23, 42, 0.45)",
                backdropFilter: "blur(4px)",
                display: "flex",
                alignItems: "center",
                justifyContent: "center",
                zIndex: 9999,
                padding: "20px",
            }}
        >
            <div
                style={{
                    backgroundColor: "#fff",
                    borderRadius: "16px",
                    border: "1px solid #e2e8f0",
                    width: "100%",
                    maxWidth: "560px",
                    boxShadow: "0 20px 25px -5px rgba(0,0,0,0.1), 0 10px 10px -5px rgba(0,0,0,0.04)",
                    overflow: "hidden",
                }}
            >
                {/* Header */}
                <div
                    style={{
                        padding: "18px 24px",
                        borderBottom: "1px solid #e2e8f0",
                        display: "flex",
                        alignItems: "center",
                        justifyContent: "space-between",
                        backgroundColor: "#f8fafc",
                    }}
                >
                    <div style={{ display: "flex", alignItems: "center", gap: "10px" }}>
                        <div
                            style={{
                                width: "36px",
                                height: "36px",
                                borderRadius: "10px",
                                backgroundColor: "#e0e7ff",
                                color: "#153B73",
                                display: "flex",
                                alignItems: "center",
                                justifyContent: "center",
                            }}
                        >
                            <FileSpreadsheet size={18} />
                        </div>
                        <div>
                            <h3 style={{ margin: 0, fontSize: "15px", fontWeight: 700, color: "#0f172a" }}>
                                Import Section, Area Location &amp; Area Manager
                            </h3>
                            <p style={{ margin: "2px 0 0", fontSize: "12px", color: "#64748b" }}>
                                Unggah template Excel untuk menambah atau menggabungkan relasi section.
                            </p>
                        </div>
                    </div>
                    <button
                        type="button"
                        onClick={handleClose}
                        style={{
                            border: "none",
                            background: "transparent",
                            color: "#64748b",
                            cursor: "pointer",
                            padding: "4px",
                        }}
                    >
                        <X size={18} />
                    </button>
                </div>

                {/* Body */}
                <form onSubmit={handleSubmit} style={{ padding: "20px 24px" }}>
                    {/* Download Template Banner */}
                    <div
                        style={{
                            display: "flex",
                            alignItems: "center",
                            justifyContent: "space-between",
                            gap: "12px",
                            padding: "12px 14px",
                            backgroundColor: "#f0f9ff",
                            border: "1px solid #bae6fd",
                            borderRadius: "10px",
                            marginBottom: "16px",
                        }}
                    >
                        <div style={{ fontSize: "12px", color: "#0369a1", lineHeight: 1.4 }}>
                            <strong>Belum punya format?</strong> Unduh template Excel beserta daftar referensi
                            Department &amp; User aktif dari database.
                        </div>
                        <button
                            type="button"
                            onClick={onDownloadTemplate}
                            style={{
                                display: "flex",
                                alignItems: "center",
                                gap: "6px",
                                padding: "8px 12px",
                                borderRadius: "8px",
                                border: "1px solid #0284c7",
                                backgroundColor: "#fff",
                                color: "#0284c7",
                                fontSize: "12px",
                                fontWeight: 700,
                                cursor: "pointer",
                                whiteSpace: "nowrap",
                            }}
                        >
                            <Download size={14} /> Download Template
                        </button>
                    </div>

                    {/* Dropzone */}
                    <div
                        onDragOver={(e) => e.preventDefault()}
                        onDrop={handleDrop}
                        onClick={() => fileInputRef.current?.click()}
                        style={{
                            border: "2px dashed #cbd5e1",
                            borderRadius: "12px",
                            padding: "26px 16px",
                            textAlign: "center",
                            cursor: "pointer",
                            backgroundColor: file ? "#f8fafc" : "#fff",
                            marginBottom: "16px",
                        }}
                    >
                        <input
                            ref={fileInputRef}
                            type="file"
                            accept=".xlsx,.xls"
                            onChange={handleFileChange}
                            style={{ display: "none" }}
                        />
                        <UploadCloud size={28} style={{ color: "#153B73", margin: "0 auto 8px" }} />
                        {file ? (
                            <div>
                                <div style={{ fontSize: "13px", fontWeight: 700, color: "#0f172a" }}>{file.name}</div>
                                <div style={{ fontSize: "12px", color: "#64748b", marginTop: "2px" }}>
                                    {(file.size / 1024).toFixed(1)} KB — klik untuk ganti berkas
                                </div>
                            </div>
                        ) : (
                            <div>
                                <div style={{ fontSize: "13px", fontWeight: 600, color: "#0f172a" }}>
                                    Klik atau seret file Excel ke sini
                                </div>
                                <div style={{ fontSize: "12px", color: "#64748b", marginTop: "2px" }}>
                                    Format yang didukung: .xlsx, .xls (maks. 10 MB)
                                </div>
                            </div>
                        )}
                    </div>

                    {/* Error Box */}
                    {displayError && (
                        <div
                            style={{
                                backgroundColor: "#fef2f2",
                                border: "1px solid #fecaca",
                                borderRadius: "10px",
                                padding: "12px 14px",
                                color: "#b91c1c",
                                fontSize: "12.5px",
                                marginBottom: "16px",
                            }}
                        >
                            <div style={{ display: "flex", alignItems: "center", gap: "8px", fontWeight: 700 }}>
                                <AlertCircle size={15} />
                                <span>{importRowErrors.length > 0 ? "Import dibatalkan (terdapat error validasi):" : displayError}</span>
                            </div>
                            {importRowErrors.length > 0 && (
                                <ul style={{ margin: "8px 0 0 18px", padding: 0, maxHeight: "140px", overflowY: "auto" }}>
                                    {importRowErrors.map((errMsg, idx) => (
                                        <li key={idx} style={{ marginBottom: "3px" }}>
                                            {errMsg}
                                        </li>
                                    ))}
                                </ul>
                            )}
                        </div>
                    )}

                    {/* Success Box */}
                    {importResult && (
                        <div
                            style={{
                                backgroundColor: "#f0fdf4",
                                border: "1px solid #bbf7d0",
                                borderRadius: "10px",
                                padding: "12px 14px",
                                color: "#15803d",
                                fontSize: "12.5px",
                                marginBottom: "16px",
                            }}
                        >
                            <div style={{ display: "flex", alignItems: "center", gap: "8px", fontWeight: 700 }}>
                                <CheckCircle2 size={15} />
                                <span>Import berhasil diproses!</span>
                            </div>
                            <div style={{ marginTop: "6px", fontSize: "12px", color: "#166534" }}>
                                Baris diproses: <strong>{importResult.rows_processed}</strong> &bull; Section baru:{" "}
                                <strong>{importResult.sections_created}</strong> &bull; Area Location baru:{" "}
                                <strong>{importResult.locations_created}</strong> &bull; Area Manager baru:{" "}
                                <strong>{importResult.managers_created}</strong>
                            </div>
                        </div>
                    )}

                    {/* Footer */}
                    <div style={{ display: "flex", justifyContent: "flex-end", gap: "10px" }}>
                        <button
                            type="button"
                            onClick={handleClose}
                            style={{
                                padding: "9px 16px",
                                borderRadius: "8px",
                                border: "1px solid #cbd5e1",
                                backgroundColor: "#fff",
                                color: "#475569",
                                fontSize: "13px",
                                fontWeight: 600,
                                cursor: "pointer",
                            }}
                        >
                            Tutup
                        </button>
                        <button
                            type="submit"
                            disabled={importing || !file}
                            style={{
                                padding: "9px 18px",
                                borderRadius: "8px",
                                border: "none",
                                background: importing || !file ? "#94a3b8" : "linear-gradient(135deg, #1d4ed8, #153B73)",
                                color: "#fff",
                                fontSize: "13px",
                                fontWeight: 700,
                                cursor: importing || !file ? "not-allowed" : "pointer",
                            }}
                        >
                            {importing ? "Mengimport..." : "Mulai Import"}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    );
}
