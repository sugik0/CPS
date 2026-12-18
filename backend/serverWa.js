const express = require('express');
const baileys = require('@whiskeysockets/baileys');
const QRCode = require('qrcode');
const pino = require('pino');
const fs = require('fs');
const path = require('path');

const {
    default: makeWASocket,
    useMultiFileAuthState,
    DisconnectReason,
    Browsers,
    fetchLatestBaileysVersion
} = baileys;

const app = express();
app.use(express.json({ limit: '1mb' }));

// ========================================================
// KONFIGURASI UTAMA (SESUAIKAN BILA PERLU)
// ========================================================
const PORT = 3000;
const HOST = '127.0.0.1';
const AUTH_FOLDER = path.join(__dirname, 'auth_info');

// Konfigurasi Bot Cek Tagihan
const BOT_ENABLED = true; // Ubah ke false jika ingin mematikan auto-reply (kirim struk tetap jalan)
const PHP_API_URL = 'https://api.geckowash.my.id/backend/cps.php?action=bot_cek_tagihan';
const PHP_TEMPEK_API_URL = 'https://api.geckowash.my.id/backend/cps.php?action=bot_cek_tempek';
const BOT_SECRET = 'PATUS'; // Harus sama persis dengan $botSecret di cps.php
const COOLDOWN_MS = 10000; // Jeda minimal 10 detik per nomor pengirim
const MAX_MSG_AGE_SEC = 120; // Abaikan pesan lama (> 2 menit) saat baru reconnect

const TAGIHAN_COMMANDS = ['patus', 'cek', 'tagihan', 'cek tagihan', 'iuran', 'tunggakan', 'status'];
const MENU_COMMANDS = ['menu', 'help', 'bantuan', 'info'];

// Pengaturan Reconnect & Versi WA Web
const BASE_RECONNECT_MS = 3000;
const MAX_RECONNECT_MS = 60000;
const VERSION_CACHE_TTL_MS = 6 * 60 * 60 * 1000; // Refresh versi WA Web tiap 6 jam
const LOG_LEVEL = 'warn'; // 'warn' agar error penting terlihat di pm2 logs tanpa spam

// ========================================================
// STATE INTERNAL
// ========================================================
let sock = null;
let server = null;
let isConnected = false;
let isConnecting = false;
let isLoggingOut = false;
let isShuttingDown = false;
let qrCodeUrl = '';
let lastError = '';
let waVersionUsed = '';
let reconnectAttempts = 0;
let reconnectTimer = null;
let cachedWaVersion = null;
let cachedWaVersionAt = 0;

const cooldownMap = new Map();
const processedMsgIds = new Map(); // Anti double-reply saat Baileys retry upsert

const sleep = (ms) => new Promise((resolve) => setTimeout(resolve, ms));

// ========================================================
// HELPER UTILITAS
// ========================================================
function clearReconnectTimer() {
    if (reconnectTimer) {
        clearTimeout(reconnectTimer);
        reconnectTimer = null;
    }
}

function scheduleReconnect(delayMs, reason = '') {
    if (isShuttingDown || isLoggingOut) return;
    clearReconnectTimer();

    const waitMs = Math.min(Math.max(delayMs, 1000), MAX_RECONNECT_MS);
    console.log(`[INFO] Reconnect dijadwalkan dalam ${Math.round(waitMs / 1000)} detik${reason ? ` (${reason})` : ''}...`);

    reconnectTimer = setTimeout(() => {
        reconnectTimer = null;
        connectToWhatsApp();
    }, waitMs);
}

function removeAuthFolder() {
    try {
        if (fs.existsSync(AUTH_FOLDER)) {
            fs.rmSync(AUTH_FOLDER, { recursive: true, force: true });
            console.log('[INFO] Folder auth_info lama berhasil dibersihkan.');
        }
    } catch (err) {
        console.error('[ERROR] Gagal menghapus auth_info:', err.message);
    }
}

function cleanupSocket(targetSock) {
    if (!targetSock) return;
    try {
        targetSock.ev?.removeAllListeners('creds.update');
        targetSock.ev?.removeAllListeners('connection.update');
        targetSock.ev?.removeAllListeners('messages.upsert');
    } catch (_) {}
    try {
        targetSock.end(undefined);
    } catch (_) {}
}

