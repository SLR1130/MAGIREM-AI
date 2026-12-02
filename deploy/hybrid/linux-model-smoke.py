"""Actual local Linux model/API smoke. Reports no message text or credentials."""
import concurrent.futures
import json
import statistics
import time
from pathlib import Path

import requests

URL = "http://127.0.0.1:5018"
CASES = [
    ("english", "I feel hopeful about finishing my class project.", "english"),
    ("filipino", "Masaya ako na natapos ko ang proyekto namin sa klase.", "filipino"),
    ("taglish", "Medyo excited ako sa project namin, pero kinakabahan din.", "taglish"),
]


def cgroup_values():
    values = {}
    for name, path in (("memory_current_bytes", "/sys/fs/cgroup/memory.current"),
                       ("memory_peak_bytes", "/sys/fs/cgroup/memory.peak")):
        try:
            values[name] = int(Path(path).read_text().strip())
        except (OSError, ValueError):
            values[name] = None
    try:
        cpu = dict(line.split() for line in Path("/sys/fs/cgroup/cpu.stat").read_text().splitlines())
        values["cpu_usage_usec"] = int(cpu.get("usage_usec", "0"))
    except (OSError, ValueError):
        values["cpu_usage_usec"] = None
    return values


def analyze(case):
    language, text, hint = case
    started = time.perf_counter()
    response = requests.post(URL + "/analyze", json={"message": text, "language": hint}, timeout=180)
    elapsed = (time.perf_counter() - started) * 1000
    response.raise_for_status()
    payload = response.json()
    go = payload.get("goemotions") or {}
    hybrid = payload.get("hybrid_emotion") or {}
    if not payload.get("success") or go.get("status") != "ok" or not hybrid.get("fusion_enabled"):
        raise RuntimeError(f"Actual model/fusion check failed for {language}: status={go.get('status')}")
    return {
        "language": language,
        "response_ms": round(elapsed, 2),
        "base_method": payload.get("method"),
        "base_emotion": payload.get("emotion"),
        "go_status": go.get("status"),
        "go_language_compatibility": go.get("language_compatibility"),
        "go_label_count": len(go.get("labels") or []),
        "hybrid_enabled": hybrid.get("fusion_enabled"),
        "hybrid_primary_source": hybrid.get("primary_source"),
        "hybrid_primary": hybrid.get("primary"),
    }


health = requests.get(URL + "/health", timeout=10)
health.raise_for_status()
before = cgroup_values()
startup = []
for case in CASES:
    startup.append(analyze(case))
warm = [analyze(CASES[0]) for _ in range(4)]
cpu_start = cgroup_values().get("cpu_usage_usec")
parallel_started = time.perf_counter()
with concurrent.futures.ThreadPoolExecutor(max_workers=2) as pool:
    concurrent_results = list(pool.map(analyze, [CASES[0], CASES[1], CASES[2], CASES[0]]))
parallel_ms = (time.perf_counter() - parallel_started) * 1000
after = cgroup_values()
cpu_end = after.get("cpu_usage_usec")
health_after = requests.get(URL + "/health", timeout=10).json()
if not health_after.get("primary_model_loaded") or not health_after.get("goemotions_loaded"):
    raise RuntimeError("Both expected model backends did not report loaded")
print(json.dumps({
    "kind": "actual_linux_local_model_inference_not_accuracy_or_aws_benchmark",
    "health_before": health.json(),
    "health_after": health_after,
    "language_cases": startup,
    "warm_combined_mean_ms": round(statistics.mean(x["response_ms"] for x in warm), 2),
    "warm_combined_samples_ms": [x["response_ms"] for x in warm],
    "concurrent_workers": 2,
    "concurrent_requests": len(concurrent_results),
    "concurrent_total_ms": round(parallel_ms, 2),
    "concurrent_results": concurrent_results,
    "container_before": before,
    "container_after": after,
    "container_cpu_delta_usec": (cpu_end - cpu_start) if cpu_start is not None and cpu_end is not None else None,
}, ensure_ascii=False, indent=2))
