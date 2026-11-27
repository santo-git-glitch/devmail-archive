from http.server import BaseHTTPRequestHandler, HTTPServer
from urllib.parse import urlparse, parse_qs
import sqlite3
import json

DB_PATH = '/data/data/com.termux/files/home/official_stack/qemu_archive.db'

class Handler(BaseHTTPRequestHandler):
    def do_GET(self):
        parsed = urlparse(self.path)
        conn = sqlite3.connect(DB_PATH)
        cur = conn.cursor()

        if parsed.path.endswith('/stats'):
            cur.execute("SELECT COUNT(*) FROM emails")
            total = cur.fetchone()[0]
            cur.execute("SELECT category, COUNT(*) FROM emails GROUP BY category ORDER BY COUNT(*) DESC")
            categories = [{"name": r[0], "count": r[1]} for r in cur.fetchall()]
            cur.execute("SELECT sender, COUNT(*) FROM emails GROUP BY sender ORDER BY COUNT(*) DESC LIMIT 10")
            top_authors = [{"author": r[0], "count": r[1]} for r in cur.fetchall()]
            payload = {
                "engine": "Python 3",
                "status": "Connected",
                "total_emails": total,
                "categories": categories,
                "top_authors": top_authors
            }
        else:
            cur.execute("SELECT COUNT(*) FROM emails")
            total = cur.fetchone()[0]
            payload = {
                "engine": "Python",
                "status": "Connected with Nginx & PHP",
                "indexed_records": total,
                "endpoints": ["/py-api", "/py-api/stats"]
            }

        conn.close()
        self.send_response(200)
        self.send_header('Content-Type', 'application/json')
        self.send_header('Access-Control-Allow-Origin', '*')
        self.end_headers()
        self.wfile.write(json.dumps(payload, indent=2).encode())

HTTPServer(('127.0.0.1', 5000), Handler).serve_forever()
