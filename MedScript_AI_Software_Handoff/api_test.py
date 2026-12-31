from medscript_ai.config import load_settings
from medscript_ai.agent.vision_analyzer import AnthropicVisionBackend
import anthropic

settings = load_settings()
backend = AnthropicVisionBackend(settings)

try:
    response = backend._client.messages.create(
        model=settings.vision_model,
        max_tokens=64,
        messages=[
            {"role": "user", "content": "Reply with the single word: ok"}
        ],
    )
    print("API request succeeded!")
    print("Response:", response.content[0].text)

except anthropic.BadRequestError as e:
    print("API ERROR:", e.message)
    print("Request ID:", e.request_id)

except Exception as e:
    print("ERROR:", type(e).__name__, str(e))