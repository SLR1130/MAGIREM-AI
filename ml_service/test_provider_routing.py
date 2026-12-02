import os
import pathlib
import sys
import unittest
from unittest.mock import MagicMock, patch

sys.path.insert(0, str(pathlib.Path(__file__).resolve().parent))

from hybrid_response_engine import (
    GeminiProviderUnavailable,
    HybridResponseEngine,
)
from gemini_bridge import GeminiBridge


class ProviderRoutingTests(unittest.TestCase):
    def setUp(self):
        self.engine = HybridResponseEngine(ollama_url='http://127.0.0.1:9')
        self.payload = {
            'model': 'gemma3:4b',
            'messages': [{'role': 'user', 'content': 'I feel sad.'}],
            'options': {'temperature': 0.2, 'num_predict': 120},
        }

    def test_gemini_success_reports_actual_provider_and_model(self):
        bridge = MagicMock()
        bridge.model = 'gemini-test-model'
        bridge.is_available.return_value = True
        bridge.chat.return_value = {'message': {'role': 'assistant', 'content': 'I am listening.'}}

        with patch.dict(os.environ, {'GEMINI_API_KEY': 'test-key-123456'}):
            with patch('gemini_bridge.GeminiBridge', return_value=bridge):
                with patch('hybrid_response_engine.requests.post') as ollama_post:
                    response = self.engine._post_to_ollama('http://ollama/api/chat', self.payload)

        self.assertEqual(response.provider, 'gemini')
        self.assertEqual(response.model, 'gemini-test-model')
        ollama_post.assert_not_called()

    def test_gemini_bridge_sends_api_key_in_header_and_json_schema(self):
        response = MagicMock()
        response.status_code = 200
        response.json.return_value = {
            'candidates': [{'content': {'parts': [{'text': '{"ok":true}'}]}}]
        }
        schema = {'type': 'object', 'properties': {'ok': {'type': 'boolean'}}}

        with patch('gemini_bridge.requests.post', return_value=response) as post:
            result = GeminiBridge(api_key='private-test-key-123').chat(
                [{'role': 'user', 'content': 'Return JSON.'}], response_schema=schema
            )

        self.assertEqual(result['message']['content'], '{"ok":true}')
        args, kwargs = post.call_args
        self.assertNotIn('private-test-key-123', args[0])
        self.assertEqual(kwargs['headers']['x-goog-api-key'], 'private-test-key-123')
        self.assertEqual(
            kwargs['json']['generationConfig']['responseFormat']['text'],
            {'mimeType': 'APPLICATION_JSON', 'schema': schema},
        )

    def test_gemini_failure_does_not_silently_call_ollama(self):
        bridge = MagicMock()
        bridge.model = 'gemini-test-model'
        bridge.is_available.return_value = True
        bridge.chat.side_effect = RuntimeError('provider unavailable')

        with patch.dict(os.environ, {'GEMINI_API_KEY': 'test-key-123456'}):
            with patch('gemini_bridge.GeminiBridge', return_value=bridge):
                with patch('hybrid_response_engine.requests.post') as ollama_post:
                    with self.assertRaises(GeminiProviderUnavailable):
                        self.engine._post_to_ollama('http://ollama/api/chat', self.payload)

        ollama_post.assert_not_called()

    def test_gemini_failure_returns_neutral_retry_notice_not_emotion_guess(self):
        result = self.engine._fallback_response(
            'My dog got sick today', 'sadness', 0.34, 'gemini_unavailable'
        )

        self.assertEqual(result['ml_system'], 'hybrid_fallback')
        self.assertEqual(result['response_source'], 'fallback')
        self.assertEqual(result['fallback_reason'], 'gemini_unavailable')
        self.assertIsNone(result.get('model_used'))
        self.assertNotIn('died', result['response'].lower())
        self.assertNotIn('sadness', result['response'].lower())

    def test_generated_response_uses_gemini_source_metadata(self):
        class GeminiResponse:
            status_code = 200
            provider = 'gemini'
            model = 'gemini-test-model'

            @staticmethod
            def json():
                return {'message': {'content': 'A counselor can listen and help you explore options.'}}

        with patch.dict(os.environ, {'GEMINI_API_KEY': 'test-key-123456', 'GEMINI_MODEL': 'gemini-test-model'}):
            with patch.object(self.engine, '_post_to_ollama', return_value=GeminiResponse()):
                result = self.engine.generate('What can a counselor help with?', 'neutral', 0.8, [])

        self.assertEqual(result['ml_system'], 'hybrid_active')
        self.assertEqual(result['response_source'], 'gemini')
        self.assertEqual(result['model_used'], 'gemini-test-model')

    def test_missing_gemini_key_does_not_call_local_ollama(self):
        with patch.dict(os.environ, {}, clear=False):
            os.environ.pop('GEMINI_API_KEY', None)
            with patch('hybrid_response_engine.requests.post') as ollama_post:
                with self.assertRaises(GeminiProviderUnavailable):
                    self.engine._post_to_ollama('http://ollama/api/chat', self.payload)
        ollama_post.assert_not_called()

    def test_explicit_ollama_routes_only_to_local_endpoint(self):
        with patch.dict(os.environ, {'MAGI_RESPONSE_PROVIDER': 'ollama', 'OLLAMA_BASE_URL': 'http://127.0.0.1:11434', 'OLLAMA_MODEL': 'gemma3:4b'}):
            engine = HybridResponseEngine()
            reply = MagicMock(status_code=200)
            with patch('hybrid_response_engine.requests.post', return_value=reply) as post:
                result = engine._post_to_ollama(engine.api_endpoint, self.payload)
            self.assertEqual(result.provider, 'ollama')
            self.assertEqual(result.model, 'gemma3:4b')
            self.assertFalse(post.call_args.kwargs['allow_redirects'])
            with self.assertRaises(ValueError):
                engine._post_to_ollama('http://example.com/api/chat', self.payload)

    def test_ollama_rejects_nonlocal_endpoint(self):
        with patch.dict(os.environ, {'MAGI_RESPONSE_PROVIDER': 'ollama', 'OLLAMA_BASE_URL': 'http://example.com:11434'}):
            with self.assertRaises(ValueError):
                HybridResponseEngine()

    def test_ollama_unavailable_uses_retry_notice(self):
        result = self.engine._fallback_response('I am studying.', 'neutral', 0.5, 'ollama_unavailable', language='en')
        self.assertEqual(result['response_source'], 'fallback')
        self.assertEqual(result['fallback_reason'], 'ollama_unavailable')

    def test_generated_ollama_response_has_correct_provenance(self):
        response = MagicMock(status_code=200, provider='ollama', model='gemma3:4b')
        response.json.return_value = {'message': {'content': 'A counselor can listen and help you explore options.'}}
        with patch.dict(os.environ, {'MAGI_RESPONSE_PROVIDER': 'ollama'}):
            engine = HybridResponseEngine()
            with patch.object(engine, '_post_to_ollama', return_value=response):
                result = engine.generate('What can a counselor help with?', 'neutral', 0.8, [])
        self.assertEqual(result['ml_system'], 'hybrid_active')
        self.assertEqual(result['response_source'], 'ollama')
        self.assertEqual(result['model_used'], 'gemma3:4b')


if __name__ == '__main__':
    unittest.main()
