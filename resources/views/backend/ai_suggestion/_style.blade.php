<style>
/* TEXT FIX */
.product-name {
    display: -webkit-box !important;
    -webkit-line-clamp: 3;
    -webkit-box-orient: vertical;
    overflow: hidden;
    white-space: normal !important;
    word-break: break-word;
}


/* ===== BUTTON NỔI ===== */
.btn-3d {
    border-radius: 12px;
    padding: 8px 14px;
    font-weight: 500;
    transition: all 0.2s;
    box-shadow: 0 6px 14px rgba(0,0,0,0.12);
}
.btn-3d:hover {
    transform: translateY(-2px);
}
.btn-main {
    background: linear-gradient(135deg, #1f5f6b, #164e63);
    color: white;
}
.btn-main:active {
    transform: translateY(1px);
    box-shadow: 0 3px 8px rgba(0,0,0,0.2);
}
.intro-y.box {
    overflow: visible !important;
}

/* TREND ICON */
.trend-up {
    color: #16a34a;
    font-weight: bold;
}
.trend-down {
    color: #dc2626;
    font-weight: bold;
}
.trend-same {
    color: #64748b;
}
.group:hover .trend-tooltip {
    opacity: 1 !important;
    transform: translateX(-50%) scale(1);
}
.trend-tooltip {
    position: absolute;
    bottom: 130%;
    left: 50%;
    transform: translateX(-50%) scale(0.95);
    background: white;
    padding: 8px 10px;
    border-radius: 12px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.15);
    z-index: 9999;
    min-width: 120px;
    transition: all 0.25s ease;
    opacity: 0;
    pointer-events: none;
}
.forecast-badge {
    background: #fee2e2;
    color: #dc2626;
    padding: 2px 8px;
    border-radius: 8px;
    font-size: 13px;
}

/* TABLE */
.table-modern th {
    font-size: 15px;
}
.table-report {
    min-width: 1200px;
    table-layout: fixed;
}
.table-report th,
.table-report td {
    white-space: nowrap;
    overflow: visible !important;
    text-overflow: ellipsis;
    box-shadow: none !important;
}
.table-report tbody tr {
    position: relative;
    z-index: 1;
}
.table-report tbody tr:hover {
    z-index: 9999;
}
.col-forecast {
    position: relative;
}

/* ===== FIX MÀU BẢNG ===== */
.table-report tbody tr.row-bg-red > td {
    background-color: #fff0f0 !important;
}
.table-report tbody tr.row-bg-yellow > td {
    background-color: #fffdeb !important;
}
.table-report tbody tr.row-bg-green > td {
    background-color: #effef3 !important;
}
.table-report tbody tr.row-bg-red:hover > td {
    background-color: #fccaca !important;
}
.table-report tbody tr.row-bg-yellow:hover > td {
    background-color: #fcf7bb !important;
}
.table-report tbody tr.row-bg-green:hover > td {
    background-color: #bcfed3 !important;
}
</style>