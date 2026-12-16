const HEADER_CELLS = [
  ['service name', 'service', 'name', 'title'],
  ['category', 'service category'],
  ['description', 'details', 'summary'],
  ['price ngn', 'price', 'amount', 'price naira', 'cost'],
  ['duration minutes', 'duration mins', 'duration min', 'duration', 'minutes', 'time'],
  ['active', 'status', 'available', 'enabled']
];

export const MAX_SERVICE_IMPORT_ROWS = 100;

function normalizeHeader(value) {
  return String(value || '').toLowerCase().replace(/[^a-z0-9]+/g, ' ').trim();
}

function parseCsvRow(line) {
  const cells = [];
  let current = '';
  let inQuotes = false;

  for (let i = 0; i < line.length; i += 1) {
    const ch = line[i];
    if (ch === '"') {
      if (inQuotes && line[i + 1] === '"') {
        current += '"';
        i += 1;
      } else {
        inQuotes = !inQuotes;
      }
    } else if (ch === ',' && !inQuotes) {
      cells.push(current.trim());
      current = '';
    } else {
      current += ch;
    }
  }
  cells.push(current.trim());
  return cells;
}

function splitColumns(line, delimiter = '|') {
  const trimmed = String(line || '').trim();
  if (delimiter === '|') {
    return trimmed.replace(/^\|/, '').replace(/\|$/, '').split('|').map((value) => value.trim());
  }
  if (delimiter === '\t') {
    return trimmed.split('\t').map((value) => value.trim());
  }
  return parseCsvRow(trimmed);
}

function detectHeaderDelimiter(line) {
  for (const delimiter of ['|', '\t', ',']) {
    if (delimiter !== ',' && !line.includes(delimiter)) continue;
    if (delimiter === ',' && !line.includes(',')) continue;
    const cells = splitColumns(line, delimiter);
    if (isHeader(cells)) {
      return delimiter;
    }
  }
  return null;
}

function isHeader(cells) {
  return (
    cells.length === HEADER_CELLS.length &&
    cells.every((cell, index) => HEADER_CELLS[index].includes(normalizeHeader(cell)))
  );
}

function lineLocation(line, index) {
  const page = line?.page || 1;
  const lineNumber = line?.line || index + 1;
  return `Page ${page}, line ${lineNumber}`;
}

function parsePriceValue(raw) {
  const cleaned = String(raw || '')
    .trim()
    .replace(/^(?:₦|NGN|N)\s*/i, '')
    .replace(/,/g, '')
    .trim();
  return /^\d+(?:\.0+)?$/.test(cleaned) ? Number(cleaned) : Number.NaN;
}

function parseDurationValue(raw) {
  const cleaned = String(raw || '')
    .trim()
    .replace(/\s*(?:minutes|minute|mins|min|m)$/i, '')
    .trim();
  return /^\d+$/.test(cleaned) ? Number(cleaned) : Number.NaN;
}

function parseActiveValue(raw) {
  const normalized = String(raw || '').toLocaleLowerCase().trim();
  if (['yes', 'true', 'active', '1', 'enabled'].includes(normalized)) return 'yes';
  if (['no', 'false', 'inactive', '0', 'disabled'].includes(normalized)) return 'no';
  return normalized;
}

