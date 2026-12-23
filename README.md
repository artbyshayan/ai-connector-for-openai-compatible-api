# AI Connector for OpenAI Compatible API

It is a **Wordpress Plugin**: Connect the WordPress AI Client to **any OpenAI-compatible API — self-hosted, gateway, or third-party —** with a configurable base URL and API key.

**Author:** [Shayan Shahsavari](https://artbyshayan.com/?utm_source=wp-plugins&utm_campaign=plugin-github&utm_medium=ai-connector-for-openai-compatible-api) | [Nojan Studio](https://nojanstudio.com/?utm_source=wp-plugins&utm_campaign=plugin-github&utm_medium=ai-connector-for-openai-compatible-api)  
**Wordpress Profile:** [Nojanstudio](https://profiles.wordpress.org/nojanstudio/)  
**Donate link:** [Artbyshayan](https://artbyshayan.com/donate)  
**Tags:** ai, api, openai-compatible, llm, connector  
**Requires at least:** 7.0  
**Tested up to:** 7.2  
**Stable tag:** 1.2.0  
**Requires PHP:** 7.4  
**License:** GPL-3.0  
**License URI:** http://www.gnu.org/licenses/gpl-3.0.txt

## Description

**AI Connector for OpenAI Compatible API** unlocks the full power of the WordPress AI Client by connecting it to *any* API that speaks the OpenAI protocol. Point it at a self-hosted LLM server, an internal gateway, a local runtime, or any third-party connector that implements the OpenAI API format — and WordPress treats it as a first-class AI connector.

Unlike the official OpenAI connector plugin, this plugin is not locked to a single endpoint. You configure **both the base URL and the API key**, so your requests go exactly where you want them: your own infrastructure, a private inference cluster, an air-gapped environment, or a cost-optimized gateway in front of multiple models.

### Why this plugin?

- **Bring your own endpoint** — full control over where AI requests are sent, with no hard-coded hostnames.
- **One integration, many connectors** — works with every service that implements the OpenAI API format, from Ollama and vLLM to OpenRouter-style gateways and enterprise deployments.
- **Native WordPress integration** — registers seamlessly with the built-in AI Client and the **Settings > Connectors** screen introduced in WordPress 7.0.
- **Privacy & compliance friendly** — keep inference on your own servers and stay inside your data-residency requirements.
- **Zero bloat** — no external SDKs, no bundled frameworks. Just a clean, focused connector implementation.

### Features

#### Core capabilities

- Text generation through the Chat Completions API (`/chat/completions`)
- Image generation through the Images API (`/images/generations`)
- Embedding generation through the Embeddings API (`/embeddings`)
- Text-to-speech conversion through the Audio Speech API (`/audio/speech`)
- Function calling, structured JSON output, conversation history, and multimodal image input

#### Model handling

- Automatic model discovery from `{Base URL}/models`
- Explicit model IDs supported — request any model, even if the endpoint does not list it
- Capability detection based on common model naming conventions (text, embedding, image, and speech models are recognized automatically)

#### Configuration

- Dedicated settings page: **Settings > OpenAI Compatible API**
- Native card on **Settings > Connectors** with Base URL and API Key fields
- API key is stored masked and never displayed in plain text
- Base URL accepts scheme-less input (`api.example.com/v1` is treated as `https://api.example.com/v1`)
- Define values in `wp-config.php` with constants or environment variables
- Developer filters for programmatic overrides

### Works with any OpenAI-compatible platform

This plugin works with every service that exposes the standard OpenAI API format. Popular choices include:

#### International platforms (paid and free tiers)

- [Fal.ai](https://fal.ai) — The most famous AI connector platform with almost all models.
- [OpenCode](https://opencode.ai) — A powerful AI connector platform with almost all models.
- [OpenAI](https://platform.openai.com) — the original Chat Completions API, plus GPT, image, embedding, and speech models.
- [Anthropic](https://www.anthropic.com) — Claude models through an OpenAI-compatible endpoint.
- [Google Gemini](https://ai.google.dev) — Gemini models behind an OpenAI-compatible chat completions endpoint.
- [Microsoft Azure OpenAI](https://azure.microsoft.com) — enterprise GPT and embedding models hosted on Azure.
- [Mistral AI](https://mistral.ai) — open-weight and commercial models such as Mistral Large, Mixtral, and Codestral.
- [xAI](https://x.ai) — the Grok model family.
- [DeepSeek](https://www.deepseek.com) — DeepSeek chat and reasoning models.
- [Moonshot AI](https://platform.moonshot.ai) — the Kimi chat models.
- [Z.ai](https://z.ai) — the GLM model family from Zhipu AI.
- [Alibaba Cloud (Qwen)](https://www.alibabacloud.com) — Qwen models through the DashScope OpenAI-compatible endpoint.
- [Groq](https://groq.com) — ultra-fast inference for popular open models.
- [Together AI](https://www.together.ai) — hundreds of open models behind a single OpenAI-compatible API.
- [Fireworks AI](https://fireworks.ai) — fast, production-ready serving of open models.
- [OpenRouter](https://openrouter.ai) — one unified API in front of many connectors and hundreds of models.
- [Perplexity](https://www.perplexity.ai) — the Sonar model family for search-augmented answers.
- [NVIDIA NIM](https://build.nvidia.com) — hosted open models running on NVIDIA infrastructure.
- [Cerebras](https://www.cerebras.ai) — high-speed inference for open models.
- [SambaNova](https://sambanova.ai) — fast, scalable serving of open models.
- [DeepInfra](https://deepinfra.com) — low-cost hosting for a wide range of open models.
- [Cloudflare Workers AI](https://developers.cloudflare.com/workers-ai) — run models at the edge with an OpenAI-compatible API.

#### Middle East and Persian platforms

- [ArvanCloud AIaaS](https://www.arvancloud.ir/fa/products/aiaas/api) — Iranian cloud platform with AI APIs for text, image, and speech models.
- [ParsPack AI](https://parspack.com) — Another Iranian cloud platform with AI APIs for text, image, and speech models.
- [Liara AI](https://liara.ir/products/ai/) — Iranian cloud platform with API access to GPT, Claude, Gemini, Llama, Qwen, and more.
- [GapGPT](https://gapgpt.ir/platform-v2) — Iranian AI gateway with hundreds of models behind OpenAI-style routes.
- [AvalAI](https://avalai.ir/) — Iranian unified AI API with hundreds of models and free sign-up credit.
- [Netarz (Gisoo)](https://netarz.ir) — Iranian AI gateway with hundreds of models behind OpenAI-style routes.
- [BoxAPI](https://boxapi.ir) — Iranian AI API gateway with a large public model catalogue.
- [Hibana Cloud](https://hibanacloud.ir) — Iranian AI platform serving models through the OpenAI API format.

#### Local and self-hosted servers

- [Ollama](https://ollama.com) — run open models on your own machine (`http://localhost:11434/v1`).
- [LM Studio](https://lmstudio.ai) — desktop app with a built-in local OpenAI-compatible server.
- [vLLM](https://docs.vllm.ai) — high-throughput, OpenAI-compatible serving on your own GPUs.
- [llama.cpp](https://github.com/ggml-org/llama.cpp) — lightweight local server (`llama-server`) with OpenAI-compatible endpoints.
- [Dify](https://dify.ai) — An open source platform for defining AI agents and knowledge base with OpenAI-compatible API.
- [AnythingLLM](https://anythingllm.com) — An open source platform for RAG core and knowledge base with OpenAI-compatible API.

And any other connector, gateway, or proxy that implements the OpenAI API format.

### Supported models

Because the plugin speaks the standard OpenAI API format, you can use the model families served by the platforms above, including (but not limited to):

#### Text generation and chat

- OpenAI GPT family — GPT-4o, GPT-5, GPT-6, and the o-series reasoning models (o3 and newer)
- Anthropic Claude family — Opus, Sonnet, and Haiku
- Google Gemini family — Flash and Pro models
- xAI Grok
- DeepSeek — chat and reasoning models (DeepSeek-V3, DeepSeek-R1, DeepSeek-V3.8, DeepSeek-V4, and newer)
- Meta Llama — Llama 3.1, Llama 3.3, Llama 4, and newer
- Mistral family — Mistral Large, Mixtral, Ministral, and Codestral for code
- Alibaba Qwen — Qwen2.5, Qwen3, Qwen3.5, Qwen3.6, Qwen3.8, Qwen4 and newer
- Moonshot Kimi
- Zhipu GLM
- Cohere Command
- Google Gemma and Microsoft Phi
- QwQ and other open reasoning models
- MiniMax
- MiMo
- Step-5
- and more...

#### Image generation

- DALL·E and gpt-image-1
- Stable Diffusion — SDXL, SD 3.5, and newer
- FLUX (FLUX.1)
- Nano Banana 2 and Nano Banana 3
- Z.ai Image
- MiniMax
- Qwen
- and more...

#### Text-to-speech

- OpenAI text-to-speech models (tts-1, gpt-4o-mini-tts)
- Open speech models served by local and third-party platforms
- Whisper
- and more...

#### Embeddings

- OpenAI text-embedding-3-small, text-embedding-3-large, and ada-002
- Open embedding models such as BGE, Nomic Embed, and mxbai-embed
- Ollama Embedding models
- and more...

If a model appears on your connector's `/models` list — or you know its exact model ID — you can use it with this plugin.

### Configuration

After activation, configure the plugin in either of these places:

1. **Settings > Connectors** — open the **OpenAI Compatible API** card and use the link below the **API Key** field (usually a blue link with the name of your website) on the card.
2. **Settings > OpenAI Compatible API** — the plugin's dedicated settings page with the same fields.

Enter:

1. **Base URL** — the base URL of your OpenAI-compatible API, usually including the version path. Examples:
   - `https://api.example.com/v1`
   - `http://localhost:11434/v1`
   - `api.example.com/v1` (treated as `https://api.example.com/v1`)
2. **API Key** — the key issued by your connector. Leave the field blank to keep the currently stored key.

Requests are sent to `{Base URL}/chat/completions`, `{Base URL}/models`, and the other standard OpenAI API paths beneath your base URL.

### Developer configuration

Prefer constants over the UI? Define the values in `wp-config.php`:

```php
define('OPENAI_COMPATIBLE_BASE_URL', 'https://api.example.com/v1');
define('OPENAI_COMPATIBLE_API_KEY', 'your-api-key');
```

Environment variables with the same names are supported as well.

Developers can override the resolved values with the `ai_connector_for_openai_compatible_base_url` and `ai_connector_for_openai_compatible_api_key` filters.

### Requirements

- PHP 7.4 or higher
- WordPress 7.0 or higher (includes the PHP AI Client in core)
- A base URL and API key for any OpenAI-compatible API

## Installation

1. Upload the plugin files to `/wp-content/plugins/ai-connector-for-openai-compatible-api/`
2. Activate the plugin through the **Plugins** menu in WordPress
3. Go to **Settings > Connectors** (or **Settings > OpenAI Compatible API**) and configure the Base URL and API Key
4. Start using your OpenAI-compatible connector anywhere the WordPress AI Client is available

## Frequently Asked Questions

### Which endpoints does the plugin use?

The plugin uses the standard OpenAI API paths beneath the configured base URL: `/chat/completions`, `/images/generations`, `/embeddings`, `/audio/speech`, and `/models` for model discovery. It does not use the OpenAI-only `/responses` endpoint, since many OpenAI-compatible APIs do not implement it.

### How are model capabilities determined?

OpenAI-compatible `/models` endpoints do not describe model capabilities, so the plugin infers capabilities from common model ID naming conventions. Embedding, image generation, and text-to-speech models are detected by name; unrecognized models are treated as text generation models. You can also request any model by its explicit ID, even if it is not returned by `/models`.

### Do I need to install the PHP AI Client separately?

No. WordPress 7.0 and later include the PHP AI Client in core. Install this plugin to add support for your OpenAI-compatible API to the built-in client.

### Does the plugin support web search?

No. Web search is connector-specific and is not part of the standard Chat Completions API, so the plugin does not advertise it.

### Is my API key visible on the settings page?

No. The stored API key is masked on the settings page. Leave the API key field blank to keep the currently stored key.

### Can I use a self-hosted or local model server?

Yes. Any server that implements the OpenAI API format works — including local runtimes and self-hosted inference stacks. For a local server, simply enter its address as the Base URL, for example `http://localhost:11434/v1`.

## Screenshots
1. After activating the plugin, a card appears under Settings > Connectors, and a dedicated settings page is added to the menu at Settings > OpenAI Compatible API.  

![After activating the plugin, a card appears under Settings > Connectors, and a dedicated settings page is added to the menu at Settings > OpenAI Compatible API](/assets/screenshot-1.jpg)  

2. On the plugin's configuration page, you can enter your Base URL and API Key and then hit "Save Settings". You can also define them in the wp-config.php file for more security.  

![On the plugin's configuration page, you can enter your Base URL and API Key and then hit "Save Settings". You can also define them in the wp-config.php file for more security](/assets/screenshot-2.jpg) 

3. You can connect to any platform with an OpenAI-compatible API key and the connector's Base URL. These platforms usually give you access to many AI models from many companies.

![You can connect to any platform with an OpenAI-compatible API key and the connector's Base URL. These platforms usually give you access to many AI models from many companies](/assets/screenshot-3.jpg) 

4. If your Base URL and API Key are correct and your hosting server can reach the Base URL, a green "Connected" status appears on the card under Settings > Connectors.

![If your Base URL and API Key are correct and your hosting server can reach the Base URL, a green "Connected" status appears on the card under Settings > Connectors](/assets/screenshot-4.jpg) 

## Changelog

### 1.2.0

- Resolved the WordPress.org Plugin Check findings (literal text domains and hook names, `wp_parse_url()`, input sanitization, and escaping annotations).
- The stored base URL from earlier versions is migrated to the new option automatically.

### 1.1.0

- Added a Base URL field to the OpenAI Compatible API card on the Settings > Connectors screen.
- Added field descriptions to the Connectors screen card.
- Base URL validation now accepts URLs without an explicit scheme by adding `https://`.
- Base URL entered on the Connectors screen is saved through the WordPress REST settings API.

### 1.0.0

- Initial release.
- Chat Completions text generation, image generation, embeddings, and text-to-speech support for OpenAI-compatible APIs.
- Configurable API key and base URL, with settings page, constants, environment variables, and filters.
