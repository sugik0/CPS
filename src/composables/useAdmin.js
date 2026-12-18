import { ref } from 'vue';

const DEFAULT_PIN = '1234';
const isUnlocked = ref(sessionStorage.getItem('admin_unlocked') === 'true');

const showModalWa = ref(false);
const showModalKelola = ref(false);
const showModalAcara = ref(false);
const showModalBayar = ref(false);
const showModalLaporan = ref(false);

export function useAdmin() {
  const verifyPin = (pin) => {
    if (pin === DEFAULT_PIN) {
      isUnlocked.value = true;
      sessionStorage.setItem('admin_unlocked', 'true');
      return true;
    }
    return false;
  };

  const lockAdmin = () => {
    isUnlocked.value = false;
    sessionStorage.removeItem('admin_unlocked');
  };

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