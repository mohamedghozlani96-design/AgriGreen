"""Exécuter avec Python 3 et le chemin vers php-cgi (même installation que php)."""
import html
import os
import re
import subprocess
import sys
import tempfile
import uuid
from contextlib import contextmanager
from datetime import date
from pathlib import Path
from urllib.parse import urlencode

ROOT = Path(__file__).resolve().parents[1]
CGI = Path(sys.argv[1]).resolve()
PHP = CGI.with_name("php.exe" if os.name == "nt" else "php")


class Browser:
    def __init__(self):
        self.cookie = ""

    def request(self, page, fields=None, status=200):
        payload = urlencode(fields or {}).encode()
        env = dict(ENV, REQUEST_METHOD="GET" if fields is None else "POST",
                   QUERY_STRING=urlencode({"page": page}), SCRIPT_FILENAME=str(ROOT / "index.php"),
                   REDIRECT_STATUS="1", SCRIPT_NAME="/index.php", SERVER_PROTOCOL="HTTP/1.1",
                   CONTENT_TYPE="application/x-www-form-urlencoded", CONTENT_LENGTH=str(len(payload)),
                   HTTP_COOKIE=self.cookie)
        result = subprocess.run([CGI, "-d", "session.save_path=" + temp], cwd=ROOT, env=env,
                                input=payload, capture_output=True, check=True)
        head, body = result.stdout.decode("utf-8").replace("\r\n", "\n").split("\n\n", 1)
        match = re.search(r"^Status: (\d+)", head, re.M)
        actual = int(match[1]) if match else 200
        assert actual == status, (page, actual, status, body[:350], result.stderr)
        assert not result.stderr, result.stderr
        cookie = re.search(r"^Set-Cookie: (agrigreen_mysql_session=[^;\n]+)", head, re.M)
        if cookie:
            self.cookie = cookie[1]
        return body, head

    def csrf(self, page):
        body, _ = self.request(page)
        return html.unescape(re.search(r'name="csrf" value="([^"]+)"', body)[1])

    def post(self, page, token_page=None, status=303, **fields):
        return self.request(page, dict(csrf=self.csrf(token_page or page), **fields), status)


def credentials(name):
    return dict(name=name, email=name + "@example.test", password="Oliviers23")


@contextmanager
def test_database():
    name = "agrigreen_test_" + uuid.uuid4().hex
    server = os.environ.get("AGRIGREEN_TEST_SERVER", "mysql:host=127.0.0.1;port=3306;charset=utf8mb4")
    env = dict(os.environ, AGRIGREEN_DSN=server + ";dbname=" + name)
    def ddl(operation):
        script = 'require "config/database.php"; Database::connect($argv[1])->exec($argv[2]);'
        subprocess.run([PHP, "-r", script, server, operation + " DATABASE " + name], env=env, cwd=ROOT, check=True)
    ddl("CREATE")
    try:
        yield env
    finally:
        ddl("DROP")


