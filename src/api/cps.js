import axios from 'axios';

export const ADMIN_TOKEN_KEY = 'cps_admin_token';

let unauthorizedHandler = null;
export function setUnauthorizedHandler(handler) {
  unauthorizedHandler = typeof handler === 'function' ? handler : null;
}

const api = axios.create({
  baseURL: import.meta.env.VITE_API_BASE_URL || '',
  headers: {
    'Content-Type': 'application/json',
    'Accept': 'application/json'
  },
  timeout: 10000
});

api.interceptors.request.use((config) => {
  const token = sessionStorage.getItem(ADMIN_TOKEN_KEY);
  if (token) {
    config.headers = config.headers || {};
    config.headers.Authorization = `Bearer ${token}`;
  }
  return config;
});

api.interceptors.response.use(
  (response) => response,
  (error) => {
    if (error?.response?.status === 401) {
      const reqUrl = String(error?.config?.url || '');
      const reqAction = String(error?.config?.params?.action || '');
      const isVerifyPinCall =
        reqUrl.includes('action=verify_admin_pin') || reqAction === 'verify_admin_pin';
      if (!isVerifyPinCall && typeof unauthorizedHandler === 'function') {
        unauthorizedHandler();
      }
    }
    return Promise.reject(error);
  }
);

export default {
  verifyAdminPin(pin) {
    return api.post('cps.php?action=verify_admin_pin', { pin });
  },
  getInitData() {
    return api.get('cps.php?action=get_init_data');
  },
  getAdminInitData() {
    return api.get('cps.php?action=get_admin_init_data');
  },
  getAnggota() {
    return api.get('cps.php?action=get_anggota');
  },
  createAcara(payload) {
    return api.post('cps.php?action=create_acara', payload);
  },
  deleteAcara(id) {
    return api.post('cps.php?action=delete_acara', { id });
  },
  bayarRapel(anggotaId, acaraIds = [], cicilan = [], metode = 'tunai', tglBayar = null) {
    const payload = {
      anggota_id: anggotaId,
      acara_ids: acaraIds,
      cicilan,
      metode
    };
    if (tglBayar) {
      payload.tgl_bayar = tglBayar;
    }
    return api.post('cps.php?action=bayar_rapel', payload, { timeout: 15000 });
  },
  setNominalTagihan(acaraId, anggotaId, nominalTagihan) {
    return api.post('cps.php?action=set_nominal_tagihan', {
      acara_id: acaraId,
      anggota_id: anggotaId,
      nominal_tagihan: nominalTagihan
    });
  },
  selesaikanAcara(acaraId) {
    return api.post('cps.php?action=selesaikan_acara', { id: acaraId });
  },
  updateStatusPembayaran(payload) {
    return api.post('cps.php?action=update_status_pembayaran', payload, { timeout: 15000 });
  },
  getWaStatus() {
    return api.get('cps.php?action=wa_status');
  },
  logoutWa() {
    return api.post('cps.php?action=wa_logout');
  },
  getLaporanPenerimaan(tglMulai, tglSelesai) {
    return api.post('cps.php?action=get_laporan_penerimaan', {
      tgl_mulai: tglMulai,
      tgl_selesai: tglSelesai
    });
  },
  getRekapTunggakan() {
    return api.get('cps.php?action=get_rekap_tunggakan');
  },

  // === FITUR KELOLA KAS CPS ===
  getKasDashboard(mulai, selesai, metode = 'semua') {
    return api.get('cps.php', {
      params: { action: 'get_kas_dashboard', mulai, selesai, metode }
    });
  },
  cekKreditPatus(acaraId) {
    return api.get('cps.php', {
      params: { action: 'cek_kredit_patus', acara_id: acaraId }
    });
  },
  tambahKasTransaksi(payload) {
    return api.post('cps.php?action=tambah_kas_transaksi', payload, { timeout: 15000 });
  },
  hapusKasTransaksi(id) {
    return api.post('cps.php?action=hapus_kas_transaksi', { id });
  },

  // CRUD Tempek
  addTempek(nama) {
    return api.post('cps.php?action=add_tempek', { nama_tempek: nama });
  },
  editTempek(id, nama) {
    return api.post('cps.php?action=edit_tempek', { id, nama_tempek: nama });
  },
  deleteTempek(id) {
    return api.post('cps.php?action=delete_tempek', { id });
  },

  // CRUD & Status Anggota
  addAnggota(tempekId, nama, noHp) {
    return api.post('cps.php?action=add_anggota', { tempek_id: tempekId, nama, no_hp: noHp });
  },
  editAnggota(id, tempekId, nama, noHp) {
    return api.post('cps.php?action=edit_anggota', { id, tempek_id: tempekId, nama, no_hp: noHp });
  },
  updateStatusAnggota(payload) {
    return api.post('cps.php?action=update_status_anggota', payload);
  },
  // Tetap disimpan untuk kompatibilitas; diblokir di backend jika anggota punya riwayat
  deleteAnggota(id) {
    return api.post('cps.php?action=delete_anggota', { id });
  }
};