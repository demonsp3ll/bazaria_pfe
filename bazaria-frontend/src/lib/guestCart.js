const KEY = 'guest_cart_v1';

function loadRaw() {
  try { return JSON.parse(localStorage.getItem(KEY) || '{"items":[]}'); }
  catch { return { items: [] }; }
}
function saveRaw(state) {
  localStorage.setItem(KEY, JSON.stringify(state));
  try { window.dispatchEvent(new CustomEvent('guestcart:changed')); } catch {}
}

export function getItems() {
  const s = loadRaw();
  return Array.isArray(s.items) ? s.items : [];
}

export function getCount() {
  return getItems().reduce((sum, it) => {
    const q = Math.max(1, Math.floor(Number(it.quantity) || 1));
    return sum + q;
  }, 0);
}

export function addItem({ product_id, variant_id = null, quantity = 1 }) {
  const s = loadRaw();
  const items = Array.isArray(s.items) ? s.items : [];
  const q = Math.max(1, Math.floor(Number(quantity) || 1));
  const idx = items.findIndex(i => i.product_id === product_id && (i.variant_id || null) === (variant_id || null));
  if (idx >= 0) {
    items[idx].quantity = Math.max(1, Math.floor(Number(items[idx].quantity || 1) + q));
  } else {
    items.push({ product_id, variant_id, quantity: q });
  }
  s.items = items;
  saveRaw(s);
  return s.items;
}

export function setItemQty({ product_id, variant_id = null, quantity = 1 }) {
  const s = loadRaw();
  const items = Array.isArray(s.items) ? s.items : [];
  const q = Math.max(1, Math.floor(Number(quantity) || 1));
  const idx = items.findIndex(i => i.product_id === product_id && (i.variant_id || null) === (variant_id || null));
  if (idx >= 0) {
    items[idx].quantity = q;
  }
  s.items = items;
  saveRaw(s);
  return s.items;
}

export function removeItem({ product_id, variant_id = null }) {
  const s = loadRaw();
  s.items = (Array.isArray(s.items) ? s.items : []).filter(
    i => !(i.product_id === product_id && (i.variant_id || null) === (variant_id || null))
  );
  saveRaw(s);
  return s.items;
}

export function clear() {
  saveRaw({ items: [] });
}

export function isEmpty() {
  const s = loadRaw();
  return !s.items || s.items.length === 0;
}