function getStatusCode(lastDisconnect) {
    const err = lastDisconnect?.error;
    return err?.output?.statusCode ?? err?.statusCode ?? null;
}

function pruneMapByAge(map, maxSize, maxAgeMs) {
    if (map.size <= maxSize) return;
    const now = Date.now();
    for (const [key, timestamp] of map.entries()) {
        if (now - timestamp > maxAgeMs) {
            map.delete(key);
        }
    }
    while (map.size > maxSize) {
        const oldestKey = map.keys().next().value;
        if (oldestKey === undefined) break;
        map.delete(oldestKey);
    }
}

function isDuplicateMessage(msgId) {
    if (!msgId) return false;
    pruneMapByAge(processedMsgIds, 300, 10 * 60 * 1000);
    if (processedMsgIds.has(msgId)) return true;
    processedMsgIds.set(msgId, Date.now());
    return false;
}

function isOnCooldown(jid) {
    pruneMapByAge(cooldownMap, 200, COOLDOWN_MS);
    const now = Date.now();
    const last = cooldownMap.get(jid) || 0;
    if (now - last < COOLDOWN_MS) return true;
    cooldownMap.set(jid, now);
    return false;
}

function getMessageAgeSeconds(msg) {
    const ts = msg.messageTimestamp;
    if (!ts) return 0;
    let unixSec = 0;
    if (typeof ts === 'number') {
        unixSec = ts;
    } else if (typeof ts === 'string') {
        unixSec = Number(ts) || 0;
    } else if (typeof ts === 'object' && typeof ts.toNumber === 'function') {
        unixSec = ts.toNumber();
    } else if (typeof ts === 'object' && typeof ts.low === 'number') {
        unixSec = ts.low;
    }
    if (!unixSec) return 0;
    if (unixSec > 1e12) unixSec = Math.floor(unixSec / 1000);
    return Math.floor(Date.now() / 1000) - unixSec;
}

function unwrapMessageContent(message) {
    let content = message;
    for (let i = 0; i < 4 && content; i++) {
        if (content.ephemeralMessage?.message) {
            content = content.ephemeralMessage.message;
        } else if (content.viewOnceMessage?.message) {
            content = content.viewOnceMessage.message;
        } else if (content.viewOnceMessageV2?.message) {
            content = content.viewOnceMessageV2.message;
        } else if (content.documentWithCaptionMessage?.message) {
            content = content.documentWithCaptionMessage.message;
        } else {
            break;
        }
    }
    return content;
}

function extractMessageText(msg) {
    const m = unwrapMessageContent(msg.message);
    if (!m) return '';
    return m.conversation || m.extendedTextMessage?.text || '';
}

// Normalisasi nomor HP Indonesia (08xx / 8xx / +62xx -> 628xx)
function normalizePhoneNumber(raw) {
    let digits = String(raw || '').replace(/[^0-9]/g, '');
    if (digits.startsWith('0')) {
        digits = '62' + digits.slice(1);
    } else if (digits.startsWith('8')) {
        digits = '62' + digits;
    }
    return digits;
}

// Ambil nomor HP asli pengirim (mendukung perubahan LID di Baileys v7)
async function resolvePhoneNumber(activeSock, msg) {
    const remoteJid = msg.key?.remoteJid || '';
    const altJid = msg.key?.remoteJidAlt || '';
    const senderPn = msg.key?.senderPn || '';

    let candidate = '';
    if (remoteJid.endsWith('@s.whatsapp.net')) {
        candidate = remoteJid;
    } else if (altJid.endsWith('@s.whatsapp.net')) {
        candidate = altJid;
    } else if (senderPn.endsWith('@s.whatsapp.net')) {
        candidate = senderPn;
    } else if (remoteJid.endsWith('@lid') && activeSock?.signalRepository?.lidMapping?.getPNForLID) {
        try {
            const mapped = await activeSock.signalRepository.lidMapping.getPNForLID(remoteJid);
            if (mapped) candidate = mapped;
        } catch (err) {
            console.warn('[BOT] Gagal resolve LID:', err.message);
        }
    }

    if (!candidate) return '';
    return normalizePhoneNumber(candidate.split('@')[0].split(':')[0]);
}

