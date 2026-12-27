"""Receive authenticated GitHub push deliveries on loopback behind Nginx."""
import hashlib
import hmac
import json
import pathlib
from http.server import BaseHTTPRequestHandler, HTTPServer

directory = pathlib.Path("/srv/neova/hooks")
secret = (directory / "secret").read_bytes().strip()
if len(secret) < 32:
    raise RuntimeError("Missing webhook secret")


class Handler(BaseHTTPRequestHandler):
    def do_POST(self):
        size = self.headers.get("Content-Length", "")
        if self.path != "/hooks/neova-push" or not size.isdecimal() or not 0 < int(size) <= 26214400:
            return self.send_error(400)
        body = self.rfile.read(int(size))
        signature = "sha256=" + hmac.new(secret, body, hashlib.sha256).hexdigest()
        if not hmac.compare_digest(signature, self.headers.get("X-Hub-Signature-256", "")):
            return self.send_error(403)
        payload = json.loads(body)
        if payload.get("repository", {}).get("full_name", "").lower() != "amirmehrabi/neova.ir":
            return self.send_error(403)
        event = self.headers.get("X-GitHub-Event")
        if event == "push" and payload.get("ref") == "refs/heads/main" and not payload.get("deleted"):
            (directory / "pending").touch()
            self.send_response(202)
        else:
            self.send_response(204)
        self.end_headers()


HTTPServer(("127.0.0.1", 18781), Handler).serve_forever()
