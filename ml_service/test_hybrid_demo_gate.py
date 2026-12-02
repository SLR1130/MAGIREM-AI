import base64
import json
import os
import tempfile
import unittest
from unittest.mock import patch

from flask import g, request
from internal_auth import InternalAuthError, build_token, verify_request
import unified_ml_api_with_model as api


class HybridDemoGateTests(unittest.TestCase):
    def setUp(self):
        self.tmp = tempfile.TemporaryDirectory()
        self.addCleanup(self.tmp.cleanup)
        self.environment = patch.dict(os.environ, {
            'MINDCARE_INTERNAL_HMAC_SECRET': 'synthetic-test-secret-not-production',
            'MINDCARE_INTERNAL_HMAC_REPLAY_DB': os.path.join(self.tmp.name, 'replay.sqlite'),
            'MAGIREM_HYBRID_DEMO_USER_IDS': '42',
            'GOEMOTIONS_ENABLED': 'true',
            'HYBRID_EMOTION_FUSION_ENABLED': 'true',
        })
        self.environment.start()
        self.addCleanup(self.environment.stop)

    def context(self, subject='42', claim=False):
        body = json.dumps({'user_id': subject, 'message': 'synthetic', 'hybrid_demo_authorized': True}, separators=(',', ':')).encode()
        token = build_token(body, subject=subject, operation='memory.chat', hybrid_demo_authorized=claim)
        return api.app.test_request_context('/chat', method='POST', data=body, content_type='application/json', headers={'Authorization': 'MindCare-HMAC ' + token})

    def test_unsigned_analyze_cannot_run_or_inject_hybrid(self):
        with api.app.test_request_context('/analyze', method='POST', json={'user_id': '42', 'hybrid_demo_authorized': True}):
            with patch('goemotions_classifier.classify_goemotions') as classifier:
                self.assertEqual(api._goemotions_for_message('synthetic', supplied={'status': 'ok', 'labels': ['joy']})['status'], 'restricted')
                self.assertEqual(api._hybrid_emotion({'emotion': 'neutral'}, {'labels': ['joy']}), {})
                classifier.assert_not_called()

    def test_signed_matching_demo_can_use_hybrid(self):
        with self.context(claim=True):
            g.mindcare_auth = verify_request(request, 'memory.chat')
            self.assertTrue(api._hybrid_demo_authorized())
            go = {'status': 'ok', 'labels': ['gratitude'], 'scores': {'gratitude': 0.8}, 'language_compatibility': 'english'}
            with patch('goemotions_classifier.classify_goemotions', return_value=go) as classifier:
                result = api._goemotions_for_message('synthetic')
                classifier.assert_called_once()
            self.assertTrue(api._hybrid_emotion({'emotion': 'neutral', 'confidence': 0.8}, result, language_hint='english')['fusion_enabled'])

    def test_wrong_subject_missing_claim_and_empty_allowlist_fail_closed(self):
        for subject, claim, ids in [('43', True, '42'), ('42', False, '42'), ('42', True, '')]:
            with self.subTest(subject=subject, claim=claim, ids=ids), patch.dict(os.environ, {'MAGIREM_HYBRID_DEMO_USER_IDS': ids}):
                with self.context(subject=subject, claim=claim):
                    g.mindcare_auth = verify_request(request, 'memory.chat')
                    self.assertFalse(api._hybrid_demo_authorized())

    def test_body_authorization_claim_cannot_override_signed_denial(self):
        with self.context(claim=False):
            original = request.headers['Authorization']
            # A body value cannot substitute for a verified signed claim.
            g.mindcare_auth = verify_request(request, 'memory.chat')
            self.assertFalse(api._hybrid_demo_authorized())
            self.assertTrue(original.startswith('MindCare-HMAC '))

    def test_tampered_signed_claim_is_rejected(self):
        body = b'{"user_id":"42","message":"synthetic"}'
        token = build_token(body, subject='42', operation='memory.chat', hybrid_demo_authorized=False)
        parts = token.split('.')
        segment = parts[3]
        claims = json.loads(base64.urlsafe_b64decode(segment + '=' * (-len(segment) % 4)))
        claims['hybrid_demo_authorized'] = True
        parts[3] = base64.urlsafe_b64encode(json.dumps(claims, separators=(',', ':')).encode()).decode().rstrip('=')
        with api.app.test_request_context('/chat', method='POST', data=body, content_type='application/json', headers={'Authorization': 'MindCare-HMAC ' + '.'.join(parts)}):
            with self.assertRaises(InternalAuthError):
                verify_request(request, 'memory.chat')


if __name__ == '__main__':
    unittest.main()
