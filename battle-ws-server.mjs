/**
 * Ichibot Battle — Zero-Dependency Pure Node.js RFC 6455 WebSocket Relay Server
 * Listens on 0.0.0.0:8090 for ultra-low-latency (< 1ms) Panitia <-> Peserta real-time battle sync.
 */
import http from "http";
import crypto from "crypto";

const HOST = "0.0.0.0";
const PORT = Number(process.env.WS_PORT) || 8090;
const WS_GUID = "258EAFA5-E914-47DA-95CA-C5AB0DC85B11";

// rooms: Map<code, Set<Client>>
const rooms = new Map();

function encodeWsFrame(payloadText, opcode = 0x1) {
  const payload = Buffer.from(payloadText, "utf8");
  const len = payload.length;
  let header;
  if (len < 126) {
    header = Buffer.alloc(2);
    header[0] = 0x80 | opcode;
    header[1] = len;
  } else if (len < 65536) {
    header = Buffer.alloc(4);
    header[0] = 0x80 | opcode;
    header[1] = 126;
    header.writeUInt16BE(len, 2);
  } else {
    header = Buffer.alloc(10);
    header[0] = 0x80 | opcode;
    header[1] = 127;
    header.writeBigUInt64BE(BigInt(len), 2);
  }
  return Buffer.concat([header, payload]);
}

function sendJson(client, obj) {
  if (!client || client.closed || client.socket.destroyed) return;
  try {
    client.socket.write(encodeWsFrame(JSON.stringify(obj), 0x1));
  } catch {
    cleanupClient(client);
  }
}

function sendPong(client, payloadBuf) {
  if (!client || client.closed || client.socket.destroyed) return;
  const len = payloadBuf.length;
  const header = Buffer.alloc(2);
  header[0] = 0x8a; // FIN + Pong
  header[1] = len < 126 ? len : 0;
  try {
    client.socket.write(len < 126 ? Buffer.concat([header, payloadBuf]) : header);
  } catch {}
}

function getRoom(code) {
  let set = rooms.get(code);
  if (!set) {
    set = new Set();
    rooms.set(code, set);
  }
  return set;
}

function broadcastPresence(code) {
  const set = rooms.get(code);
  if (!set) return;
  let panitiaOnline = false;
  const onlineSlots = new Set();
  for (const c of set) {
    if (c.role === "panitia") panitiaOnline = true;
    if (c.role === "peserta" && c.slotId) onlineSlots.add(c.slotId);
  }
  const msg = {
    type: "presence",
    panitiaOnline,
    onlineSlots: Array.from(onlineSlots),
  };
  for (const c of set) {
    sendJson(c, msg);
  }
}

function cleanupClient(client) {
  if (client.closed) return;
  client.closed = true;
  try {
    client.socket.destroy();
  } catch {}
  if (client.code) {
    const set = rooms.get(client.code);
    if (set) {
      set.delete(client);
      if (set.size === 0) {
        rooms.delete(client.code);
      } else {
        broadcastPresence(client.code);
      }
    }
  }
}

function handleMessage(client, text) {
  let msg;
  try {
    msg = JSON.parse(text);
  } catch {
    return;
  }
  if (!msg || typeof msg !== "object") return;

  if (msg.type === "join" && typeof msg.code === "string") {
    const code = msg.code.trim().toUpperCase();
    if (!code) return;
    if (client.code && client.code !== code) {
      rooms.get(client.code)?.delete(client);
      broadcastPresence(client.code);
    }
    client.code = code;
    client.role = msg.role === "panitia" ? "panitia" : "peserta";
    client.slotId = msg.slotId ? String(msg.slotId) : null;
    client.userName = msg.userName ? String(msg.userName) : "";

    const set = getRoom(code);
    set.add(client);
    broadcastPresence(code);

    // Notify Panitia immediately so it pushes fresh snapshot to the newly connected/refreshed Peserta
    if (client.role === "peserta") {
      for (const c of set) {
        if (c.role === "panitia") {
          sendJson(c, {
            type: "peserta_joined",
            slotId: client.slotId,
            userName: client.userName,
          });
        }
      }
    }
    return;
  }

  if (!client.code) return;
  const set = rooms.get(client.code);
  if (!set) return;

  // Panitia -> Peserta broadcast (authoritative simulation state, countdown, match events)
  if (client.role === "panitia" && (msg.type === "state" || msg.type === "event")) {
    const frame = encodeWsFrame(text, 0x1);
    for (const target of set) {
      if (target !== client && !target.closed && !target.socket.destroyed) {
        try {
          target.socket.write(frame);
        } catch {
          cleanupClient(target);
        }
      }
    }
    return;
  }

  // Peserta -> Panitia commands (start, stop, reset, retry, sync_state)
  if (client.role === "peserta" && msg.type === "cmd") {
    // Enforce slotId from authenticated join handshake
    msg.slotId = client.slotId;
    const frame = encodeWsFrame(JSON.stringify(msg), 0x1);
    for (const target of set) {
      if (target.role === "panitia" && !target.closed && !target.socket.destroyed) {
        try {
          target.socket.write(frame);
        } catch {
          cleanupClient(target);
        }
      }
    }
  }
}

