<?php

class QwenClient
{
    public function isReady()
    {
        return !empty($this->getApiKey());
    }

    public function getCurrentModel()
    {
        return $this->getConfig('qwen_model', 'qwen-plus');
    }

    public function getCurrentBaseUrl()
    {
        return rtrim($this->getConfig('qwen_base_url', 'https://dashscope.aliyuncs.com/compatible-mode/v1/chat/completions'), '/');
    }

    public function getApiKey()
    {
        return $this->getConfig('qwen_api_key');
    }

    public function streamChat($messages, callable $onChunk, callable $onFinish = null)
    {
        $apiKey = $this->getApiKey();
        $model = $this->getCurrentModel();
        $baseUrl = $this->getCurrentBaseUrl();

        if (!$this->isReady()) {
            throw new \Exception('qwen_api_key is empty');
        }

        $payload = array(
            'model' => $model,
            'stream' => true,
            'messages' => $messages,
        );

        $buffer = '';
        $fullContent = '';
        $fullReasoning = '';
        $usage = 0;
        $curl = curl_init($baseUrl);

        curl_setopt($curl, CURLOPT_POST, true);
        curl_setopt($curl, CURLOPT_HTTPHEADER, array(
            'Content-Type: application/json',
            'Authorization: Bearer ' . $apiKey,
        ));
        curl_setopt($curl, CURLOPT_POSTFIELDS, json_encode($payload, JSON_UNESCAPED_UNICODE));
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, false);
        curl_setopt($curl, CURLOPT_HEADER, false);
        curl_setopt($curl, CURLOPT_TIMEOUT, 0);
        curl_setopt($curl, CURLOPT_CONNECTTIMEOUT, 20);
        curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, false);
        curl_setopt($curl, CURLOPT_WRITEFUNCTION, function ($curlHandle, $data) use (&$buffer, &$fullContent, &$fullReasoning, &$usage, $onChunk) {
            $buffer .= $data;
            while (($pos = strpos($buffer, "\n")) !== false) {
                $line = trim(substr($buffer, 0, $pos));
                $buffer = substr($buffer, $pos + 1);
                if ($line === '' || strpos($line, 'data:') !== 0) {
                    continue;
                }

                $payloadLine = trim(substr($line, 5));
                if ($payloadLine === '[DONE]') {
                    continue;
                }

                $json = json_decode($payloadLine, true);
                if (!is_array($json)) {
                    continue;
                }

                if (!empty($json['usage']['total_tokens'])) {
                    $usage = intval($json['usage']['total_tokens']);
                }

                if (!empty($json['choices'][0]['delta']['reasoning_content'])) {
                    $chunk = $json['choices'][0]['delta']['reasoning_content'];
                    $fullReasoning .= $chunk;
                    call_user_func($onChunk, $chunk, $fullContent, array(
                        'type' => 'reasoning',
                        'full_reasoning' => $fullReasoning,
                    ));
                } elseif (!empty($json['choices'][0]['message']['reasoning_content'])) {
                    $chunk = $json['choices'][0]['message']['reasoning_content'];
                    $fullReasoning .= $chunk;
                    call_user_func($onChunk, $chunk, $fullContent, array(
                        'type' => 'reasoning',
                        'full_reasoning' => $fullReasoning,
                    ));
                } elseif (!empty($json['choices'][0]['delta']['content'])) {
                    $chunk = $json['choices'][0]['delta']['content'];
                    $fullContent .= $chunk;
                    call_user_func($onChunk, $chunk, $fullContent, array(
                        'type' => 'content',
                        'full_reasoning' => $fullReasoning,
                    ));
                } elseif (!empty($json['choices'][0]['message']['content'])) {
                    $chunk = $json['choices'][0]['message']['content'];
                    $fullContent .= $chunk;
                    call_user_func($onChunk, $chunk, $fullContent, array(
                        'type' => 'content',
                        'full_reasoning' => $fullReasoning,
                    ));
                }
            }

            return strlen($data);
        });

        curl_exec($curl);
        $error = curl_error($curl);
        $errno = curl_errno($curl);
        $httpCode = intval(curl_getinfo($curl, CURLINFO_HTTP_CODE));
        curl_close($curl);

        if ($errno) {
            throw new \Exception('qwen request failed: ' . $error);
        }

        if ($httpCode >= 400) {
            throw new \Exception('qwen request http error: ' . $httpCode);
        }

        if ($onFinish) {
            call_user_func($onFinish, $fullContent, $usage);
        }

        return array(
            'content' => $fullContent,
            'reasoning' => $fullReasoning,
            'usage' => $usage,
        );
    }

    protected function getConfig($name, $default = '')
    {
        $value = '';
        if (function_exists('get_config_value')) {
            try {
                $value = get_config_value($name);
            } catch (\Throwable $e) {
                if (class_exists('\\think\\Db')) {
                    \think\Db::clear();
                }
                try {
                    $value = get_config_value($name);
                } catch (\Throwable $retryException) {
                    $value = '';
                }
            }
        }
        if ($value === '' || $value === null) {
            $envName = strtoupper($name);
            $envValue = getenv($envName);
            if ($envValue !== false) {
                $value = $envValue;
            }
        }

        return $value === '' || $value === null ? $default : $value;
    }
}