async function sendNaturalReply(activeSock, jid, text) {
    try {
        await activeSock.sendPresenceUpdate('composing', jid);
    } catch (_) {}

    const delayMs = 1500 + Math.floor(Math.random() * 2000); // Jeda acak 1,5 - 3,5 detik
    await sleep(delayMs);

    try {
        await activeSock.sendPresenceUpdate('paused', jid);
    } catch (_) {}

    await activeSock.sendMessage(jid, { text });
}

// Ambil versi WA Web terbaru (mencegah error 405 akibat versi hardcoded usang)
async function getLatestVersion(forceRefresh = false) {
    const now = Date.now();
    if (!forceRefresh && cachedWaVersion && now - cachedWaVersionAt < VERSION_CACHE_TTL_MS) {
        return cachedWaVersion;
    }

    if (typeof fetchLatestBaileysVersion !== 'function') {
        return null;
    }

    try {
        const latest = await fetchLatestBaileysVersion();
        if (latest && Array.isArray(latest.version) && latest.version.length === 3) {
            cachedWaVersion = latest.version;
            cachedWaVersionAt = now;
            console.log(`[INFO] Versi WA Web: ${latest.version.join('.')} (terbaru: ${Boolean(latest.isLatest)})`);
            return latest.version;
        }
    } catch (err) {
        console.warn('[WARN] Gagal mengambil versi WA Web terbaru, memakai fallback:', err.message);
    }

    return cachedWaVersion;
}

// ========================================================
// HANDLER BOT PESAN MASUK (CEK TAGIHAN)
// ========================================================
async function handleIncomingMessage(activeSock, msg) {
    if (!BOT_ENABLED || !msg?.message || msg.key?.fromMe) return;

    const remoteJid = msg.key?.remoteJid || '';
    if (
        !remoteJid ||
        remoteJid.endsWith('@g.us') ||
        remoteJid === 'status@broadcast' ||
        remoteJid.endsWith('@newsletter')
    ) {
        return;
    }

    if (isDuplicateMessage(msg.key?.id)) return;
    if (getMessageAgeSeconds(msg) > MAX_MSG_AGE_SEC) return;

    const rawText = extractMessageText(msg);
    const command = rawText.trim().toLowerCase().replace(/[?!.,]+$/g, '');
    if (!command) return;

    const isTagihanCmd = TAGIHAN_COMMANDS.includes(command);
    const isMenuCmd = MENU_COMMANDS.includes(command);

    if (!isTagihanCmd && !isMenuCmd) {
        if (command.length < 2 || command.length > 50) return;

        pruneMapByAge(cooldownMap, 200, COOLDOWN_MS);
        const last = cooldownMap.get(remoteJid) || 0;
        if (Date.now() - last < COOLDOWN_MS) return;

        try {
            const response = await fetch(PHP_TEMPEK_API_URL, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ nama_tempek: command, secret: BOT_SECRET }),
                signal: AbortSignal.timeout(7000)
            });

            if (!response.ok) {
                throw new Error(`HTTP ${response.status}`);
            }

            const data = await response.json();
            if (data && data.status === 'success' && data.found && data.reply) {
                cooldownMap.set(remoteJid, Date.now());
                await sendNaturalReply(activeSock, remoteJid, data.reply);
                console.log(`✅ [BOT] Info tempek "${data.tempek || command}" terkirim ke ${remoteJid}`);
            } else if (command.startsWith('tempek ') && data?.reply) {
                cooldownMap.set(remoteJid, Date.now());
                await sendNaturalReply(activeSock, remoteJid, data.reply);
            }
        } catch (err) {
            console.error('[BOT] Gagal menghubungi API PHP (cek tempek):', err.message);
        }
        return;
    }

    if (isOnCooldown(remoteJid)) return;

    if (isMenuCmd) {
        const menuText =
            "📌 *MENU BOT SUKA DUKA*\n" +
            "----------------------------------------\n" +
            "• Ketik *TAGIHAN* (atau *CEK*) untuk melihat status & rincian tagihan Anda.\n" +
            "• Ketik *NAMA TEMPEK* (misal: *ratna*) untuk melihat daftar anggota & tagihan tempek tersebut.\n" +
            "• Ketik *MENU* untuk menampilkan panduan ini.\n\n" +
            "_Pastikan Anda mengirim pesan dari nomor WA yang terdaftar di pengurus untuk cek tagihan pribadi._";
        await sendNaturalReply(activeSock, remoteJid, menuText);
        return;
    }

    const noHp = await resolvePhoneNumber(activeSock, msg);
    if (!noHp) {
        console.log('[BOT] Nomor asli belum terdeteksi untuk JID:', remoteJid);
        await sendNaturalReply(
            activeSock,
            remoteJid,
            "⚠️ Nomor WhatsApp Anda belum terbaca oleh sistem. Silakan coba lagi sebentar lagi atau hubungi pengurus."
        );
        return;
    }

    try {
        const response = await fetch(PHP_API_URL, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ no_hp: noHp, secret: BOT_SECRET }),
            signal: AbortSignal.timeout(7000)
        });

        if (!response.ok) {
            throw new Error(`HTTP ${response.status}`);
        }

        const data = await response.json();
        if (data && data.status === 'success' && data.reply) {
            await sendNaturalReply(activeSock, remoteJid, data.reply);
            console.log(`✅ [BOT] Info tagihan terkirim ke ${noHp}`);
        } else {
            await sendNaturalReply(
                activeSock,
                remoteJid,
                "⚠️ Maaf, sistem sedang sibuk. Silakan coba beberapa saat lagi."
            );
        }
    } catch (err) {
        console.error('[BOT] Gagal menghubungi API PHP:', err.message);
        await sendNaturalReply(
            activeSock,
            remoteJid,
            "⚠️ Gagal mengecek data ke server. Silakan coba beberapa saat lagi."
        );
    }
}

