import tempfile
import time
import unittest
from concurrent.futures import ThreadPoolExecutor
from pathlib import Path
from unittest.mock import patch
import goemotions_classifier as go
from deployment_preflight import FILES, inventory, verify


class DeploymentLoadingTests(unittest.TestCase):
    def test_concurrent_cold_load_initializes_once(self):
        model=go.GoEmotionsOnnxClassifier('synthetic-not-a-real-model.onnx')
        calls=[]
        def load():
            calls.append(True)
            time.sleep(.02)
            model._session=object()
        with patch.object(model,'_load_once',side_effect=load):
            with ThreadPoolExecutor(max_workers=8) as pool:
                list(pool.map(lambda _:model._load(),range(8)))
        self.assertEqual(len(calls),1)

    def test_failed_load_can_retry_without_publishing_a_partial_session(self):
        model=go.GoEmotionsOnnxClassifier('missing.onnx')
        with patch.object(model,'_load_once',side_effect=ValueError('missing asset')):
            with self.assertRaises(ValueError): model._load()
        self.assertIsNone(model._session)
        with patch.object(model,'_load_once',side_effect=lambda:setattr(model,'_session',object())):
            model._load()
        self.assertIsNotNone(model._session)

    def test_release_manifest_rejects_missing_or_modified_assets(self):
        with tempfile.TemporaryDirectory() as folder:
            roots={name:Path(folder)/name for name in FILES}
            for name,files in FILES.items():
                roots[name].mkdir()
                for filename in files: (roots[name]/filename).write_bytes(b'synthetic-checksum-fixture')
            manifest={'assets':inventory(roots)}
            self.assertGreater(verify(roots,manifest),0)
            (roots['goemotions']/'model_quantized.onnx').write_bytes(b'modified-fixture')
            with self.assertRaises(ValueError): verify(roots,manifest)
            (roots['primary']/'config.json').unlink()
            with self.assertRaises(FileNotFoundError): verify(roots,manifest)


if __name__=='__main__': unittest.main()
