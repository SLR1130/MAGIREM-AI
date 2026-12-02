import json
import os
import unittest
from unittest.mock import MagicMock, patch

from magi_resource_recommendations import RecommendationError, generate


class MagiResourceRecommendationTests(unittest.TestCase):
    def setUp(self):
        self.messages = ['I am struggling with exam deadlines this week.']
        self.resources = [{'id': 17, 'title': 'Study planning', 'description': 'A guide to study planning.', 'category': 'general'}]
        self.result = {
            'introduction': 'Here is a resource you might find useful.',
            'items': [{'resource_id': 17, 'topic': 'Academic planning', 'evidence': 'exam deadlines', 'reason': 'This guide offers planning ideas.'}],
        }

    def fake_bridge(self, result):
        bridge = MagicMock()
        bridge.is_available.return_value = True
        bridge.chat.return_value = {'message': {'content': json.dumps(result)}}
        return bridge

    @patch('magi_resource_recommendations.GeminiBridge')
    def test_structured_gemini_request_and_grounded_valid_response(self, bridge_class):
        bridge_class.return_value = self.fake_bridge(self.result)
        self.assertEqual(generate(self.messages, self.resources), self.result)
        args, kwargs = bridge_class.return_value.chat.call_args
        self.assertEqual(kwargs['response_schema']['properties']['items']['items']['properties']['resource_id']['enum'], [17])
        self.assertEqual(kwargs['temperature'], 0.1)
        self.assertEqual(kwargs['max_tokens'], 450)

    @patch('magi_resource_recommendations.GeminiBridge')
    def test_rejects_invented_resource_and_unsupported_evidence(self, bridge_class):
        self.result['items'][0]['resource_id'] = 999
        bridge_class.return_value = self.fake_bridge(self.result)
        with self.assertRaises(RecommendationError):
            generate(self.messages, self.resources)
        self.result['items'][0]['resource_id'] = 17
        self.result['items'][0]['evidence'] = 'invented evidence'
        bridge_class.return_value = self.fake_bridge(self.result)
        with self.assertRaises(RecommendationError):
            generate(self.messages, self.resources)

    @patch('magi_resource_recommendations.GeminiBridge')
    def test_malformed_or_unavailable_model_does_not_produce_a_result(self, bridge_class):
        bridge_class.return_value = self.fake_bridge({'topics': []})
        with self.assertRaises(RecommendationError):
            generate(self.messages, self.resources)
        bridge = self.fake_bridge(self.result)
        bridge.chat.side_effect = __import__('requests').exceptions.Timeout()
        bridge_class.return_value = bridge
        with self.assertRaises(RecommendationError):
            generate(self.messages, self.resources)

    @patch('magi_resource_recommendations.GeminiBridge')
    def test_missing_gemini_configuration_does_not_try_local_ollama(self, bridge_class):
        bridge_class.return_value.is_available.return_value = False
        with self.assertRaises(RecommendationError):
            generate(self.messages, self.resources)
        bridge_class.return_value.chat.assert_not_called()

    @unittest.skipUnless(os.getenv('MAGI_RECOMMENDATIONS_LIVE_SYNTHETIC') == '1', 'Live synthetic model test not requested')
    def test_live_gemini_on_synthetic_data(self):
        result = generate(self.messages, self.resources)
        self.assertIn('items', result)
        print('LIVE_SYNTHETIC_SELECTED_RESOURCES=', len(result['items']))
        print('LIVE_SYNTHETIC_RESOURCE_IDS=', [item['resource_id'] for item in result['items']])


if __name__ == '__main__':
    unittest.main()
