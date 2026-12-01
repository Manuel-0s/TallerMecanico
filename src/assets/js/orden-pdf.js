(() => {
    const showError = (message) => {
        const alert = document.createElement('div');
        alert.className = 'alert alert-danger m-3';
        alert.setAttribute('role', 'alert');
        alert.textContent = message;
        document.body.prepend(alert);
    };

    const formatMoney = (value) => {
        const clean = value.replace(/\s+/g, ' ').trim();
        if (!clean || clean === '—') return '$0.00';
        return clean.startsWith('$') ? clean : `$${clean}`;
    };

    window.addEventListener('load', () => {
        if (!window.jspdf || !window.jspdf.jsPDF) {
            showError('No se pudo cargar jsPDF. Verifica tu conexión e inténtalo de nuevo.');
            return;
        }

        const order = document.getElementById('orden-detalle');
        const conceptsTable = document.getElementById('orden-conceptos');
        if (!order || !conceptsTable) {
            showError('No se encontraron los datos de la orden para generar el PDF.');
            return;
        }

        try {
            const { jsPDF } = window.jspdf;
            const pdf = new jsPDF({ format: 'a4', unit: 'mm' });
            const margin = 20;
            const pageWidth = pdf.internal.pageSize.getWidth();
            const pageHeight = pdf.internal.pageSize.getHeight();
            const right = pageWidth - margin;
            const colCantX = right - 32;
            const maxConceptWidth = colCantX - margin - 12;

            const read = (selector) => {
                const el = order.querySelector(selector) || document.querySelector(selector);
                return el?.textContent.replace(/\s+/g, ' ').trim() || '—';
            };

            const folio = order.querySelector('h2')?.textContent.replace(/^Orden\s*/i, '').trim() || 'orden';
            const conceptos = Array.from(conceptsTable.querySelectorAll('tbody tr'))
                .filter((row) => row.cells.length >= 5)
                .map((row) => ({
                    nombre: row.cells[0].textContent.replace(/\s+/g, ' ').trim(),
                    cantidad: row.cells[2].textContent.trim(),
                    importe: formatMoney(row.cells[4].textContent),
                }));

            let y = 24;

            const setBodyStyle = () => {
                pdf.setFont('helvetica', 'normal');
                pdf.setFontSize(10);
                pdf.setTextColor(35, 35, 35);
            };

            const drawTableHeader = () => {
                pdf.setFont('helvetica', 'bold');
                pdf.setFontSize(10);
                pdf.setTextColor(35, 35, 35);
                pdf.text('Concepto', margin, y);
                pdf.text('Cant.', colCantX, y, { align: 'right' });
                pdf.text('Importe', right, y, { align: 'right' });
                y += 3;
                pdf.setDrawColor(190, 190, 190);
                pdf.line(margin, y, right, y);
                y += 6;
                setBodyStyle();
            };

            pdf.setFont('helvetica', 'bold');
            pdf.setFontSize(19);
            pdf.setTextColor(35, 35, 35);
            pdf.text('Ficha de pago', margin, y);
            pdf.setFont('helvetica', 'normal');
            pdf.setFontSize(10);
            pdf.text(`Orden ${folio}`, right, y, { align: 'right' });

            y += 9;
            pdf.setDrawColor(190, 190, 190);
            pdf.line(margin, y, right, y);
            y += 10;

            const details = [
                ['Cliente', read('[data-pdf-field="cliente"]')],
                ['Vehículo', read('[data-pdf-field="vehiculo"]')],
                ['Fecha de ingreso', read('[data-pdf-field="fecha-ingreso"]')],
            ];
            details.forEach(([label, value]) => {
                const lines = pdf.splitTextToSize(value, right - margin - 40);
                pdf.setFont('helvetica', 'normal');
                pdf.setFontSize(9);
                pdf.setTextColor(100, 100, 100);
                pdf.text(label, margin, y);
                pdf.setFont('helvetica', 'bold');
                pdf.setFontSize(11);
                pdf.setTextColor(35, 35, 35);
                pdf.text(lines, margin + 40, y);
                y += Math.max(10, pdf.getTextDimensions(lines).h + 3);
            });

            y += 5;
            if (y + 18 > pageHeight - margin) {
                pdf.addPage();
                y = 24;
            }
            drawTableHeader();

            conceptos.forEach(({ nombre, cantidad, importe }) => {
                const lines = pdf.splitTextToSize(nombre || '—', maxConceptWidth);
                const rowHeight = Math.max(8, pdf.getTextDimensions(lines).h + 3);
                if (y + rowHeight > pageHeight - 30) {
                    pdf.addPage();
                    y = 24;
                    drawTableHeader();
                }

                pdf.text(lines, margin, y);
                pdf.text(cantidad || '0', colCantX, y, { align: 'right' });
                pdf.text(importe, right, y, { align: 'right' });
                y += rowHeight;
                pdf.setDrawColor(235, 235, 235);
                pdf.line(margin, y - 3.5, right, y - 3.5);
            });

            if (!conceptos.length) {
                setBodyStyle();
                pdf.text('No hay conceptos registrados.', margin, y);
                y += 8;
            }

            if (y + 15 > pageHeight - margin) {
                pdf.addPage();
                y = 24;
            }
            y += 5;
            pdf.setFont('helvetica', 'bold');
            pdf.setFontSize(12);
            pdf.setTextColor(35, 35, 35);
            pdf.text('Total a pagar', colCantX, y, { align: 'right' });
            pdf.text(formatMoney(read('#orden-total')), right, y, { align: 'right' });

            const fileName = `ficha-pago-${folio.replace(/[^a-zA-Z0-9_-]/g, '-')}.pdf`;
            pdf.setProperties({ title: fileName });
            window.location.replace(URL.createObjectURL(pdf.output('blob')));
        } catch (error) {
            console.error('Error al generar la ficha de pago:', error);
            showError('Ocurrió un error al generar la ficha de pago.');
        }
    }, { once: true });
})();