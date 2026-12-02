"""Build a local source inventory/archive; never contact production or read its data."""
from __future__ import annotations

import hashlib
import json
import os
from pathlib import Path
import re
import subprocess
import zipfile

ROOT = Path(__file__).resolve().parents[2]
os.chdir(ROOT)
OUT = ROOT / '.codex' / 'phase6a-final-release' / 'source'
OUT.mkdir(parents=True, exist_ok=True)
INVENTORY = ROOT / 'deploy' / 'hybrid' / 'source-release-inventory-final.json'
ARCHIVE = OUT / 'magirem-source-final.zip'
MANIFEST = ROOT / 'deploy' / 'hybrid' / 'release-manifest.json'
FRONTEND = ROOT / '.codex' / 'phase6a-final-release' / 'frontend-build'
ROOT_FILES = {'.env.example', '.node-version', 'artisan', 'composer.json', 'composer.lock', 'package.json', 'package-lock.json', 'vite.config.js', 'vite.config.ts', 'tsconfig.json', 'phpunit.xml', 'magirem.nginx'}
PREFIXES = ('app/', 'bootstrap/', 'config/', 'database/factories/', 'database/migrations/', 'database/seeders/', 'resources/', 'routes/', 'public/', 'tests/', 'docs/', 'deploy/hybrid/')
BAD_SUFFIXES = ('.onnx', '.safetensors', '.gguf', '.pt', '.pth', '.db', '.sqlite', '.sqlite3', '.sql', '.dump', '.log', '.pem', '.key', '.pyc', '.whl')
BAD_PARTS = ('node_modules', 'vendor', '__pycache__', 'uploads', 'storage', 'cache')
SKIP = {'deploy/hybrid/source-release-inventory-final.json', 'deploy/hybrid/release-manifest.json', 'deploy/hybrid/mysql-rehearsal.sh', 'deploy/hybrid/mysql-rehearsal.php'}

def digest(path: Path) -> str:
    h = hashlib.sha256()
    with path.open('rb') as f:
        for chunk in iter(lambda: f.read(1024 * 1024), b''):
            h.update(chunk)
    return h.hexdigest()

def eligible(name: str) -> bool:
    p = Path(name)
    if name in SKIP or not (name in ROOT_FILES or name.startswith(PREFIXES) or (name.startswith('ml_service/') and p.parent.as_posix() == 'ml_service' and p.suffix in {'.py', '.txt'})):
        return False
    if any(part.lower() in BAD_PARTS for part in p.parts):
        return False
    if p.name.startswith('.env') and p.name != '.env.example':
        return False
    return not name.lower().endswith(BAD_SUFFIXES)

tracked = subprocess.check_output(['git', 'ls-files', '-z']).decode('utf-8').split('\0')
untracked = subprocess.check_output(['git', 'ls-files', '--others', '--exclude-standard', '-z']).decode('utf-8').split('\0')
candidates = {name for name in tracked + untracked if name and eligible(name) and not name.startswith('public/build/')}
for file in FRONTEND.rglob('*'):
    if file.is_file() and not file.is_symlink():
        candidates.add('public/build/' + file.relative_to(FRONTEND).as_posix())
if not (FRONTEND / 'manifest.json').is_file():
    raise SystemExit('Isolated fresh frontend manifest missing; no archive created')

def source_path(name: str) -> Path:
    return FRONTEND / name.removeprefix('public/build/') if name.startswith('public/build/') else ROOT / name

secrets = []
env_path = ROOT / '.env'
if env_path.is_file():
    for line in env_path.read_text(encoding='utf-8').splitlines():
        match = re.match(r'^([A-Z][A-Z0-9_]*)=(.*)$', line)
        if match and re.search(r'(SECRET|PASSWORD|TOKEN|_KEY)$', match.group(1)):
            value = match.group(2).strip().strip('"\'')
            if len(value) >= 16 and '${' not in value:
                secrets.append(value.encode())

entries, missing, leaked = [], [], []
secret_patterns = [re.compile(rb'AIza[0-9A-Za-z_-]{30,}'), re.compile(rb'GOCSPX-[0-9A-Za-z_-]{20,}'), re.compile(rb'AQ\.[0-9A-Za-z_-]{30,}'), re.compile(rb'-----BEGIN (?:RSA |EC |OPENSSH )?PRIVATE KEY-----')]
for name in sorted(candidates):
    path = source_path(name)
    if not path.is_file() or path.is_symlink():
        if name in tracked:
            missing.append(name)
        continue
    h = hashlib.sha256()
    carry = b''
    match = False
    with path.open('rb') as f:
        for chunk in iter(lambda: f.read(1024 * 1024), b''):
            h.update(chunk)
            data = carry + chunk
            if any(secret in data for secret in secrets) or any(pattern.search(data) for pattern in secret_patterns):
                match = True
            carry = data[-max([len(x) for x in secrets] + [1]):]
    if match:
        leaked.append(name)
    entry = {'path': name, 'bytes': path.stat().st_size, 'sha256': h.hexdigest()}
    if name.startswith('public/build/'):
        entry['source_path'] = path.relative_to(ROOT).as_posix()
    entries.append(entry)
