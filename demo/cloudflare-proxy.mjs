const ORIGIN = 'https://wordpress.46.225.156.49.sslip.io';

export default {
  async fetch(request, env) {
    const url = new URL(request.url);
    const origin = env.ORIGIN || ORIGIN;
    const target = new URL(url.pathname + url.search, origin);
    const headers = new Headers(request.headers);
    headers.delete('host');
    headers.delete('accept-encoding');
    headers.delete('cf-connecting-ip');
    headers.delete('x-forwarded-for');
    headers.delete('x-real-ip');
    headers.set('X-Forwarded-Host', url.host);
    headers.set('X-Forwarded-Proto', 'https');
    headers.set('X-Real-IP', request.headers.get('CF-Connecting-IP') || '');

    let body;
    if (!['GET', 'HEAD'].includes(request.method)) {
      body = await request.arrayBuffer();
    }

    const upstream = await fetch(target, {
      method: request.method,
      headers,
      body,
      redirect: 'manual',
    });

    const out = new Headers(upstream.headers);
    out.delete('content-encoding');
    out.delete('content-length');
    const originHost = new URL(origin).host;
    for (const name of ['location', 'content-location']) {
      const value = out.get(name);
      if (value) out.set(name, value.replaceAll(originHost, url.host));
    }
    for (const name of ['set-cookie']) {
      const value = out.get(name);
      if (value) out.set(name, value.replaceAll(originHost, url.host));
    }

    const type = out.get('content-type') || '';
    const textlike =
      type.includes('text/') ||
      type.includes('json') ||
      type.includes('xml') ||
      type.includes('javascript') ||
      type.includes('svg');
    if (textlike) {
      const text = await upstream.text();
      return new Response(text.replaceAll(originHost, url.host), {
        status: upstream.status,
        statusText: upstream.statusText,
        headers: out,
      });
    }
    return new Response(upstream.body, {
      status: upstream.status,
      statusText: upstream.statusText,
      headers: out,
    });
  },
};
