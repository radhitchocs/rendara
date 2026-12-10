/**
 * PDF laporan dibuat di browser (jsPDF + autotable) dari JSON yang sama dengan pratinjau Excel,
 * sehingga server Vercel hanya menjalankan query. Dimuat dinamis hanya saat PDF diminta.
 */
import { jsPDF } from 'jspdf';
import { autoTable } from 'jspdf-autotable';
import { NUMERIC_TYPES, formatValue } from './report-format.js';

const INK = [23, 23, 23];
const MUTED = [115, 115, 115];
const MARGIN = 36;

export function buildPdf(report) {
    const landscape = report.columns.length > 6;
    const doc = new jsPDF({ orientation: landscape ? 'landscape' : 'portrait', unit: 'pt', format: 'a4' });
    const pageWidth = doc.internal.pageSize.getWidth();

    doc.setProperties({ title: `Laporan ${report.title}`, author: 'SIPinjam FIK', creator: 'SIPinjam FIK' });

    doc.setFont('helvetica', 'bold').setFontSize(15).setTextColor(...INK);
    doc.text(`SIPinjam FIK — Laporan ${report.title}`, MARGIN, MARGIN + 6);
    doc.setFont('helvetica', 'normal').setFontSize(9).setTextColor(...MUTED);
    doc.text(`Periode: ${report.meta.period}   ·   Unit: ${report.meta.unit}   ·   Dibuat: ${report.meta.generated_at}`, MARGIN, MARGIN + 22);

    // Ringkasan: pasangan label–nilai, tiga per baris
    const perRow = 3;
    const summaryRows = [];
    for (let i = 0; i < report.summary.length; i += perRow) {
        summaryRows.push(
            report.summary.slice(i, i + perRow).flatMap((item) => [item.label, formatValue(item.value, item.type)]),
        );
    }

    autoTable(doc, {
        startY: MARGIN + 32,
        body: summaryRows,
        theme: 'plain',
        margin: { left: MARGIN, right: MARGIN },
        styles: { fontSize: 9, cellPadding: { top: 2, bottom: 2, left: 0, right: 10 }, textColor: INK },
        columnStyles: { 1: { fontStyle: 'bold' }, 3: { fontStyle: 'bold' }, 5: { fontStyle: 'bold' } },
        didParseCell: (data) => {
            if (data.column.index % 2 === 0) data.cell.styles.textColor = MUTED;
        },
    });

    const columnStyles = Object.fromEntries(
        report.columns.map((column, index) => [index, NUMERIC_TYPES.includes(column.type) ? { halign: 'right' } : {}]),
    );

    const body = report.rows.length
        ? report.rows.map((row) => report.columns.map((column) => formatValue(row[column.key], column.type)))
        : [[{ content: 'Tidak ada data pada periode ini.', colSpan: report.columns.length, styles: { halign: 'center', textColor: MUTED } }]];

    autoTable(doc, {
        startY: doc.lastAutoTable.finalY + 10,
        head: [report.columns.map((column) => column.label)],
        body,
        margin: { left: MARGIN, right: MARGIN, bottom: MARGIN + 10 },
        styles: { fontSize: landscape ? 7.5 : 8.5, cellPadding: 4, textColor: INK, lineColor: [229, 229, 229], lineWidth: 0.5 },
        headStyles: { fillColor: INK, textColor: 255, fontStyle: 'bold' },
        alternateRowStyles: { fillColor: [250, 250, 250] },
        columnStyles,
        didParseCell: (data) => {
            if (data.section === 'head' && NUMERIC_TYPES.includes(report.columns[data.column.index]?.type)) {
                data.cell.styles.halign = 'right';
            }
            if (data.section === 'body' && report.rows[data.row.index]?.is_total) {
                data.cell.styles.fontStyle = 'bold';
                data.cell.styles.fillColor = [245, 245, 245];
            }
        },
    });

    const pages = doc.getNumberOfPages();
    for (let page = 1; page <= pages; page += 1) {
        doc.setPage(page);
        const y = doc.internal.pageSize.getHeight() - MARGIN / 2;
        doc.setFont('helvetica', 'normal').setFontSize(8).setTextColor(...MUTED);
        doc.text(`SIPinjam FIK · Laporan ${report.title}`, MARGIN, y);
        doc.text(`Halaman ${page} dari ${pages}`, pageWidth - MARGIN, y, { align: 'right' });
    }

    return doc.output('blob');
}