with tempfile.TemporaryDirectory(dir=ROOT.parent) as temp, test_database() as ENV:
    def setup(*args):
        subprocess.run([PHP, ROOT / "tools/setup.php", *args], env=ENV, check=True, capture_output=True)

    setup("install")
    alice, bob, admin = Browser(), Browser(), Browser()
    body, _ = alice.request("accueil")
    assert 'href="index.php?page=inscription"' in body
    _, head = alice.request("parcelles", status=303)
    assert "Location: index.php?page=connexion" in head
    alice.request("admin-utilisateurs", status=303)
    alice.request("inscription", dict(csrf="absent"), 403)
    alice.post("inscription", status=422, **dict(credentials("a"), password="petit"))
    for browser, name in [(alice, "alice"), (bob, "bobby"), (admin, "admin-test")]:
        browser.post("inscription", role="admin", **credentials(name))
    alice.post("inscription", status=409, **credentials("alice"))
    setup("admin", "admin-test@example.test")
    alice.post("connexion", status=422, email="alice@example.test", password="incorrect")
    before = alice.cookie
    for browser, name in [(alice, "alice"), (bob, "bobby"), (admin, "admin-test")]:
        browser.post("connexion", **credentials(name))
    assert before != alice.cookie
    alice.request("admin-utilisateurs", status=403)
    admin.request("parcelles", status=403)
    def module_token(browser, page):
        body, _ = browser.request(page)
        # The header also contains the distinct sign-out token.
        return re.findall(r'name="csrf" value="([^"]+)"', body)[-1]
    def module(browser, page, status=303, **fields):
        return browser.request(page, dict(csrf=module_token(browser, page), **fields), status)

    # Expense CRUD over the real MVC route (Controller -> PDO Model -> View).
    expense_date = date.today().isoformat()
    module(alice, "depenses", status=422, action="create", categorie="Carburant",
           description="Test dépense invalide", montant="-1", date_depense=expense_date)
    module(alice, "depenses", action="create", categorie="Carburant",
           description="TEST-DEPENSE-CRUD", montant="42.50", date_depense=expense_date)
    expense_page = alice.request("depenses")[0]
    assert "TEST-DEPENSE-CRUD" in expense_page
    assert "TEST-DEPENSE-CRUD" not in bob.request("depenses")[0]
    module(alice, "depenses", action="update", id="1", categorie="Semences",
           description="TEST-DEPENSE-CRUD-MODIFIED", montant="55.25", date_depense=expense_date)
    assert "TEST-DEPENSE-CRUD-MODIFIED" in alice.request("depenses")[0]
    module(bob, "depenses", status=422, action="update", id="1", categorie="Carburant",
           description="Tentative non autorisée", montant="1", date_depense=expense_date)
    module(alice, "depenses", action="delete", id="1")
    assert "TEST-DEPENSE-CRUD-MODIFIED" not in alice.request("depenses")[0]

    module(alice, "ajouter-parcelle", action="create", nom="Oliveraie", localisation="Sfax", superficie="3")
    assert "Oliveraie" in alice.request("parcelles")[0]
    assert "Oliveraie" not in bob.request("parcelles")[0]
    # An empty list has no row actions. Both farmer forms share the module token.
    bob.request("parcelles", dict(csrf=module_token(bob, "ajouter-parcelle"), action="archive", id="1"), 422)
    assert "Oliveraie" in alice.request("parcelles")[0]
    assert "Tableau de bord" in alice.request("agriculteur")[0]
    module(alice, "cultures", status=422, action="create", nom="Blé", superficie="4", parcelle_id="1", plantation="2026-10-10")
    module(alice, "cultures", action="create", nom="Blé", superficie="1", parcelle_id="1", plantation="2026-10-10")
    assert "Blé" in alice.request("cultures")[0]
    module(alice, "cultures", action="update", id="1", nom="Blé dur", superficie="2", parcelle_id="1", plantation="2026-10-10")
    module(alice, "parcelles", status=422, action="archive", id="1")
    module(alice, "cultures", action="archive", id="1")
    module(alice, "parcelles", action="archive", id="1")
    assert "Oliveraie" in alice.request("archives")[0]
    module(alice, "archives", action="restore", type="parcelles", id="1")
    module(alice, "archives", action="restore", type="cultures", id="1")
    assert "Blé dur" in alice.request("cultures")[0]
    users = "admin-utilisateurs"
    assert "alice@example.test" in admin.request(users)[0]
    admin.post(users, status=409, action="delete", id="1")
    admin.post(users, status=422, action="delete", id="3")
    admin.post(users, action="create", role="user", **credentials("temporaire"))
    admin.post(users, action="update", id="2", role="admin", **dict(credentials("bobby"), password=""))
    bob.request("parcelles", status=303)
    bob.post("connexion", **credentials("bobby"))
    bob.request(users)
    page, _ = admin.request(users)
    card = next(section for section in page.split("<article") if "temporaire@example.test" in section)
    target = re.search(r'name="id" value="(\d+)"', card)[1]
    admin.post(users, action="delete", id=target)
    assert "temporaire@example.test" not in admin.request(users)[0]
    module(alice, "cultures", action="archive", id="1")
    module(alice, "archives", action="delete", type="cultures", id="1")
    module(alice, "parcelles", action="archive", id="1")
    module(alice, "archives", action="delete", type="parcelles", id="1")
    assert "Oliveraie" not in alice.request("archives")[0]
    # Advance the test session's last activity timestamp without a real 30-minute wait.
    session_file = Path(temp) / ("sess_" + bob.cookie.split("=", 1)[1])
    session_file.write_bytes(re.sub(rb"last_seen\|i:\d+;", b"last_seen|i:1;", session_file.read_bytes()))
    bob.request(users, status=303)
    alice.post("deconnexion", token_page="parcelles")
    alice.request("parcelles", status=303)
    print("OK : inscription, connexion, autorisations, sessions, CRUD utilisateurs, dépenses, parcelles, cultures et archives.")
