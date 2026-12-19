// Guarda no aparelho só o visual. Páginas, relatórios e comprovantes têm dados financeiros e nunca entram no cache.
const CACHE = @js('cyberly-'.$versao);
const PAGINA_OFFLINE = '/offline';
const ARQUIVOS = @js($arquivos);

self.addEventListener('install', (evento) => {
    evento.waitUntil(
        caches.open(CACHE)
            .then((cache) => cache.addAll(ARQUIVOS.map((url) => new Request(url, { cache: 'reload' }))))
            .then(() => self.skipWaiting()),
    );
});

self.addEventListener('activate', (evento) => {
    evento.waitUntil(
        caches.keys()
            .then((nomes) => Promise.all(nomes.filter((nome) => nome !== CACHE).map((nome) => caches.delete(nome))))
            .then(() => self.clients.claim()),
    );
});

async function doCache(requisicao) {
    const guardado = await caches.match(requisicao);

    if (guardado) {
        return guardado;
    }

    const resposta = await fetch(requisicao);

    if (resposta.ok) {
        const cache = await caches.open(CACHE);
        await cache.put(requisicao, resposta.clone());
    }

    return resposta;
}

self.addEventListener('fetch', (evento) => {
    const { request } = evento;

    if (request.method !== 'GET') {
        return;
    }

    if (request.mode === 'navigate') {
        evento.respondWith(fetch(request).catch(() => caches.match(PAGINA_OFFLINE)));

        return;
    }

    const url = new URL(request.url);

    // O nome dos arquivos compilados muda a cada versão, então a cópia guardada nunca fica velha.
    if (url.origin === self.location.origin && /^\/(build\/assets|icones)\//.test(url.pathname)) {
        evento.respondWith(doCache(request));
    }
});
