const MONTH_MAP = {
  jan: '01', januari: '01',
  feb: '02', februari: '02',
  mar: '03', maret: '03',
  apr: '04', april: '04',
  mei: '05', may: '05',
  jun: '06', juni: '06',
  jul: '07', juli: '07',
  agu: '08', agt: '08', agustus: '08', aug: '08',
  sep: '09', sept: '09', september: '09',
  okt: '10', oktober: '10', oct: '10',
  nov: '11', november: '11',
  des: '12', desember: '12', dec: '12',
};

function parseIdrNumber(raw) {
  if (!raw) return null;
  let cleaned = String(raw).replace(/[^\d.,]/g, '');
  if (!cleaned) return null;

  // Strip trailing decimals like ,00 or .00
  cleaned = cleaned.replace(/[.,]\d{2}$/, '');
  const digits = cleaned.replace(/[.,]/g, '');
  const value = Number.parseInt(digits, 10);
  if (!Number.isFinite(value) || value < 500 || value > 100000000) return null;
  return value;
}

function extractDate(text) {
  const iso = text.match(/\b(20\d{2})[-/.](0?[1-9]|1[0-2])[-/.](0?[1-9]|[12]\d|3[01])\b/);
  if (iso) {
    return `${iso[1]}-${iso[2].padStart(2, '0')}-${iso[3].padStart(2, '0')}`;
  }

  const dmy = text.match(/\b(0?[1-9]|[12]\d|3[01])[-/.](0?[1-9]|1[0-2])[-/.](20\d{2}|\d{2})\b/);
  if (dmy) {
    const year = dmy[3].length === 2 ? `20${dmy[3]}` : dmy[3];
    return `${year}-${dmy[2].padStart(2, '0')}-${dmy[1].padStart(2, '0')}`;
  }

  const named = text.match(/\b(0?[1-9]|[12]\d|3[01])\s+([A-Za-z]{3,9})\s+(20\d{2})\b/i);
  if (named) {
    const month = MONTH_MAP[named[2].toLowerCase()];
    if (month) {
      return `${named[3]}-${month}-${named[1].padStart(2, '0')}`;
    }
  }

  return null;
}

function extractAmount(lines) {
  const priorityPattern = /(total|jumlah|bayar|tagihan|grand\s*total|tunai|cash|harga\s*total)/i;
  for (let i = lines.length - 1; i >= 0; i--) {
    const line = lines[i];
    if (!priorityPattern.test(line)) continue;
    const matches = line.match(/(?:rp\.?\s*)?\d{1,3}(?:[.,]\d{3})+(?:[.,]\d{2})?|(?:rp\.?\s*)\d{4,8}/gi);
    if (matches && matches.length > 0) {
      const parsed = parseIdrNumber(matches[matches.length - 1]);
      if (parsed) return parsed;
    }
  }

  // Fallback: largest plausible currency figure in the receipt
  let best = null;
  for (const line of lines) {
    const matches = line.match(/(?:rp\.?\s*)\d[\d.,]{2,12}|\b\d{1,3}(?:[.,]\d{3})+\b/gi) || [];
    for (const m of matches) {
      const val = parseIdrNumber(m);
      if (val && (!best || val > best)) best = val;
    }
  }
  return best;
}

function extractMerchant(lines) {
  const knownPattern = /(spbu|pertamina|shell|vivo|bp\s|rumah\s*sakit|\brs\b|\brsud\b|klinik|apotek|kimia\s*farma|jasa\s*marga|tol\b|parkir|indomaret)/i;
  for (const line of lines.slice(0, 8)) {
    if (knownPattern.test(line) && line.length >= 4) {
      return line.replace(/\s+/g, ' ').slice(0, 80);
    }
  }

  for (const line of lines.slice(0, 4)) {
    if (line.length >= 4 && /[A-Za-z]{3,}/.test(line) && !/^(tgl|tanggal|date|no\.?|nota|struk|kasir)/i.test(line)) {
      return line.replace(/\s+/g, ' ').slice(0, 80);
    }
  }

  return null;
}

function extractFuelLiter(text) {
  const patterns = [
    /(?:vol(?:ume)?|liter|ltr)\s*[:=]?\s*(\d{1,3}(?:[.,]\d{1,3})?)/i,
    /\b(\d{1,3}[.,]\d{1,3})\s*(?:l|ltr|liter)\b/i,
  ];
  for (const regex of patterns) {
    const match = text.match(regex);
    if (match) {
      const num = Number.parseFloat(match[1].replace(',', '.'));
      if (Number.isFinite(num) && num >= 0.1 && num <= 200) {
        return Math.round(num * 100) / 100;
      }
    }
  }
  return null;
}

export function parseReceiptText(rawText, claimType = 'BBM') {
  const lines = String(rawText || '')
    .split(/\r?\n/)
    .map((l) => l.trim())
    .filter(Boolean);

  return {
    merchant: extractMerchant(lines),
    amount: extractAmount(lines),
    transaction_date: extractDate(rawText || ''),
    fuel_liter: claimType === 'BBM' ? extractFuelLiter(rawText || '') : null,
    raw_text: lines.join('\n'),
  };
}

export async function scanReceiptImage(file, claimType = 'BBM', onProgress = null) {
  const { createWorker } = await import('tesseract.js');
  // shortcut: Tesseract.js downloads traineddata from CDN on first scan; host langPath locally in public/tessdata for strictly offline deployments
  const worker = await createWorker('eng', 1, {
    logger: (m) => {
      if (typeof onProgress === 'function' && m.status === 'recognizing text') {
        onProgress(Math.round((m.progress || 0) * 100));
      }
    },
  });

  try {
    const { data } = await worker.recognize(file);
    const parsed = parseReceiptText(data?.text || '', claimType);
    return {
      ...parsed,
      confidence: Math.round(data?.confidence || 0),
    };
  } finally {
    await worker.terminate();
  }
}

export async function computeFileSha256(file) {
  if (!file || !globalThis.crypto?.subtle) return null;
  try {
    const buffer = await file.arrayBuffer();
    const hashBuffer = await globalThis.crypto.subtle.digest('SHA-256', buffer);
    return Array.from(new Uint8Array(hashBuffer))
      .map((b) => b.toString(16).padStart(2, '0'))
      .join('');
  } catch {
    return null;
  }
}
