// Load test for a class demo: connects bot players as guests, readies them up in
// matches of a set size, and reports how fast each match ticks and how much data
// the server sends. Run it against your own server before the presentation.
//
//   node tests/load/class-demo.js [url] [players] [players-per-match] [seconds]
//   node tests/load/class-demo.js http://localhost:3000 30 5 20
//   node tests/load/class-demo.js https://your-tunnel.trycloudflare.com 30 5 20
//
// A healthy match ticks at about 4 or more per second (8 is the maximum with one
// timeline). Restart the game server afterwards so the bot matches are cleared.
const { io } = require('socket.io-client');

const url = process.argv[2] || 'http://localhost:3000';
const players = Number(process.argv[3] || 30);
const perMatch = Number(process.argv[4] || 5);
const seconds = Number(process.argv[5] || 20);

const sleep = ms => new Promise(r => setTimeout(r, ms));

async function main() {
    const matches = Math.ceil(players / perMatch);
    const updates = Array(matches).fill(0);
    const sizes = Array(matches).fill(0);
    let wireBytes = 0;
    let measuring = false;
    const sockets = [];

    console.log(`Connecting ${players} bots to ${url} in ${matches} match(es) of up to ${perMatch}...`);
    for (let m = 0; m < matches; m++) {
        const group = [];
        const size = Math.min(perMatch, players - m * perMatch);
        for (let i = 0; i < size; i++) {
            // The first bot of each match asks for a new match; the rest join the open lobby.
            const socket = io(url, { transports: ['websocket'], auth: i === 0 ? { new: 1 } : {} });
            socket.io.on('open', () => {
                const raw = socket.io.engine && socket.io.engine.transport.ws && socket.io.engine.transport.ws._socket;
                if (raw) raw.on('data', chunk => { if (measuring) wireBytes += chunk.length; });
            });
            socket.on('connect_error', err => console.log(`bot connect error: ${err.message}`));
            socket.on('game-state-update', state => {
                if (!measuring) return;
                updates[m]++;
                if (sizes[m] === 0) sizes[m] = Buffer.byteLength(JSON.stringify(state));
            });
            group.push(socket);
            sockets.push(socket);
            await sleep(50);
        }
        await sleep(1000);
        group.forEach(s => s.emit('player-ready', true));
        await sleep(1500);
    }

    console.log(`All bots ready. Measuring for ${seconds} seconds...`);
    measuring = true;
    const start = Date.now();
    await sleep(seconds * 1000);
    const elapsed = (Date.now() - start) / 1000;

    for (let m = 0; m < matches; m++) {
        const size = Math.min(perMatch, players - m * perMatch);
        const ticks = updates[m] / size / elapsed;
        console.log(`Match ${m + 1}: ${ticks.toFixed(1)} ticks/s, ${(sizes[m] / 1024).toFixed(0)} KB per update before compression`);
    }
    console.log(`Data sent by the server: ${(wireBytes * 8 / elapsed / 1e6).toFixed(1)} Mbps (compare with your upload speed)`);
    sockets.forEach(s => s.close());
    process.exit(0);
}

main();
