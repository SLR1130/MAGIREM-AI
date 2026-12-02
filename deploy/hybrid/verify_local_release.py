"""Verify the local release archive and independent model/wheelhouse assets."""
import hashlib
import json
from pathlib import Path
import subprocess
import zipfile

root = Path(__file__).resolve().parents[2]
manifest = json.loads((root/'deploy/hybrid/release-manifest.json').read_text(encoding='utf-8'))
revision = manifest['source_revision']
inventory_path = root/revision['final_inventory']
archive_path = root/revision['final_archive']

def file_hash(path):
    h=hashlib.sha256()
    with path.open('rb') as f:
        for chunk in iter(lambda:f.read(1024*1024),b''): h.update(chunk)
    return h.hexdigest()

if file_hash(inventory_path) != revision['final_inventory_sha256'] or file_hash(archive_path) != revision['final_archive_sha256']:
    raise SystemExit('Release inventory or archive checksum mismatch')
inventory = json.loads(inventory_path.read_text(encoding='utf-8'))
if subprocess.check_output(['git','rev-parse','HEAD'],cwd=root,text=True).strip() != inventory['baseline_revision']:
    raise SystemExit('Git baseline mismatch')
expected = {entry['path']:entry for entry in inventory['entries']}
with zipfile.ZipFile(archive_path) as archive:
    names = archive.namelist()
    if len(names) != len(set(names)) or set(names) != set(expected):
        raise SystemExit('Archive/inventory path mismatch')
    for name in names:
        lower=name.lower()
        if (lower.endswith(('.gguf','.onnx','.safetensors','.sql','.db','.sqlite','.pem','.key','.whl'))
            or '/uploads/' in lower or lower.startswith('.codex/') or (Path(name).name.startswith('.env') and name != '.env.example')):
            raise SystemExit('Forbidden archive path: '+name)
        entry=expected[name]
        h=hashlib.sha256()
        with archive.open(name) as f:
            for chunk in iter(lambda:f.read(1024*1024),b''): h.update(chunk)
        source=root/entry.get('source_path',name)
        if h.hexdigest()!=entry['sha256'] or not source.is_file() or file_hash(source)!=entry['sha256']:
            raise SystemExit('Source/archive mismatch: '+name)
    frontend=json.loads(archive.read('public/build/manifest.json'))
    referenced=set()
    for entry in frontend.values():
        if entry.get('file'): referenced.add('public/build/'+entry['file'])
        for item in entry.get('css',[])+entry.get('assets',[]): referenced.add('public/build/'+item)
    if not referenced.issubset(set(names)):
        raise SystemExit('Frontend build references missing files')
models=json.loads((root/'deploy/hybrid/model_assets.json').read_text(encoding='utf-8'))['assets']
model_count=0
for category,files in models.items():
    for name,expected_asset in files.items():
        path=root/'.codex/phase6a-final-release/assets'/category/name
        if not path.is_file() or path.stat().st_size!=expected_asset['bytes'] or file_hash(path)!=expected_asset['sha256']:
            raise SystemExit('Model asset mismatch: '+category+'/'+name)
        model_count+=1
wheels=json.loads((root/'deploy/hybrid/wheelhouse-inventory.json').read_text(encoding='utf-8'))['wheels']
for wheel in wheels:
    path=root/'.codex/phase6a-final-release/wheelhouse'/wheel['filename']
    if not path.is_file() or path.stat().st_size!=wheel['bytes'] or file_hash(path)!=wheel['sha256']:
        raise SystemExit('Wheelhouse mismatch: '+wheel['filename'])
for key,rel in [('lock_sha256','requirements-linux.lock'),('model_manifest_sha256','model_assets.json'),('wheel_inventory_sha256','wheelhouse-inventory.json')]:
    if file_hash(root/'deploy/hybrid'/rel)!=manifest['local_final_preparation'][key]:
        raise SystemExit('Manifest dependency checksum mismatch: '+rel)
print(json.dumps({'source_files':len(names),'frontend_references':len(referenced),'model_assets':model_count,'wheelhouse_files':len(wheels),'status':'local_integrity_pass_only'}))