export function parseServiceImportLines(lines, categories, existingServices = []) {
  const rows = [];
  const documentErrors = [];
  let headerFound = false;
  let activeDelimiter = '|';

  const normalizedEntries = lines
    .map((entry, idx) => ({
      page: entry?.page || 1,
      line: entry?.line || idx + 1,
      text: (typeof entry === 'string' ? entry : entry?.text || '').trim(),
    }))
    .filter((entry) => entry.text.length > 0);

  for (let index = 0; index < normalizedEntries.length; index += 1) {
    const entry = normalizedEntries[index];
    let text = entry.text;

    // Check for header directly, or across 2 wrapped lines in a PDF
    if (!headerFound) {
      let detected = detectHeaderDelimiter(text);
      if (!detected && index + 1 < normalizedEntries.length) {
        const mergedTwo = `${text} ${normalizedEntries[index + 1].text}`.replace(/\s+/g, ' ').trim();
        detected = detectHeaderDelimiter(mergedTwo);
        if (detected) {
          index += 1;
        }
      }
      if (detected) {
        headerFound = true;
        activeDelimiter = detected;
        continue;
      }
      continue;
    }

    // Re-check repeated headers on subsequent PDF pages and skip them cleanly
    if (detectHeaderDelimiter(text)) {
      continue;
    }

    const location = lineLocation(entry, index);
    if (activeDelimiter === '|' && !text.includes('|')) {
      documentErrors.push(`${location}: expected one pipe-delimited service row.`);
      continue;
    }

    let cells = splitColumns(text, activeDelimiter);

    // If a PDF wrapped a pipe-delimited row across two lines, merge the continuation line
    if (
      activeDelimiter === '|' &&
      cells.length < HEADER_CELLS.length &&
      index + 1 < normalizedEntries.length &&
      normalizedEntries[index + 1].text.includes('|') &&
      !detectHeaderDelimiter(normalizedEntries[index + 1].text)
    ) {
      const candidateText = `${text} ${normalizedEntries[index + 1].text}`.replace(/\s+/g, ' ').trim();
      const candidateCells = splitColumns(candidateText, activeDelimiter);
      if (candidateCells.length === HEADER_CELLS.length) {
        text = candidateText;
        cells = candidateCells;
        index += 1;
      }
    }

    if (cells.length !== HEADER_CELLS.length) {
      documentErrors.push(`${location}: expected 6 columns, found ${cells.length}.`);
      continue;
    }

    const [name, categoryName, description, priceText, durationText, activeText] = cells;
    const errors = [];
    const normalizedName = name.toLocaleLowerCase().trim();
    const categoryMatches = categories.filter(
      (category) => category.name?.toLocaleLowerCase().trim() === categoryName.toLocaleLowerCase().trim()
    );

    if (!name || name.length > 255) {
      errors.push('Service name is required and must be 255 characters or fewer.');
    }
    if (!categoryName) {
      errors.push('Category is required.');
    } else if (categoryMatches.length === 0) {
      errors.push(`Unknown category "${categoryName}". Use an existing service category.`);
    } else if (categoryMatches.length > 1) {
      errors.push(`Category "${categoryName}" is ambiguous.`);
    }
    if (description.length > 5000) {
      errors.push('Description must be 5000 characters or fewer.');
    }

    const price = parsePriceValue(priceText);
    if (!Number.isSafeInteger(price) || price < 0) {
      errors.push('Price must be a whole NGN amount, such as 2500.');
    }

    const duration = parseDurationValue(durationText);
    if (!Number.isInteger(duration) || duration < 5 || duration > 480) {
      errors.push('Duration must be a whole number from 5 to 480 minutes.');
    }

    const activeValue = parseActiveValue(activeText);
    if (!['yes', 'no'].includes(activeValue)) {
      errors.push('Active must be Yes or No.');
    }

    rows.push({
      location,
      name,
      categoryName,
      description,
      price: Number.isSafeInteger(price) ? price : null,
      durationMinutes: Number.isInteger(duration) ? duration : null,
      isActive: activeValue === 'yes',
      categoryId: categoryMatches.length === 1 ? categoryMatches[0].id : null,
      errors
    });

    if (
      normalizedName &&
      existingServices.some((service) => service.name?.toLocaleLowerCase().trim() === normalizedName)
    ) {
      rows[rows.length - 1].errors.push(`A service named "${name}" already exists.`);
    }
  }

  if (!headerFound) {
    documentErrors.push('The required six-column header row was not found.');
  } else if (rows.length === 0 && documentErrors.length === 0) {
    documentErrors.push('No service rows were found below the header.');
  }

  const nameIndexes = new Map();
  for (const [index, row] of rows.entries()) {
    const key = row.name.toLocaleLowerCase().trim();
    if (!key) continue;
    const indexes = nameIndexes.get(key) || [];
    indexes.push(index);
    nameIndexes.set(key, indexes);
  }
  for (const indexes of nameIndexes.values()) {
    if (indexes.length > 1) {
      for (const index of indexes) {
        rows[index].errors.push(`The service name "${rows[index].name}" appears more than once in this PDF.`);
      }
    }
  }

  if (rows.length > MAX_SERVICE_IMPORT_ROWS) {
    documentErrors.push(`A PDF can contain at most ${MAX_SERVICE_IMPORT_ROWS} services.`);
  }

  return { rows, documentErrors };
}
