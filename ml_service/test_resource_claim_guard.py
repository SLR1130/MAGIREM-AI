import unittest
from unittest.mock import patch

from hybrid_response_engine import HybridResponseEngine


class ResourceClaimGuardTests(unittest.TestCase):
    def setUp(self):
        self.engine = HybridResponseEngine(ollama_url='http://127.0.0.1:9')

    def test_specific_catalog_claim_is_unverified(self):
        text = 'MAGIREM AI has Wellness Resources that offer general information about astronomy.'
        self.assertEqual(self.engine._contextual_quality_retry_reason('conversation', 'How do stars form?', text),
                         'unverified_resource_claim')

    def test_general_navigation_is_not_a_catalog_claim(self):
        self.assertIsNone(self.engine._contextual_quality_retry_reason(
            'conversation', 'Where can I browse?', 'You can browse the Wellness Resources page.'))

    def test_combined_referral_sentence_is_not_removed_by_this_guard(self):
        response = ('Wellness Resources offer information about safety, and if you are in immediate danger '
                    'contact emergency services or a trusted adult.')
        self.assertFalse(self.engine._unverified_resource_claim(response))

    def test_failed_retry_removes_claim_and_preserves_human_support(self):
        class Response:
            status_code = 200
            def json(self):
                return {'message': {'content': (
                    'Wellness Resources offer materials about astronomy. '
                    'You can also talk with a trusted person or counselor.'
                )}}
        with patch.object(self.engine, '_post_to_ollama', return_value=Response()) as post:
            result = self.engine.generate('How do stars form?', 'neutral', .4, [])
        self.assertEqual(post.call_count, 2)
        self.assertNotIn('offer materials about astronomy', result['response'])
        self.assertIn('trusted person or counselor', result['response'])
        self.assertIn('cannot verify', result['response'])
        self.assertEqual(result['analysis']['quality_recovery_reason'], 'unverified_resource_claim')


if __name__ == '__main__':
    unittest.main()
