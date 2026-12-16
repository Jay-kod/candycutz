import * as pdfjs from 'pdfjs-dist';
import workerSource from 'pdfjs-dist/build/pdf.worker.min.mjs?url';

pdfjs.GlobalWorkerOptions.workerSrc = workerSource;

export const MAX_SERVICE_IMPORT_PDF_BYTES = 10 * 1024 * 1024;
export const MAX_SERVICE_IMPORT_PDF_PAGES = 20;

const ROW_Y_TOLERANCE_PT = 3;
const COLUMN_GAP_THRESHOLD_PT = 14;

function assembleVisualRowText(items) {
  const sorted = [...items].sort((a, b) => a.x - b.x);
  const rawJoined = sorted.map((item) => item.text).join(' ').replace(/\s+/g, ' ').trim();

  // If the row already uses explicit pipe separators, preserve them cleanly
  if (rawJoined.includes('|')) {
    return rawJoined;
  }

  // Otherwise, detect visual table columns using horizontal gaps between PDF text runs
  const columns = [];
  let currentCol = sorted[0]?.text || '';
  let prevEndX = (sorted[0]?.x || 0) + (sorted[0]?.width || 0);

  for (let i = 1; i < sorted.length; i += 1) {
    const item = sorted[i];
    const gap = item.x - prevEndX;
    if (gap >= COLUMN_GAP_THRESHOLD_PT) {
      columns.push(currentCol.replace(/\s+/g, ' ').trim());
      currentCol = item.text;
    } else {
      currentCol = `${currentCol} ${item.text}`;
    }
    prevEndX = Math.max(prevEndX, item.x + (item.width || 0));
  }

  if (currentCol.trim()) {
    columns.push(currentCol.replace(/\s+/g, ' ').trim());
  }

  // Only format as pipe-delimited table row when multiple distinct visual columns exist
  if (columns.length >= 2) {
    return columns.join(' | ');
  }

  return rawJoined;
}

export async function readServiceImportPdf(file) {
  if (file.size > MAX_SERVICE_IMPORT_PDF_BYTES) {
    throw new Error('Files must be 10 MB or smaller.');
  }

  const lowerName = file.name.toLowerCase();

  // Support plain CSV / TSV / TXT files directly without needing PDF conversion
  if (lowerName.endsWith('.csv') || lowerName.endsWith('.txt') || lowerName.endsWith('.tsv')) {
    const content = await file.text();
    return content
      .replace(/^\uFEFF/, '')
      .split(/\r?\n/)
      .map((text, index) => ({
        page: 1,
        line: index + 1,
        text: text.trim(),
      }))
      .filter((entry) => entry.text.length > 0);
  }

  const signature = new TextDecoder().decode(await file.slice(0, 5).arrayBuffer());
  if (!lowerName.endsWith('.pdf') || signature !== '%PDF-') {
    throw new Error('Choose a valid PDF, CSV, or TXT file.');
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
      const rowBuckets = [];

      for (const item of content.items) {
        if (typeof item.str !== 'string' || !item.str.trim()) continue;
        const x = item.transform?.[4] || 0;
        const y = item.transform?.[5] || 0;
        const width = typeof item.width === 'number' && item.width > 0
          ? item.width
          : item.str.length * 4.5;

        let bucket = rowBuckets.find((entry) => Math.abs(entry.y - y) <= ROW_Y_TOLERANCE_PT);
        if (!bucket) {
          bucket = { y, items: [] };
          rowBuckets.push(bucket);
        }
        bucket.items.push({ x, width, text: item.str });
      }

      const pageLines = rowBuckets
        .sort((a, b) => b.y - a.y)
        .map((bucket, index) => ({
          page: pageNumber,
          line: index + 1,
          text: assembleVisualRowText(bucket.items),
        }))
        .filter((entry) => entry.text.length > 0);

      lines.push(...pageLines);
    }

    return lines;
  } finally {
    await loadingTask.destroy();
  }
}
