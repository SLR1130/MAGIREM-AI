"""Print only configuration presence, never values, for local diagnostics."""
from pathlib import Path

path = Path(__file__).resolve().parents[2] / '.env'
names = {
    'GEMINI_API_KEY', 'GOOGLE_API_KEY', 'GOOGLE_CLIENT_ID',
    'GOOGLE_CLIENT_SECRET', 'MINDCARE_INTERNAL_HMAC_SECRET',
    'MINDCARE_INFERENCE_BRIDGE_SECRET',
}
found = {}
try:
    for line in path.read_text(encoding='utf-8').splitlines():
        if '=' not in line or line.lstrip().startswith('#'):
            continue
        key, value = line.split('=', 1)
        if key.strip() in names:
            found[key.strip()] = bool(value.strip().strip('"\''))
except OSError:
    print('Local environment file unavailable.')
    raise SystemExit(1)
for name in sorted(names):
    print(f"{name}: {'configured' if found.get(name) else 'not configured'}")
