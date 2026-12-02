"""Offline asset verification and optional synthetic deployment smoke benchmark."""
import argparse
import hashlib
import importlib.metadata
import json
import os
import platform
import statistics
import time
from concurrent.futures import ThreadPoolExecutor
from pathlib import Path

FILES={
    'primary':['config.json','id2label.json','model.safetensors','tokenizer.json','tokenizer_config.json'],
    'goemotions':['config.json','model_quantized.onnx','merges.txt','special_tokens_map.json','tokenizer.json','tokenizer_config.json','vocab.json'],
}


def inventory(roots):
    output={}
    for model,files in FILES.items():
        output[model]={}
        for name in files:
            path=(roots[model]/name).resolve(strict=True)
            if path.parent!=roots[model].resolve(): raise ValueError('Asset escapes model directory')
            with path.open('rb') as handle: digest=hashlib.file_digest(handle,'sha256').hexdigest()
            output[model][name]={'sha256':digest,'bytes':path.stat().st_size}
    return output


def verify(roots, manifest):
    actual=inventory(roots)
    if actual!=manifest['assets']:
        raise ValueError('Model assets differ from the release manifest; startup refused')
    return sum(v['bytes'] for assets in actual.values() for v in assets.values())


def smoke(roots, manifest):
    os.environ.update(HF_HUB_OFFLINE='1',TRANSFORMERS_OFFLINE='1',GOEMOTIONS_LOCAL_FILES_ONLY='true',
        GOEMOTIONS_ENABLED='true',GOEMOTIONS_BACKEND='onnx',HYBRID_EMOTION_FUSION_ENABLED='true',
        MAGIREM_PRIMARY_MODEL_PATH=str(roots['primary']),GOEMOTIONS_ONNX_MODEL_PATH=str(roots['goemotions']/'model_quantized.onnx'),
        GOEMOTIONS_TOKENIZER_PATH=str(roots['goemotions']),GOEMOTIONS_EXPECTED_SHA256=manifest['assets']['goemotions']['model_quantized.onnx']['sha256'])
    import psutil
    start=time.perf_counter()
    from trained_emotion_classifier import get_classifier
    from goemotions_classifier import classify_goemotions
    from hybrid_emotion_fusion import fuse_emotions
    primary=get_classifier()
    if not primary.enabled: raise RuntimeError('Primary model could not load')
    def call(_):
        started=time.perf_counter()
        base=primary.predict('I am looking forward to completing our class project.')
        go=classify_goemotions('I am looking forward to completing our class project.','english')
        if not base or go['status']!='ok': raise RuntimeError('Model smoke failed')
        hybrid=fuse_emotions(base,go,language='english')
        return {'wall_ms':(time.perf_counter()-started)*1000,'six_class_ms':base['inference_time_ms'],'goemotions_ms':go['inference_time_ms'],'hybrid_primary':hybrid['primary']}
    first=call(0)
    cold_ms=(time.perf_counter()-start)*1000
    warm=[call(i) for i in range(5)]
    cpu=time.process_time(); parallel_start=time.perf_counter()
    with ThreadPoolExecutor(max_workers=2) as pool: parallel=list(pool.map(call,range(4)))
    return {'kind':'synthetic_functional_benchmark_not_accuracy','cold_import_load_and_first_ms':cold_ms,'first':first,'warm':warm,
        'warm_mean_ms':statistics.mean(x['wall_ms'] for x in warm),'parallel_workers':2,'parallel_requests':4,
        'parallel_total_ms':(time.perf_counter()-parallel_start)*1000,'parallel_process_cpu_ms':(time.process_time()-cpu)*1000,
        'parallel_results':parallel,'rss_mb':psutil.Process().memory_info().rss/1048576}


def main():
    p=argparse.ArgumentParser(description=__doc__)
    p.add_argument('--primary-root',type=Path,required=True)
    p.add_argument('--go-root',type=Path,required=True)
    p.add_argument('--manifest',type=Path,required=True)
    p.add_argument('--record-assets',action='store_true',help='Record reviewed release assets once; never use this instead of verification at startup')
    p.add_argument('--smoke',action='store_true')
    p.add_argument('--require-service-config',action='store_true',help='Fail closed on missing auth/offline deployment configuration')
    p.add_argument('--output',type=Path)
    a=p.parse_args(); roots={'primary':a.primary_root.resolve(),'goemotions':a.go_root.resolve()}
    if a.record_assets:
        with a.manifest.open('x',encoding='utf-8') as h: json.dump({'schema':'magirem-model-assets-v1','assets':inventory(roots)},h,indent=2)
    manifest=json.loads(a.manifest.read_text(encoding='utf-8'))
    if a.require_service_config:
        for name in ['MINDCARE_INTERNAL_HMAC_SECRET','MINDCARE_INFERENCE_BRIDGE_SECRET']:
            if len(os.getenv(name,'').strip())<32:
                raise ValueError('A required internal authentication secret is missing or too short')
        if any(os.getenv(name,'').lower() not in {'1','true'} for name in ['HF_HUB_OFFLINE','TRANSFORMERS_OFFLINE','GOEMOTIONS_LOCAL_FILES_ONLY']):
            raise ValueError('Offline asset settings must be enabled')
    result={'status':'assets_verified','total_asset_bytes':verify(roots,manifest),'python':platform.python_version(),'platform':platform.platform(),
        'versions':{key:importlib.metadata.version(key) for key in ['flask','torch','transformers','onnxruntime','numpy','requests','psutil']}}
    if a.smoke: result['benchmark']=smoke(roots,manifest)
    if a.output:
        a.output.parent.mkdir(parents=True, exist_ok=True)
        a.output.write_text(json.dumps(result,indent=2)+'\n',encoding='utf-8')
    print(json.dumps(result,indent=2))


if __name__=='__main__': main()
