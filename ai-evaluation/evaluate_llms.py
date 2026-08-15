import os
import json
import time
import csv
import requests
from dotenv import load_dotenv

load_dotenv()

GITHUB_TOKEN = os.getenv("GITHUB_TOKEN")

ENDPOINT = "https://models.github.ai/inference/chat/completions"

MODELS = [
    "openai/gpt-4.1",
    "openai/gpt-4.1-mini",
    "openai/gpt-4o-mini",
    "meta/llama-4-scout-17b-16e-instruct",
    "mistral-ai/mistral-medium-2505",
]

TEST_PROMPTS = [
    "Create a student registration form with personal info, education info and document upload.",
    "Create a medical appointment form with patient info, symptoms, appointment date and ID file upload.",
    "Create a job application form with personal info, experience, CV upload and motivation letter.",
]

ALLOWED_FIELD_TYPES = {
    "text", "textarea", "number", "email", "password",
    "select", "radio", "checkbox", "date", "file", "phone", "button"
}


SYSTEM_PROMPT = """
You generate FormBuilder JSON.

Return JSON only.
Do not return markdown.
Do not include field_key.

The JSON must follow this structure:
{
  "title": "Form title",
  "description": "Short description",
  "steps": [
    {
      "title": "Step title",
      "description": "Step description",
      "fields": [
        {
          "type": "text",
          "label": "Full Name",
          "placeholder": "Enter your name",
          "is_required": true,
          "validation_rules": {
            "min_length": 3,
            "max_length": 50
          }
        }
      ]
    }
  ]
}

Allowed field types:
text, textarea, number, email, password, select, radio, checkbox, date, file, phone, button.

For select, radio and checkbox, include options:
"options": [
  { "label": "Option 1", "value": "option_1" }
]

For files, use validation_rules like:
{
  "allowed_types": ["image/*", "application/pdf"],
  "max_size_mb": 10,
  "multiple": false
}
"""


def clean_json_text(text):
    text = text.strip()

    if text.startswith("```json"):
        text = text.replace("```json", "", 1).strip()

    if text.startswith("```"):
        text = text.replace("```", "", 1).strip()

    if text.endswith("```"):
        text = text[:-3].strip()

    return text


def extract_json(text):
    try:
        cleaned = clean_json_text(text)
        return json.loads(cleaned), True
    except Exception:
        return None, False


def evaluate_schema(schema):
    score = 0
    details = {}

    details["has_title"] = bool(schema.get("title"))
    if details["has_title"]:
        score += 1

    details["has_description"] = bool(schema.get("description"))
    if details["has_description"]:
        score += 1

    details["has_steps"] = isinstance(schema.get("steps"), list) and len(schema["steps"]) > 0
    if details["has_steps"]:
        score += 2

    fields_count = 0
    valid_field_types = True
    has_validation_rules = False
    has_options_when_needed = True
    has_forbidden_field_key = False

    for step in schema.get("steps", []):
        fields = step.get("fields", [])
        fields_count += len(fields)

        for field in fields:
            field_type = field.get("type")

            if field_type not in ALLOWED_FIELD_TYPES:
                valid_field_types = False

            if field.get("validation_rules"):
                has_validation_rules = True

            if field_type in {"select", "radio", "checkbox"}:
                if not isinstance(field.get("options"), list) or len(field["options"]) == 0:
                    has_options_when_needed = False

            if "field_key" in field:
                has_forbidden_field_key = True

    details["fields_count"] = fields_count
    if fields_count >= 5:
        score += 2

    details["valid_field_types"] = valid_field_types
    if valid_field_types:
        score += 2

    details["has_validation_rules"] = has_validation_rules
    if has_validation_rules:
        score += 1

    details["has_options_when_needed"] = has_options_when_needed
    if has_options_when_needed:
        score += 1

    details["no_field_key"] = not has_forbidden_field_key
    if details["no_field_key"]:
        score += 1

    return score, details


def call_github_model(model, prompt):
    headers = {
        "Authorization": f"Bearer {GITHUB_TOKEN}",
        "Accept": "application/vnd.github+json",
        "X-GitHub-Api-Version": "2026-03-10",
        "Content-Type": "application/json",
    }

    payload = {
        "model": model,
        "messages": [
            {
                "role": "system",
                "content": SYSTEM_PROMPT,
            },
            {
                "role": "user",
                "content": prompt,
            },
        ],
        "temperature": 0.3,
        "max_tokens": 3000,
    }

    response = requests.post(
        ENDPOINT,
        headers=headers,
        json=payload,
        timeout=120,
    )

    response.raise_for_status()

    data = response.json()

    content = data["choices"][0]["message"]["content"]
    usage = data.get("usage", {})

    return content, usage


def run_evaluation():
    results = []

    for model in MODELS:
        for prompt in TEST_PROMPTS:
            print(f"Testing {model}...")

            start = time.time()

            try:
                response_text, usage = call_github_model(model, prompt)
                latency = round(time.time() - start, 2)

                schema, json_valid = extract_json(response_text)

                if not json_valid:
                    results.append({
                        "provider": "github_models",
                        "model": model,
                        "prompt": prompt,
                        "json_valid": False,
                        "score": 0,
                        "latency_seconds": latency,
                        "total_tokens": usage.get("total_tokens"),
                        "details": "Invalid JSON",
                    })
                    continue

                score, details = evaluate_schema(schema)

                results.append({
                    "provider": "github_models",
                    "model": model,
                    "prompt": prompt,
                    "json_valid": True,
                    "score": score,
                    "latency_seconds": latency,
                    "total_tokens": usage.get("total_tokens"),
                    "details": json.dumps(details),
                })

            except Exception as e:
                results.append({
                    "provider": "github_models",
                    "model": model,
                    "prompt": prompt,
                    "json_valid": False,
                    "score": 0,
                    "latency_seconds": None,
                    "total_tokens": None,
                    "details": str(e),
                })

    return results


def save_results(results, filename="github_models_evaluation.csv"):
    with open(filename, "w", newline="", encoding="utf-8") as file:
        writer = csv.DictWriter(file, fieldnames=[
            "provider",
            "model",
            "prompt",
            "json_valid",
            "score",
            "latency_seconds",
            "total_tokens",
            "details",
        ])

        writer.writeheader()
        writer.writerows(results)


if __name__ == "__main__":
    if not GITHUB_TOKEN:
        raise RuntimeError("Missing GITHUB_TOKEN in .env file")

    results = run_evaluation()
    save_results(results)

    print("Evaluation completed.")
    print("Results saved to github_models_evaluation.csv")