// ========================================================
// KONEKSI UTAMA WHATSAPP (BAILEYS)
// ========================================================
async function connectToWhatsApp(forceVersionRefresh = false) {
    if (isConnecting || isShuttingDown) return;
    isConnecting = true;
    clearReconnectTimer();

    try {
        if (sock) {
            cleanupSocket(sock);
            sock = null;
        }

        const { state, saveCreds } = await useMultiFileAuthState(AUTH_FOLDER);
        const version = await getLatestVersion(forceVersionRefresh);
        waVersionUsed = version ? version.join('.') : 'bawaan-paket';

        const currentSock = makeWASocket({
            ...(version ? { version } : {}),
            auth: state,
            logger: pino({ level: LOG_LEVEL }),
            browser: Browsers.ubuntu('Chrome'),
            syncFullHistory: false,
            markOnlineOnConnect: false,
            connectTimeoutMs: 20000,
            defaultQueryTimeoutMs: 20000
        });

        sock = currentSock;

        currentSock.ev.on('creds.update', async () => {
            try {
                await saveCreds();
            } catch (err) {
                console.error('[ERROR] Gagal menyimpan creds:', err.message);
            }
        });

        currentSock.ev.on('connection.update', async (update) => {
            if (currentSock !== sock) return;

            const { connection, lastDisconnect, qr } = update;

            if (qr) {
                isConnected = false;
                lastError = '';
                try {
                    qrCodeUrl = await QRCode.toDataURL(qr);
                    console.log('⚡ [SUCCESS] QR Code baru berhasil dibuat & siap di-scan!');
                } catch (err) {
                    lastError = `Gagal konversi QR: ${err.message}`;
                    console.error('[ERROR]', lastError);
                }
            }

            if (connection === 'open') {
                isConnected = true;
                qrCodeUrl = '';
                lastError = '';
                reconnectAttempts = 0;
                console.log(`✅ WA Gateway Suka Duka BERHASIL TERHUBUNG! (WA Web: ${waVersionUsed})`);
            }

            if (connection === 'close') {
                isConnected = false;

                if (isShuttingDown || isLoggingOut) {
                    return;
                }

                const statusCode = getStatusCode(lastDisconnect);
                const errMsg = lastDisconnect?.error?.message || '';
                lastError = statusCode ? `Putus (${statusCode}): ${errMsg}` : `Putus: ${errMsg}`;
                console.log(`[INFO] Koneksi terputus (${statusCode ?? 'unknown'}). ${errMsg}`);

                // 401 - Sesi logout / dicabut dari HP -> hapus sesi & buat QR baru
                if (statusCode === DisconnectReason.loggedOut) {
                    console.warn('[WARN] Sesi WA sudah logout (401). Menghapus auth_info dan menyiapkan QR baru...');
                    qrCodeUrl = '';
                    reconnectAttempts = 0;
                    removeAuthFolder();
                    scheduleReconnect(2000, 'buat QR baru setelah 401');
                    return;
                }

                // 515 - Restart wajib dari WA tepat setelah scan QR
                if (statusCode === DisconnectReason.restartRequired) {
                    reconnectAttempts = 0;
                    scheduleReconnect(1500, 'restart wajib 515');
                    return;
                }

                // 440 - Sesi digantikan koneksi lain -> hentikan loop agar tidak konflik
                if (statusCode === DisconnectReason.connectionReplaced) {
                    console.error('[ERROR] Koneksi digantikan sesi lain (440). Reconnect otomatis dihentikan.');
                    console.error('[HINT] Pastikan tidak ada proses node/WA ganda, lalu restart PM2.');
                    return;
                }

                // 403 - Akses ditolak -> jangan spam reconnect
                if (statusCode === DisconnectReason.forbidden) {
                    console.error('[ERROR] Akses ditolak server WA (403). Periksa status nomor di HP sebelum mencoba lagi.');
                    return;
                }

                // 405 - Versi WA Web usang / ditolak handshake -> refresh versi + backoff
                if (statusCode === 405) {
                    qrCodeUrl = '';
                    reconnectAttempts += 1;
                    const delay = Math.min(BASE_RECONNECT_MS * Math.pow(2, reconnectAttempts - 1), MAX_RECONNECT_MS);
                    cachedWaVersionAt = 0;
                    if (reconnectAttempts >= 3) {
                        console.warn('[WARN] Error 405 berulang! Jalankan: cd /var/www/wa-gateway && npm install @whiskeysockets/baileys@latest && pm2 restart wa-suka-duka');
                    }
                    scheduleReconnect(delay, 'retry 405 + refresh versi');
                    return;
                }

                // 500 - Bad session -> backoff dulu, baru reset jika berulang
                if (statusCode === DisconnectReason.badSession) {
                    reconnectAttempts += 1;
                    if (reconnectAttempts >= 3) {
                        console.warn('[WARN] Bad session berulang (500). Menghapus auth_info untuk membuat QR baru...');
                        qrCodeUrl = '';
                        reconnectAttempts = 0;
                        removeAuthFolder();
                        scheduleReconnect(2000, 'reset bad session');
                        return;
                    }
                    const delay = Math.min(BASE_RECONNECT_MS * Math.pow(2, reconnectAttempts - 1), MAX_RECONNECT_MS);
                    scheduleReconnect(delay, 'retry bad session');
                    return;
                }

                // Error jaringan / timeout / 408 / 428 / lainnya -> exponential backoff
                reconnectAttempts += 1;
                const delay = Math.min(BASE_RECONNECT_MS * Math.pow(2, reconnectAttempts - 1), MAX_RECONNECT_MS);
                scheduleReconnect(delay, `percobaan #${reconnectAttempts}`);
            }
        });

        currentSock.ev.on('messages.upsert', async ({ messages, type }) => {
            if (currentSock !== sock || type !== 'notify') return;
            for (const msg of messages) {
                try {
                    await handleIncomingMessage(currentSock, msg);
                } catch (err) {
                    console.error('[BOT] Error memproses pesan:', err.message);
                }
            }
        });
    } catch (err) {
        isConnected = false;
        lastError = err.message;
        reconnectAttempts += 1;
        console.error('[ERROR] Gagal inisialisasi WhatsApp:', err.message);
        const delay = Math.min(BASE_RECONNECT_MS * Math.pow(2, reconnectAttempts - 1), MAX_RECONNECT_MS);
        scheduleReconnect(delay, 'gagal init');
    } finally {
        isConnecting = false;
    }
}

