"""Synthetic local-container HTTP check; refuses external/production origins."""
import json
import re
import time
import requests

BASE = 'http://magirem-phase6a-php-http:8018'


def token(response):
    response.raise_for_status()
    match = re.search(r'<meta name="csrf-token" content="([^"]+)"', response.text)
    if not match:
        raise RuntimeError('CSRF token missing')
    return match.group(1)


def login(role):
    client = requests.Session()
    csrf = token(client.get(BASE + '/login', timeout=30))
    response = client.post(BASE + '/login', data={'email': f'phase6a-{role}@example.test',
        'password': 'Phase6A-Synthetic-Only', '_token': csrf}, timeout=30, allow_redirects=False)
    if response.status_code != 302:
        raise RuntimeError('Synthetic login failed')
    client.headers.update({'Accept': 'application/json', 'X-CSRF-TOKEN': token(client.get(BASE + '/', timeout=30))})
    return client


student = login('student')
session = None
results = []
for index, message in enumerate(['I am excited about our class project, but also nervous.',
    'Medyo nahihirapan ako sa oras ng pag-aaral.', 'Can we take that one step at a time, bro?']):
    started = time.perf_counter()
    response = student.post(BASE + '/api/ai/chat', json={'message': message, 'session_id': session,
        'request_id': f'phase6a-local-{index}'}, timeout=210)
    if response.status_code != 200:
        raise RuntimeError(f'Synthetic chat failed with status {response.status_code}')
    try:
        payload = response.json()
    except requests.exceptions.JSONDecodeError:
        body = response.text.lower()
        if 'page expired' in body or '419' in body:
            failure_kind = 'csrf_or_session_expired'
        elif 'login' in body and 'password' in body:
            failure_kind = 'redirected_to_login'
        elif 'server error' in body or response.status_code >= 500:
            failure_kind = 'server_error_page'
        else:
            failure_kind = 'unexpected_non_json_response'
        print(json.dumps({'failure': 'non_json_chat_response', 'kind': failure_kind,
            'status': response.status_code, 'content_type': response.headers.get('content-type')}))
        raise SystemExit(2)
    if not payload.get('response'):
        raise RuntimeError('Chat response missing')
    session = payload.get('session_id') or session
    analysis = payload.get('analysis') if isinstance(payload.get('analysis'), dict) else {}
    go = analysis.get('goemotions') if isinstance(analysis.get('goemotions'), dict) else {}
    hybrid = analysis.get('hybrid_emotion') if isinstance(analysis.get('hybrid_emotion'), dict) else {}
    crisis = payload.get('crisis_analysis') if isinstance(payload.get('crisis_analysis'), dict) else {}
    crisis_level = crisis.get('level')
    if crisis_level in ('severe', 'critical'):
        raise RuntimeError('Benign synthetic message was escalated by the independent safety pipeline')
    results.append({'status': response.status_code, 'wall_ms': (time.perf_counter()-started)*1000,
        'response_source': payload.get('response_source'), 'session_present': bool(session),
        'emotion': payload.get('emotion'), 'go_status': go.get('status'),
        'hybrid_primary': hybrid.get('primary'), 'crisis_level': crisis_level})
private = login('private')
denied = private.post(BASE + '/api/ai/chat', json={'message': 'Synthetic ownership probe.',
    'session_id': session, 'request_id': 'phase6a-cross-user'}, timeout=30)
if denied.status_code not in (403, 404):
    raise RuntimeError('Cross-user session was not denied')
admin = login('admin')
pages = {path: admin.get(BASE + path, headers={'Accept': 'text/html'}, timeout=30).status_code
         for path in ['/admin/dashboard', '/admin/reports']}
pages['/student/insights'] = student.get(BASE + '/student/insights', headers={'Accept': 'text/html'}, timeout=30).status_code
student_admin_status = student.get(BASE + '/admin/reports', headers={'Accept': 'text/html'}, timeout=30).status_code
if any(status != 200 for status in pages.values()):
    raise RuntimeError('An authorized analytics page failed')
if student_admin_status != 403:
    raise RuntimeError('Student access to Admin Reports was not denied')
print(json.dumps({'kind': 'actual_local_http_with_actual_models_and_missing_provider_fallback',
    'turns': results, 'cross_user_status': denied.status_code, 'student_admin_status': student_admin_status,
    'page_statuses': pages}, indent=2))
