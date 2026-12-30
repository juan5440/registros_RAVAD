/**
 * Exportación PDF estándar RAVAD Ledger
 * Encabezado fijo con los dos logos y título donde solo cambia el mes.
 * Bloque inferior de firmas: solo cargos + línea de nombre y firma.
 */
(function () {
    const CARGOS = ['SECRETARIO', 'PASTOR', 'DIÁCONO', 'TESORERO'];

    function dibujarEncabezado(doc, mes, anio) {
        const logos = window.RAVAD_LOGOS || {};
        if (logos.izquierdo) {
            doc.addImage(logos.izquierdo, 'PNG', 14, 9, 24, 24);
        }
        if (logos.derecho) {
            doc.addImage(logos.derecho, 'PNG', 172, 9, 24, 24);
        }

        doc.setTextColor(20, 40, 75);
        doc.setFont('helvetica', 'bold');
        doc.setFontSize(10);
        doc.text('LIBRO DE REGISTRO DE ENTRADAS Y SALIDAS', 105, 15, { align: 'center' });
        doc.setFontSize(13);
        doc.text((mes || '') + ' RAVAD ' + (anio || ''), 105, 23, { align: 'center' });
        doc.setDrawColor(20, 40, 75);
        doc.setLineWidth(0.4);
        doc.line(14, 36, 196, 36);
        doc.setTextColor(33, 37, 41);
    }

    function dibujarFirmas(doc, startY) {
        let y = startY + 12;
        doc.setFont('helvetica', 'bold');
        doc.setFontSize(9);
        doc.setTextColor(33, 37, 41);

        CARGOS.forEach(function (cargo) {
            doc.text(cargo, 14, y);
            doc.setFont('helvetica', 'normal');
            doc.text('Nombre: ___________________________', 48, y);
            doc.text('Firma: ___________________________', 128, y);
            doc.setFont('helvetica', 'bold');
            y += 10;
        });
    }

    window.exportarPDFEstandar = function (cfg) {
        if (!window.jspdf || !window.jspdf.jsPDF) {
            alert('La librería jsPDF no está disponible.');
            return;
        }

        const { jsPDF } = window.jspdf;
        const doc = new jsPDF('p', 'mm', 'a4');

        dibujarEncabezado(doc, cfg.mes, cfg.anio);

        doc.autoTable({
            html: '#' + cfg.tablaId,
            startY: 41,
            theme: 'grid',
            styles: { fontSize: 8, cellPadding: 2, valign: 'middle' },
            headStyles: { fillColor: [20, 40, 75], textColor: 255, fontStyle: 'bold' },
            footStyles: { fillColor: [248, 249, 250], textColor: [33, 37, 41], fontStyle: 'bold' },
            columnStyles: cfg.columnStyles || {
                0: { cellWidth: 24 },
                1: { cellWidth: 20 },
                2: { cellWidth: 80 },
                3: { cellWidth: 19 },
                4: { cellWidth: 19 },
                5: { cellWidth: 20 }
            }
        });

        const finalY = doc.lastAutoTable ? doc.lastAutoTable.finalY : 60;
        if (finalY + 55 > 287) {
            doc.addPage();
            dibujarEncabezado(doc, cfg.mes, cfg.anio);
            dibujarFirmas(doc, 45);
        } else {
            dibujarFirmas(doc, finalY);
        }

        doc.save(cfg.archivo || ('Reporte_Estandar_' + cfg.mes + '_' + cfg.anio + '.pdf'));
    };
})();