// ========================================================
// ENDPOINT API LOKAL (UNTUK CPS.PHP)
// ========================================================

// 1. Cek Status & QR
app.get('/status', (req, res) => {
    res.json({
        status: 'success',
        isConnected,
        qrCode: qrCodeUrl,
        botEnabled: BOT_ENABLED,
        waVersion: waVersionUsed,
        lastError: lastError || null
    });
});

// 2. Reconnect Manual (berguna jika sempat berhenti di 440/403)
app.post('/reconnect', (req, res) => {
    if (isConnecting) {
        return res.json({ status: 'success', message: 'Proses koneksi sedang berjalan' });
    }
    reconnectAttempts = 0;
    connectToWhatsApp(true);
    res.json({ status: 'success', message: 'Mencoba menghubungkan ulang WA Gateway' });
});

// 3. Logout WA & Siapkan QR Baru
app.post('/logout', async (req, res) => {
    if (isLoggingOut) {
        return res.json({ status: 'success', message: 'Proses logout sedang berjalan' });
    }

    isLoggingOut = true;
    clearReconnectTimer();

    try {
        isConnected = false;
        qrCodeUrl = '';
        lastError = '';
        reconnectAttempts = 0;

        const activeSock = sock;
        sock = null;

        if (activeSock) {
            try { await activeSock.logout(); } catch (_) {}
            cleanupSocket(activeSock);
        }

        removeAuthFolder();
        res.json({ status: 'success', message: 'Koneksi WA berhasil diputuskan' });
    } catch (err) {
        res.status(500).json({ status: 'error', message: err.message });
    } finally {
        isLoggingOut = false;
        scheduleReconnect(2000, 'buat QR baru setelah logout');
    }
});

