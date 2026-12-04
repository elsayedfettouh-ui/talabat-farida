// Local-only static server for the throwaway preview. Not part of the store code.
import { createServer } from 'node:http';
import { readFile } from 'node:fs/promises';

const page = new URL('./index.html', import.meta.url);
const port = Number(process.env.PORT) || 4321;

createServer(async (req, res) => {
  const path = (req.url || '/').split('?')[0];
  if (path !== '/' && path !== '/index.html') {
    res.writeHead(404, { 'Content-Type': 'text/plain; charset=utf-8' });
    return res.end('Not found');
  }
  try {
    const html = await readFile(page);
    res.writeHead(200, { 'Content-Type': 'text/html; charset=utf-8', 'Cache-Control': 'no-store' });
    res.end(html);
  } catch (err) {
    res.writeHead(500, { 'Content-Type': 'text/plain; charset=utf-8' });
    res.end('Preview file could not be read');
    console.error(err.message);
  }
}).listen(port, 'localhost', () => console.log(`Preview: http://localhost:${port}`));