const server = http.createServer((req, res) => {
  res.writeHead(200, { "Content-Type": "application/json" });
  res.end(JSON.stringify({ ok: true, service: "ichibot-battle-ws", rooms: rooms.size }));
});

server.on("upgrade", (req, socket) => {
  const key = req.headers["sec-websocket-key"];
  if (!key) {
    socket.destroy();
    return;
  }
  const accept = crypto.createHash("sha1").update(key + WS_GUID).digest("base64");
  socket.write(
    "HTTP/1.1 101 Switching Protocols\r\n" +
    "Upgrade: websocket\r\n" +
    "Connection: Upgrade\r\n" +
    `Sec-WebSocket-Accept: ${accept}\r\n\r\n`
  );
  socket.setNoDelay(true);

  const client = {
    socket,
    code: null,
    role: null,
    slotId: null,
    userName: "",
    closed: false,
    buffer: Buffer.alloc(0),
    fragments: [],
  };

  socket.on("data", (chunk) => {
    client.buffer = Buffer.concat([client.buffer, chunk]);
    while (client.buffer.length >= 2) {
      const b0 = client.buffer[0];
      const b1 = client.buffer[1];
      const fin = Boolean(b0 & 0x80);
      const opcode = b0 & 0x0f;
      const masked = Boolean(b1 & 0x80);
      let payloadLen = b1 & 0x7f;
      let offset = 2;

      if (payloadLen === 126) {
        if (client.buffer.length < 4) return;
        payloadLen = client.buffer.readUInt16BE(2);
        offset = 4;
      } else if (payloadLen === 127) {
        if (client.buffer.length < 10) return;
        payloadLen = Number(client.buffer.readBigUInt64BE(2));
        offset = 10;
      }

      const maskLen = masked ? 4 : 0;
      const totalLen = offset + maskLen + payloadLen;
      if (payloadLen > 8 * 1024 * 1024) {
        cleanupClient(client);
        return;
      }
      if (client.buffer.length < totalLen) return;

      let payload = client.buffer.subarray(offset + maskLen, totalLen);
      if (masked) {
        const mask = client.buffer.subarray(offset, offset + 4);
        const unmasked = Buffer.allocUnsafe(payloadLen);
        for (let i = 0; i < payloadLen; i++) {
          unmasked[i] = payload[i] ^ mask[i & 3];
        }
        payload = unmasked;
      }
      client.buffer = client.buffer.subarray(totalLen);

      if (opcode === 0x8) {
        cleanupClient(client);
        return;
      }
      if (opcode === 0x9) {
        sendPong(client, payload);
        continue;
      }
      if (opcode === 0xa) {
        continue;
      }
      if (opcode === 0x1 || opcode === 0x0) {
        client.fragments.push(payload);
        if (fin) {
          const full = Buffer.concat(client.fragments).toString("utf8");
          client.fragments = [];
          handleMessage(client, full);
        }
      }
    }
  });

  socket.on("close", () => cleanupClient(client));
  socket.on("error", () => cleanupClient(client));
});

server.listen(PORT, HOST, () => {
  console.log(`Ichibot Battle WebSocket Server running on ws://${HOST}:${PORT}`);
});
