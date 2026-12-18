import { computed, ref } from 'vue';
import cpsApi, { ADMIN_TOKEN_KEY, setUnauthorizedHandler } from '@/api/cps';

function isTokenExpired(token) {
  try {
    const parts = String(token || '').split('.');
    if (parts.length !== 2 || !parts[0]) return true;
    const base64 = parts[0].replace(/-/g, '+').replace(/_/g, '/');
    const padded = base64 + '='.repeat((4 - (base64.length % 4)) % 4);
    const payload = JSON.parse(atob(padded));
    const exp = Number(payload?.exp || 0);
    return !exp || exp * 1000 <= Date.now();
  } catch {
    return true;
  }
}

function readValidStoredToken() {
  sessionStorage.removeItem('admin_unlocked');
  const stored = sessionStorage.getItem(ADMIN_TOKEN_KEY) || '';
  if (!stored || isTokenExpired(stored)) {
    sessionStorage.removeItem(ADMIN_TOKEN_KEY);
    return '';
  }
  return stored;
}

const adminToken = ref(readValidStoredToken());
const isUnlocked = computed(() => Boolean(adminToken.value));

const showModalWa = ref(false);
const showModalKelola = ref(false);
const showModalAcara = ref(false);
const showModalBayar = ref(false);
const showModalLaporan = ref(false);

let onLockRedirect = null;
export function registerLockRedirect(fn) {
  onLockRedirect = typeof fn === 'function' ? fn : null;
}

const resetAllModals = () => {
  showModalWa.value = false;
  showModalKelola.value = false;
  showModalAcara.value = false;
  showModalBayar.value = false;
  showModalLaporan.value = false;
};

const lockAdmin = () => {
  adminToken.value = '';
  sessionStorage.removeItem(ADMIN_TOKEN_KEY);
  sessionStorage.removeItem('admin_unlocked');
  resetAllModals();
  if (typeof onLockRedirect === 'function') {
    onLockRedirect();
  }
};

setUnauthorizedHandler(lockAdmin);

const verifyPin = async (pin) => {
  const trimmed = String(pin || '').trim();
  if (!trimmed) return false;

  try {
    const res = await cpsApi.verifyAdminPin(trimmed);
    if (res.data?.status === 'success' && res.data?.token) {
      adminToken.value = res.data.token;
      sessionStorage.setItem(ADMIN_TOKEN_KEY, res.data.token);
      sessionStorage.removeItem('admin_unlocked');
      return true;
    }
    return false;
  } catch {
    return false;
  }
};

export function useAdmin() {
  return {
    isUnlocked,
    showModalWa,
    showModalKelola,
    showModalAcara,
    showModalBayar,
    showModalLaporan,
    verifyPin,
    lockAdmin
  };
}
