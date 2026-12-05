import * as pdfjs from 'pdfjs-dist';
import workerSource from 'pdfjs-dist/build/pdf.worker.min.mjs?url';

pdfjs.GlobalWorkerOptions.workerSrc = workerSource;

export const MAX_SERVICE_IMPORT_PDF_BYTES = 10 * 1024 * 1024;
export const MAX_SERVICE_IMPORT_PDF_PAGES = 20;

export async function readServiceImportPdf(file) {
  if (file.size > MAX_SERVICE_IMPORT_PDF_BYTES) {
    throw new Error('PDF files must be 10 MB or smaller.');
  }

  const signature = new TextDecoder().decode(await file.slice(0, 5).arrayBuffer());
  if (!file.name.toLowerCase().endsWith('.pdf') || signature !== '%PDF-') {
    throw new Error('Choose a valid PDF file.');
  }

  const loadingTask = pdfjs.getDocument({ data: await file.arrayBuffer() });
  const pdf = await loadingTask.promise;

  try {
    if (pdf.numPages > MAX_SERVICE_IMPORT_PDF_PAGES) {
      throw new Error(`PDF files must have ${MAX_SERVICE_IMPORT_PDF_PAGES} pages or fewer.`);
    }

    const lines = [];
    for (let pageNumber = 1; pageNumber <= pdf.numPages; pageNumber += 1) {
      const page = await pdf.getPage(pageNumber);
      const content = await page.getTextContent();
      const groupedLines = new Map();

      for (const item of content.items) {
        if (typeof item.str !== 'string' || !item.str.trim()) continue;
        const x = item.transform?.[4] || 0;
        const y = item.transform?.[5] || 0;
        const lineKey = Math.round(y * 2) / 2;
        const lineItems = groupedLines.get(lineKey) || [];
        lineItems.push({ x, text: item.str });
        groupedLines.set(lineKey, lineItems);
      }

      const pageLines = [...groupedLines.entries()]
        .sort(([firstY], [secondY]) => secondY - firstY)
        .map(([, items], index) => ({
          page: pageNumber,
          line: index + 1,
          text: items
            .sort((first, second) => first.x - second.x)
            .map(item => item.text)
            .join(' ')
            .replace(/\s+/g, ' ')
            .trim()
        }));

      lines.push(...pageLines);
    }

    return lines;
  } finally {
    await loadingTask.destroy();
  }
}
