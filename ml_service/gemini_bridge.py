"""
Gemini Bridge for MAGIREM AI
Provides high-speed, native Tagalog/Taglish conversational and crisis assessment
using Google Gemini API. Provider fallback policy is owned by the calling service.
"""

import os
import json
import time
import requests
from typing import List, Dict, Any, Optional

class GeminiMockResponse:
    """Adapt Gemini's response data to the hybrid engine's response contract."""
    def __init__(self, data: Dict[str, Any], status_code: int = 200, model: str = ""):
        self._data = data
        self.status_code = status_code
        self.text = json.dumps(data)
        self.provider = "gemini"
        self.model = model

    def json(self) -> Dict[str, Any]:
        return self._data


class GeminiBridge:
    def __init__(self, api_key: Optional[str] = None, model: Optional[str] = None):
        self.api_key = api_key or os.getenv("GEMINI_API_KEY", "").strip()
        self.model = model or os.getenv("GEMINI_MODEL", "gemini-3.5-flash-lite").strip()
        self.base_url = "https://generativelanguage.googleapis.com/v1beta/models"

    def is_available(self) -> bool:
        return bool(self.api_key and len(self.api_key) > 10)

    def chat(
        self,
        messages: List[Dict[str, str]],
        temperature: float = 0.7,
        max_tokens: int = 800,
        response_schema: Optional[Dict[str, Any]] = None,
        timeout: int = 15,
    ) -> Dict[str, Any]:
        """
        Converts the application's chat messages to Gemini API format.
        Returns the application's internal chat response contract:
        {'message': {'role': 'assistant', 'content': '...'}}
        """
        if not self.is_available():
            raise ValueError("GEMINI_API_KEY not configured or empty")

        system_texts = []
        gemini_contents = []

        for msg in messages:
            role = msg.get("role", "user")
            content = str(msg.get("content", "") or "")
            if not content.strip():
                continue

            if role == "system":
                system_texts.append(content)
            elif role == "assistant":
                gemini_contents.append({"role": "model", "parts": [{"text": content}]})
            else:  # user
                gemini_contents.append({"role": "user", "parts": [{"text": content}]})

        # Ensure strictly alternating user/model turns for Gemini API compliance
        merged_contents = []
        for item in gemini_contents:
            if merged_contents and merged_contents[-1]["role"] == item["role"]:
                merged_contents[-1]["parts"][0]["text"] += "\n\n" + item["parts"][0]["text"]
            else:
                merged_contents.append(item)

        # Gemini requires that the first turn is user
        if merged_contents and merged_contents[0]["role"] == "model":
            merged_contents.insert(0, {"role": "user", "parts": [{"text": "Hello"}]})

        # Ensure at least one user turn
        if not merged_contents:
            merged_contents = [{"role": "user", "parts": [{"text": "Hello"}]}]

        payload: Dict[str, Any] = {
            "contents": merged_contents,
            "generationConfig": {
                "temperature": float(temperature),
                "maxOutputTokens": int(max_tokens),
            }
        }

        if system_texts:
            payload["systemInstruction"] = {
                "parts": [{"text": "\n\n".join(system_texts)}]
            }

        if response_schema:
            payload["generationConfig"]["responseFormat"] = {
                "text": {
                    # The generateContent REST API defines mimeType as an enum;
                    # its JSON value is APPLICATION_JSON (not application/json).
                    "mimeType": "APPLICATION_JSON",
                    "schema": response_schema,
                }
            }

        url = f"{self.base_url}/{self.model}:generateContent"
        res = requests.post(
            url,
            headers={"x-goog-api-key": self.api_key},
            json=payload,
            timeout=timeout,
        )

        if res.status_code != 200:
            # Provider bodies can echo input or credentials; retain only a safe status.
            raise RuntimeError(f"Gemini API returned HTTP {res.status_code}")

        data = res.json()
        if not isinstance(data, dict):
            raise RuntimeError("Gemini returned invalid response data")
        candidates = data.get("candidates", [])
        if not candidates:
            raise RuntimeError("Gemini returned empty candidates")

        candidate = candidates[0]
        if not isinstance(candidate, dict):
            raise RuntimeError("Gemini returned invalid candidate")
        if candidate.get('finishReason') not in (None, 'STOP'):
            raise RuntimeError("Gemini returned incomplete or blocked output")
        parts = candidate.get("content", {}).get("parts", [])
        if not parts:
            raise RuntimeError("Gemini returned no content parts")

        reply_text = ''.join(part['text'] for part in parts
                             if isinstance(part, dict) and not part.get('thought')
                             and isinstance(part.get('text'), str)).strip()
        if not reply_text:
            raise RuntimeError("Gemini returned empty answer text")
        return {
            "message": {
                "role": "assistant",
                "content": reply_text
            }
        }

    def generate(self, prompt: str, temperature: float = 0.3, max_tokens: int = 1000, timeout: int = 15) -> Dict[str, Any]:
        """
        Generates single prompt text (used by crisis assessment).
        Returns the application's internal generate response contract: {'response': '...'}
        """
        res = self.chat(
            messages=[{"role": "user", "content": prompt}],
            temperature=temperature,
            max_tokens=max_tokens,
            timeout=timeout,
        )
        return {"response": res["message"]["content"]}