// 4. Kirim Struk Pembayaran
app.post('/send-receipt', async (req, res) => {
    const { no_hp, pesan } = req.body || {};
    if (!no_hp || !pesan) {
        return res.status(400).json({ status: 'error', message: 'Data tidak lengkap' });
    }
    if (!isConnected || !sock) {
        return res.status(503).json({ status: 'error', message: 'WhatsApp belum terhubung' });
    }

    const formatted = normalizePhoneNumber(no_hp);
    if (formatted.length < 9 || formatted.length > 16) {
        return res.status(400).json({ status: 'error', message: 'Format nomor HP tidak valid' });
    }

    try {
        await sock.sendMessage(`${formatted}@s.whatsapp.net`, { text: String(pesan) });
        console.log(`✅ [SUCCESS] Struk terkirim ke ${formatted}`);
        res.json({ status: 'success', message: 'Struk terkirim' });
    } catch (err) {
        console.error(`[ERROR] Gagal kirim struk ke ${formatted}:`, err.message);
        res.status(500).json({ status: 'error', message: err.message });
    }
});

// ========================================================
// ERROR GUARD GLOBAL & GRACEFUL SHUTDOWN
// ========================================================
process.on('unhandledRejection', (reason) => {
    console.error('[FATAL-GUARD] unhandledRejection:', reason?.message || reason);
});

process.on('uncaughtException', (err) => {
    console.error('[FATAL-GUARD] uncaughtException:', err?.message || err);
});

function gracefulShutdown(signal) {
    if (isShuttingDown) return;
    isShuttingDown = true;
    console.log(`[INFO] Menerima ${signal}, menutup WA Gateway dengan rapi...`);
    clearReconnectTimer();

    if (sock) {
        cleanupSocket(sock);
        sock = null;
    }

    if (server) {
        server.close(() => process.exit(0));
        setTimeout(() => process.exit(0), 3000).unref();
    } else {
        process.exit(0);
    }
}

process.on('SIGINT', () => gracefulShutdown('SIGINT'));
process.on('SIGTERM', () => gracefulShutdown('SIGTERM'));

server = app.listen(PORT, HOST, () => {
    console.log(`🚀 WA Gateway API berjalan di http://${HOST}:${PORT}`);
    connectToWhatsApp();
});

server.on('error', (err) => {
    console.error(`[ERROR] Server HTTP gagal berjalan di ${HOST}:${PORT}: ${err.message}`);
    process.exit(1);
});