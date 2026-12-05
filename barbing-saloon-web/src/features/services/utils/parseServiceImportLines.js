const HEADER_CELLS = [
  ['service name'],
  ['category', 'service category'],
  ['description'],
  ['price ngn', 'price'],
  ['duration minutes', 'duration'],
  ['active', 'status']
];

export const MAX_SERVICE_IMPORT_ROWS = 100;

function normalizeHeader(value) {
  return value.toLowerCase().replace(/[^a-z0-9]+/g, ' ').trim();
}

function splitColumns(line) {
  return line.trim().replace(/^\|/, '').replace(/\|$/, '').split('|').map(value => value.trim());
}

function isHeader(cells) {
  return cells.length === HEADER_CELLS.length
    && cells.every((cell, index) => HEADER_CELLS[index].includes(normalizeHeader(cell)));
}

function lineLocation(line, index) {
  const page = line?.page || 1;
  const lineNumber = line?.line || index + 1;
  return `Page ${page}, line ${lineNumber}`;
}

export function parseServiceImportLines(lines, categories, existingServices = []) {
  const rows = [];
  const documentErrors = [];
  let headerFound = false;

  for (const [index, entry] of lines.entries()) {
    const text = (typeof entry === 'string' ? entry : entry?.text || '').trim();
    if (!text) continue;

    const cells = splitColumns(text);
    if (isHeader(cells)) {
      headerFound = true;
      continue;
    }

    if (!headerFound) continue;

    const location = lineLocation(entry, index);
    if (!text.includes('|')) {
      documentErrors.push(`${location}: expected one pipe-delimited service row.`);
      continue;
    }

    if (cells.length !== HEADER_CELLS.length) {
      documentErrors.push(`${location}: expected 6 columns, found ${cells.length}.`);
      continue;
    }

    const [name, categoryName, description, priceText, durationText, activeText] = cells;
    const errors = [];
    const normalizedName = name.toLocaleLowerCase().trim();
    const categoryMatches = categories.filter(
      category => category.name?.toLocaleLowerCase().trim() === categoryName.toLocaleLowerCase().trim()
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

    const price = /^\d+(?:\.0+)?$/.test(priceText) ? Number(priceText) : Number.NaN;
    if (!Number.isSafeInteger(price) || price < 0) {
      errors.push('Price must be a whole NGN amount, such as 2500.');
    }

    const duration = /^\d+$/.test(durationText) ? Number(durationText) : Number.NaN;
    if (!Number.isInteger(duration) || duration < 5 || duration > 480) {
      errors.push('Duration must be a whole number from 5 to 480 minutes.');
    }

    const activeValue = activeText.toLocaleLowerCase();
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

    if (normalizedName && existingServices.some(
      service => service.name?.toLocaleLowerCase().trim() === normalizedName
    )) {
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
