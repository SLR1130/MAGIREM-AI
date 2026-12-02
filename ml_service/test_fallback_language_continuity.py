import unittest
import os
import requests
from unittest.mock import patch
from hybrid_response_engine import GeminiProviderUnavailable
from hybrid_response_engine import HybridResponseEngine


class FallbackLanguageContinuityTests(unittest.TestCase):
    def setUp(self):
        self.engine = HybridResponseEngine()

    def test_short_followup_preserves_resolved_conversation_language(self):
        result = self.engine._fallback_response('yes', 'sadness', .22, 'gemini_unavailable', language='tl')
        self.assertIn('Pakisubukan', result['response'])
        self.assertNotIn('sadness', result['response'])
        self.assertEqual(result['response_source'], 'fallback')

    def test_unusable_provider_output_does_not_guess_emotions(self):
        for reason in ('empty_output', 'malformed_output', 'generation_error'):
            result = self.engine._fallback_response('A plain update.', 'anxiety', .1, reason, language='taglish')
            self.assertIn('Please try again', result['response'])
            self.assertNotIn('anxiety', result['response'])
            self.assertEqual(result['fallback_reason'], reason)

    def test_timeout_is_bounded_and_does_not_switch_to_ollama(self):
        with patch.dict(os.environ, {'GEMINI_API_KEY': 'synthetic-timeout-test-key'}), patch('gemini_bridge.requests.post', side_effect=requests.Timeout('synthetic transport failure')) as post:
            with self.assertRaises(GeminiProviderUnavailable):
                self.engine._post_to_ollama('unused-local-legacy-url', {'messages':[{'role':'user','content':'Synthetic ordinary question.'}]})
        self.assertEqual(post.call_count, 1)
        self.assertEqual(post.call_args.kwargs['timeout'], 15)


if __name__ == '__main__': unittest.main()
