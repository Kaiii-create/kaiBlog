# Finance AI IM Service

## Files

- `server.php`: Workerman websocket entry.
- `bootstrap.php`: ThinkPHP bootstrap for CLI worker.
- `src/ChatRepository.php`: conversation and message persistence.
- `src/FinanceSummaryService.php`: bookkeeping summary builder.
- `src/QwenClient.php`: Qwen stream client.

## Required config values

These values can be stored in the `sp_config` table or provided as environment variables:

- `im_ws_url`: websocket url returned to the mini program, for example `wss://example.com:2346?ws_token=...`
- `im_ws_listen`: local listen address, default `websocket://0.0.0.0:2346`
- `qwen_api_key`: DashScope API key
- `qwen_model`: optional, default `qwen-plus`
- `qwen_base_url`: optional, default `https://dashscope.aliyuncs.com/compatible-mode/v1/chat/completions`

## Install

Run under the backend root:

```bash
composer require workerman/workerman
```

## Start

```bash
php im/server.php start -d
```

## Stop

```bash
php im/server.php stop
```

## Restart

```bash
php im/server.php restart
```
