'use strict';
/**
 * Service temps réel (Node.js + Socket.IO).
 *  - Authentifie chaque connexion par un jeton signé (HMAC) délivré par le backend PHP.
 *  - Reçoit du backend PHP les événements à diffuser (POST /internal/emit) et les pousse aux bons joueurs.
 *  - N'est JAMAIS une source de vérité : Coins, résultats et règles restent gérés par PHP/MySQL.
 *  - Déclenche périodiquement le "tick" PHP (minuteurs de tour, forfaits, files expirées, saisons).
 * Facultatif : sans ce service, le site bascule automatiquement sur un polling équivalent.
 */
const http = require('http');
const fs = require('fs');
const path = require('path');
const crypto = require('crypto');

function loadEnv(file) {
  const env = {};
  try {
    for (const line of fs.readFileSync(file, 'utf8').split(/\r?\n/)) {
      const t = line.trim();
      if (!t || t.startsWith('#') || !t.includes('=')) continue;
      const i = t.indexOf('=');
      let v = t.slice(i + 1).trim();
      if ((v.startsWith('"') && v.endsWith('"')) || (v.startsWith("'") && v.endsWith("'"))) v = v.slice(1, -1);
      env[t.slice(0, i).trim()] = v;
    }
  } catch (e) { /* .env absent : valeurs par défaut */ }
  return env;
}

const env = { ...loadEnv(path.join(__dirname, '..', '.env')), ...process.env };
const PORT = parseInt(env.WS_PORT || '3001', 10);
const SECRET = env.WS_SECRET || 'change-me';
const PHP_URL = (env.PHP_INTERNAL_URL || '').replace(/\/$/, '');
const EXTRA_ORIGINS = (env.WS_ALLOWED_ORIGINS || '').split(',').map((s) => s.trim()).filter(Boolean);

let Server;
try { ({ Server } = require('socket.io')); } catch (e) {
  console.error("Module 'socket.io' introuvable. Dans le dossier websocket, exécutez : npm install");
  process.exit(1);
}

const safeEqual = (a, b) => {
  const x = Buffer.from(String(a)), y = Buffer.from(String(b));
  return x.length === y.length && crypto.timingSafeEqual(x, y);
};

/** Jeton "userId.expiration.signature" produit par EventService::socketToken (PHP). */
function verifyToken(token) {
  if (typeof token !== 'string') return null;
  const p = token.split('.');
  if (p.length !== 3 || !/^\d+$/.test(p[0]) || !/^\d+$/.test(p[1])) return null;
  if (Number(p[1]) < Date.now() / 1000) return null;
  const expected = crypto.createHmac('sha256', SECRET).update(`${p[0]}.${p[1]}`).digest('hex');
  return safeEqual(p[2], expected) ? Number(p[0]) : null;
}

const originOk = (origin) => !origin
  || /^https?:\/\/(localhost|127\.0\.0\.1|\[::1\])(:\d+)?$/.test(origin)
  || EXTRA_ORIGINS.includes(origin);

let io = null;

function readBody(req, limit = 65536) {
  return new Promise((resolve, reject) => {
    let size = 0; const chunks = [];
    req.on('data', (c) => { size += c.length; if (size > limit) { reject(new Error('too large')); req.destroy(); } else chunks.push(c); });
    req.on('end', () => resolve(Buffer.concat(chunks).toString('utf8')));
    req.on('error', reject);
  });
}
const send = (res, code, obj) => { res.writeHead(code, { 'Content-Type': 'application/json' }); res.end(JSON.stringify(obj)); };

const server = http.createServer(async (req, res) => {
  const pathname = (req.url || '').split('?')[0];
  if (req.method === 'GET' && pathname === '/health') {
    return send(res, 200, { ok: true, clients: io ? io.engine.clientsCount : 0, uptime: Math.round(process.uptime()) });
  }
  if (req.method === 'POST' && pathname === '/internal/emit') {
    if (!safeEqual(req.headers['x-internal-secret'] || '', SECRET)) return send(res, 403, { ok: false });
    try {
      const body = JSON.parse(await readBody(req));
      if (!body || typeof body.event !== 'string' || !Array.isArray(body.targets)) return send(res, 400, { ok: false });
      for (const t of body.targets) {
        if (t && Number.isInteger(t.user_id)) io.to('u:' + t.user_id).emit(body.event, { id: t.id, payload: body.payload || {} });
      }
      return send(res, 200, { ok: true });
    } catch (e) { return send(res, 400, { ok: false }); }
  }
  if (!pathname.startsWith('/socket.io')) send(res, 404, { ok: false });
});

io = new Server(server, {
  cors: { origin: (origin, cb) => cb(null, originOk(origin)), credentials: false },
  pingInterval: 10000,
  pingTimeout: 8000,
});

// Authentification : le client ne peut jamais choisir « qui il est »
io.use((socket, next) => {
  const uid = verifyToken(socket.handshake.auth && socket.handshake.auth.token);
  if (!uid) return next(new Error('unauthorized'));
  socket.data.userId = uid;
  next();
});

io.on('connection', (socket) => {
  socket.join('u:' + socket.data.userId);   // une "salle" privée par joueur
  socket.emit('session:restored', { id: 0, payload: { user_id: socket.data.userId } });
});

// Tick des minuteurs côté PHP (forfaits, expirations, saisons)
if (PHP_URL && typeof fetch === 'function') {
  setInterval(() => {
    fetch(PHP_URL + '/api/v1/internal/tick', { method: 'POST', headers: { 'X-Internal-Secret': SECRET } }).catch(() => {});
  }, 5000);
}

server.listen(PORT, () => {
  console.log(`[duelo-ws] écoute sur http://localhost:${PORT} — tick PHP : ${PHP_URL || 'désactivé'}`);
});
