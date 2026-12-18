
const TOKEN = 'CHANGE_ME';
const ALLOWED = /(^|\.)(t\.me|telegram\.org|cdn-telegram\.org|telesco\.pe)$/i;

async function handle(request) {
  const q = new URL(request.url).searchParams;
  if (TOKEN === 'CHANGE_ME' || q.get('token') !== TOKEN) return new Response('forbidden', { status: 403 });
  let target;
  try { target = new URL(q.get('url')); } catch { return new Response('bad url', { status: 400 }); }
  if (target.protocol !== 'https:' || !ALLOWED.test(target.hostname)) return new Response('bad url', { status: 400 });
  const r = await fetch(target, { headers: { 'User-Agent': 'Mozilla/5.0' }, redirect: 'manual' });
  return new Response(r.body, { status: r.status, headers: { 'Content-Type': r.headers.get('Content-Type') || 'text/html' } });
}

export default { fetch: handle };
