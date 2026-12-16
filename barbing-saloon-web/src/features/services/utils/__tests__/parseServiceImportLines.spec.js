import { describe, expect, it } from 'vitest';
import { parseServiceImportLines } from '../parseServiceImportLines';

const categories = [
  { id: 4, name: 'Signature Haircuts' },
  { id: 8, name: 'Beard & Shave' }
];

const header = 'Service Name | Category | Description | Price (NGN) | Duration (minutes) | Active';

describe('parseServiceImportLines', () => {
  it('maps valid pipe-delimited service rows to existing categories', () => {
    const result = parseServiceImportLines([
      header,
      'Classic Haircut | Signature Haircuts | Standard haircut and finish | 2500.00 | 30 | Yes',
      'Beard Trim | Beard & Shave | Shape and tidy beard | 1200 | 20 | No'
    ], categories);

    expect(result.documentErrors).toEqual([]);
    expect(result.rows).toHaveLength(2);
    expect(result.rows[0]).toMatchObject({
      name: 'Classic Haircut',
      categoryId: 4,
      price: 2500,
      durationMinutes: 30,
      isActive: true,
      errors: []
    });
    expect(result.rows[1]).toMatchObject({
      name: 'Beard Trim',
      categoryId: 8,
      isActive: false,
      errors: []
    });
  });

  it('blocks unknown categories, duplicate names, and invalid field values', () => {
    const result = parseServiceImportLines([
      header,
      'Classic Haircut | Signature Haircuts | Standard haircut | 2500 | 30 | Yes',
      'Classic Haircut | Missing Category | Standard haircut | 2500.50 | 4 | Maybe'
    ], categories, [{ name: 'Classic Haircut' }]);

    expect(result.documentErrors).toEqual([]);
    expect(result.rows.every(row => row.errors.length > 0)).toBe(true);
    expect(result.rows[1].errors).toEqual(expect.arrayContaining([
      'Unknown category "Missing Category". Use an existing service category.',
      'Price must be a whole NGN amount, such as 2500.',
      'Duration must be a whole number from 5 to 480 minutes.',
      'Active must be Yes or No.'
    ]));
  });

  it('requires the header and rejects malformed rows', () => {
    const missingHeader = parseServiceImportLines(['Classic Haircut | Signature Haircuts'], categories);
    const malformedRow = parseServiceImportLines([
      header,
      'Classic Haircut | Signature Haircuts | Standard haircut'
    ], categories);

    expect(missingHeader.documentErrors).toContain('The required six-column header row was not found.');
    expect(malformedRow.documentErrors[0]).toContain('expected 6 columns, found 3');
  });

  it('supports CSV files, wrapped PDF headers/rows, and formatted NGN prices and durations', () => {
    const csvResult = parseServiceImportLines([
      'Service Name,Category,Description,Price (NGN),Duration (minutes),Active',
      '"Royal Fade","Signature Haircuts","Precision fade, hot towel","₦5,000",45 mins,Yes',
    ], categories);

    expect(csvResult.documentErrors).toEqual([]);
    expect(csvResult.rows).toHaveLength(1);
    expect(csvResult.rows[0]).toMatchObject({
      name: 'Royal Fade',
      categoryId: 4,
      price: 5000,
      durationMinutes: 45,
      isActive: true,
      errors: [],
    });

    const wrappedPdfResult = parseServiceImportLines([
      'Service Name | Category | Description | Price (NGN) |',
      'Duration (minutes) | Active',
      'Beard Sculpt | Beard & Shave | Hot towel trim |',
      '3,500 | 35 min | Yes',
    ], categories);

    expect(wrappedPdfResult.documentErrors).toEqual([]);
    expect(wrappedPdfResult.rows).toHaveLength(1);
    expect(wrappedPdfResult.rows[0]).toMatchObject({
      name: 'Beard Sculpt',
      categoryId: 8,
      price: 3500,
      durationMinutes: 35,
      isActive: true,
      errors: [],
    });
  });
});
