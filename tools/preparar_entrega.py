"""Construye la entrega sin incorporar las credenciales de la instalación local."""

from datetime import datetime, timezone
from pathlib import Path
import os
import re
import tempfile
import zipfile


ROOT = Path(__file__).resolve().parents[1]
OUTPUT = ROOT / "output" / "unidad2" / "Garras_y_Huellas_Unidad2.zip"
PREFIX = "garras_y_huellas/"
HASH_PATTERN = re.compile(
    rb"\$2[aby]\$[0-9]{2}\$[./A-Za-z0-9]{53}"
    rb"|\$argon2(?:id|i|d)\$[^\s'\"<>]+"
)
DEMO_PASSWORD = b"Demo" + b"2026!"
IGNORED_DIRECTORIES = {".git", ".codex", ".agents", "__pycache__", "tmp", "output"}
SANITIZED_CONFIG = b"""<?php
/** Configura la conexion mediante variables de entorno o los valores locales de XAMPP. */
return [
    'host' => getenv('VET_DB_HOST') ?: '127.0.0.1',
    'port' => getenv('VET_DB_PORT') ?: '3306',
    'database' => getenv('VET_DB_NAME') ?: 'garras_huellas',
    'username' => getenv('VET_DB_USER') ?: 'root',
    'password' => getenv('VET_DB_PASS') ?: '',
];
"""


def add_file(files, source, archive_name=None):
    source = ROOT / source
    if not source.is_file():
        raise FileNotFoundError(f"Falta un archivo requerido: {source.relative_to(ROOT)}")
    if source.is_symlink() or not source.resolve().is_relative_to(ROOT):
        raise ValueError(f"La entrega contiene una ruta externa: {source.name}")
    name = archive_name or source.relative_to(ROOT).as_posix()
    if name in files:
        raise ValueError(f"Nombre repetido en la entrega: {name}")
    files[name] = source.read_bytes()


def add_directory(files, directory):
    folder = ROOT / directory
    if not folder.is_dir():
        raise FileNotFoundError(f"Falta una carpeta requerida: {directory}")
    for source in sorted(folder.rglob("*")):
        relative = source.relative_to(ROOT)
        if any(part in IGNORED_DIRECTORIES for part in relative.parts):
            continue
        if source.is_file() and source.name != "contenido_informe.json":
            if (
                source.name == ".env"
                or source.name.startswith(".env.")
                or source.suffix.lower() in {".log", ".tmp", ".bak", ".pyc"}
            ):
                continue
            add_file(files, relative)


def check_credentials(name, data, original_hashes):
    if HASH_PATTERN.search(data) or DEMO_PASSWORD in data:
        raise ValueError(f"Se detectaron credenciales de demostración en {name}")
    if any(value in data for value in original_hashes):
        raise ValueError(f"Se detectó un hash de la instalación en {name}")
    if name.lower().endswith(".docx"):
        from io import BytesIO

        with zipfile.ZipFile(BytesIO(data)) as document:
            for member in document.namelist():
                if member.lower().endswith((".xml", ".rels", ".txt")):
                    check_credentials(name + "/" + member, document.read(member), original_hashes)


def prepare_delivery():
    files = {}
    for name in (
        "index.php", ".htaccess", "config.php", "sql/.htaccess",
        "Dockerfile", "railway.json", ".dockerignore",
        "tools/instalar_comercio.php", "tools/instalar_sistema.php", "tools/crear_usuario.php",
        "tools/adaptar_informe_plantilla.py",
        "pruebas/comercio.mjs", "pruebas/despliegue.mjs", "pruebas/publicacion.mjs",
        "pruebas/catalogo_fotografias.mjs",
    ):
        add_file(files, name)
    # Las carpetas de código se recorren con una lista de exclusiones explícita.
    for directory in ("app", "assets", "sql", "deploy"):
        if directory == "sql":
            files.pop("sql/.htaccess")
        add_directory(files, directory)
    add_file(files, "README_UNIDAD2.md", "README.md")
    add_file(files, "docs/unidad2/GUIA_EXPOSICION.md")
    add_file(files, "docs/unidad2/PUBLICACION.md")
    add_file(files, "docs/unidad2/contenido_informe.json")

    evidence = ROOT / "docs" / "unidad2" / "evidencias"
    if evidence.is_dir():
        add_directory(files, evidence.relative_to(ROOT))
    reports = ROOT / "docs" / "unidad2"
    if reports.is_dir():
        for source in sorted(reports.glob("resultados*")):
            if source.is_file():
                add_file(files, source.relative_to(ROOT))
    for directory in (ROOT / "docs" / "unidad2", ROOT / "output" / "unidad2"):
        if directory.is_dir():
            for source in sorted(directory.glob("*.docx")):
                if source.name.startswith("~$"):
                    continue
                destination = "docs/unidad2/" + source.name
                if destination in files and files[destination] == source.read_bytes():
                    continue
                add_file(files, source.relative_to(ROOT), destination)
    for directory in ("datos_catalogo", "datos/catalogo"):
        if (ROOT / directory).is_dir():
            add_directory(files, directory)

    original_sql = files["sql/garras_huellas.sql"]
    original_hashes = set(HASH_PATTERN.findall(original_sql))
    files["sql/garras_huellas.sql"] = HASH_PATTERN.sub(b"", original_sql)
    files["config.php"] = SANITIZED_CONFIG
    for name, data in files.items():
        check_credentials(name, data, original_hashes)

    OUTPUT.parent.mkdir(parents=True, exist_ok=True)
    temporary = None
    try:
        with tempfile.NamedTemporaryFile(dir=OUTPUT.parent, suffix=".zip.tmp", delete=False) as handle:
            temporary = Path(handle.name)
        with zipfile.ZipFile(temporary, "w", compression=zipfile.ZIP_DEFLATED, compresslevel=9) as package:
            for name, data in sorted(files.items()):
                package.writestr(PREFIX + name, data)
        with zipfile.ZipFile(temporary) as package:
            bad_member = package.testzip()
            if bad_member:
                raise ValueError(f"Falló la verificación del ZIP: {bad_member}")
            for member in package.namelist():
                check_credentials(member, package.read(member), original_hashes)
        os.replace(temporary, OUTPUT)
    finally:
        if temporary is not None and temporary.exists():
            temporary.unlink()

    print(f"Generado {datetime.now(timezone.utc).isoformat()}")
    print(f"ZIP {OUTPUT}")
    print(f"Archivos {len(files)}. Credenciales de demostración y hashes ausentes.")
    for name in sorted(files):
        print(PREFIX + name)


if __name__ == "__main__":
    try:
        prepare_delivery()
    except (OSError, ValueError, zipfile.BadZipFile) as error:
        raise SystemExit(f"No se pudo preparar la entrega. {error}") from None