if leaked:
    raise SystemExit('Local configured-secret literal found in candidate paths: ' + ', '.join(leaked))
if missing:
    raise SystemExit('Tracked source paths missing: ' + ', '.join(missing))

model_manifest = json.loads((ROOT / 'deploy/hybrid/model_assets.json').read_text(encoding='utf-8'))
model_results = []
for category, files in model_manifest['assets'].items():
    for name, expected in files.items():
        path = ROOT / '.codex/phase6a-final-release/assets' / category / name
        if not path.is_file() or path.stat().st_size != expected['bytes'] or digest(path) != expected['sha256']:
            raise SystemExit('Model asset verification failed: ' + category + '/' + name)
        model_results.append(category + '/' + name)
wheel_inventory = json.loads((ROOT / 'deploy/hybrid/wheelhouse-inventory.json').read_text(encoding='utf-8'))
for item in wheel_inventory['wheels']:
    path = ROOT / '.codex/phase6a-final-release/wheelhouse' / item['filename']
    if not path.is_file() or path.stat().st_size != item['bytes'] or digest(path) != item['sha256']:
        raise SystemExit('Wheel verification failed: ' + item['filename'])

with zipfile.ZipFile(ARCHIVE, 'w', compression=zipfile.ZIP_DEFLATED, compresslevel=6, allowZip64=True) as archive:
    for entry in entries:
        info = zipfile.ZipInfo(entry['path'], (1980, 1, 1, 0, 0, 0))
        info.compress_type = zipfile.ZIP_DEFLATED
        info.external_attr = 0o100644 << 16
        with source_path(entry['path']).open('rb') as source, archive.open(info, 'w', force_zip64=True) as target:
            for chunk in iter(lambda: source.read(1024 * 1024), b''):
                target.write(chunk)
with zipfile.ZipFile(ARCHIVE) as archive:
    if archive.testzip() is not None:
        raise SystemExit('Source archive integrity check failed')

revision = subprocess.check_output(['git', 'rev-parse', 'HEAD'], text=True).strip()
branch = subprocess.check_output(['git', 'branch', '--show-current'], text=True).strip()
inventory = {'schema': 'magirem-source-release-inventory-v2', 'baseline_revision': revision, 'branch': branch, 'working_tree': 'dirty; not committed; hashes represent local bytes', 'scope': 'Complete selected application source, configuration templates, tests, docs and built frontend; local-only artifact, not production approval', 'entry_count': len(entries), 'source_archive': str(ARCHIVE.relative_to(ROOT)).replace('\\', '/'), 'source_archive_sha256': digest(ARCHIVE), 'excluded': ['environment files except example', 'database dumps', 'private uploads', 'logs', 'research datasets and reviewer responses', 'model weights and wheelhouse tracked separately', 'Ollama/Gemma weights', 'production credentials'], 'entries': entries}
INVENTORY.write_text(json.dumps(inventory, indent=2, ensure_ascii=False) + '\n', encoding='utf-8')
manifest = json.loads(MANIFEST.read_text(encoding='utf-8'))
manifest['status'] = 'local-preparation-only-not-approved-for-deployment'
manifest['source_revision']['final_inventory'] = str(INVENTORY.relative_to(ROOT)).replace('\\', '/')
manifest['source_revision']['final_inventory_sha256'] = digest(INVENTORY)
manifest['source_revision']['final_archive'] = inventory['source_archive']
manifest['source_revision']['final_archive_sha256'] = inventory['source_archive_sha256']
manifest['source_revision']['final_inventory_entry_count'] = len(entries)
manifest['local_final_preparation'] = {'provider_default': 'gemini', 'ollama_weights_in_production_package': False, 'frontend_build': 'fresh isolated Vite build mapped into public/build; warnings retained in build output', 'hybrid_demo_gate': 'signed authenticated active approved student using @example.test, current AI consent and matching synthetic demo allowlists in Laravel and Flask', 'model_assets_verified': len(model_results), 'wheelhouse_files_verified': len(wheel_inventory['wheels']), 'lock_sha256': digest(ROOT / 'deploy/hybrid/requirements-linux.lock'), 'model_manifest_sha256': digest(ROOT / 'deploy/hybrid/model_assets.json'), 'wheel_inventory_sha256': digest(ROOT / 'deploy/hybrid/wheelhouse-inventory.json'), 'rehearsal': 'synthetic-only encrypted MySQL and asset archive restore; actual production backup not performed', 'blockers': ['OAuth and Gemini credential rotations', 'actual production encrypted backup and isolated restore', 'review and target-host validation of final source/image', 'authorized synthetic demo account selection', 'live Gemini verification', 'professional, research and institutional approvals before student use']}
MANIFEST.write_text(json.dumps(manifest, indent=2, ensure_ascii=False) + '\n', encoding='utf-8')
print(json.dumps({'source_files': len(entries), 'archive_bytes': ARCHIVE.stat().st_size, 'model_assets_verified': len(model_results), 'wheelhouse_verified': len(wheel_inventory['wheels']), 'frontend_build_files': sum(1 for e in entries if e['path'].startswith('public/build/')), 'configured_secret_matches': 0, 'status': manifest['status']}))
