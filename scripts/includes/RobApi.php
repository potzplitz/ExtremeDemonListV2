<?php

enum Methods {
    case GET;
    case POST;
}
class RobApi {
    // RobTop sperrt das Hetzner-Netz. Alles außer dem dev-Server fragt deshalb über diesen Endpoint an.
    private const BYPASS_URL = 'https://dev.potzplitz.de/api/gdbypass';

    private Methods $method;
    private $script = "";
    private $keyMap = [];
    private $response = "";

    public function start_request(array $data) {

        $url = 'https://www.boomlings.com/database/' . $this->script;
        $method = $this->method;
        $headers = [];

        $bypass = getenv("SERVER") != "dev";
        if ($bypass) {
            $data = [
                'script' => $this->script,
                'method' => $method->name,
                'data' => $data,
            ];
            $url = self::BYPASS_URL;
            $method = Methods::POST;
            $headers[] = 'X-Bypass-Token: ' . getenv("GDBYPASS_TOKEN");
        }

        $ch = curl_init($url);

        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method->name);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
        // Der Umweg wartet etwas länger, damit ein Timeout bei RobTop noch als Antwort ankommt.
        curl_setopt($ch, CURLOPT_TIMEOUT, $bypass ? 20 : 15);

        if ($method === Methods::POST) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
            $headers[] = 'Content-Type: application/x-www-form-urlencoded';
        } elseif ($method === Methods::GET) {
            curl_setopt($ch, CURLOPT_URL, $url . '?' . http_build_query($data));
        }
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

        $response = curl_exec($ch);

        if (curl_errno($ch)) {
            $response = 'cURL-Fehler: ' . curl_error($ch);
        } elseif ($bypass && ($status = curl_getinfo($ch, CURLINFO_RESPONSE_CODE)) !== 200) {
            // Der Endpoint antwortet immer mit 200, wenn er die Anfrage an RobTop weitergegeben hat.
            $response = 'Bypass-Fehler: HTTP ' . $status;
        }

        curl_close($ch);
        $this->response = $response;

        return $response;
    }

    public function set_rob_script($script) {
        $this->script = $script;
    }

    public function set_keymap(array $keyMap) {
        $this->keyMap = $keyMap;
    }

    public function set_request_method(Methods $method) {
        $this->method = $method;
    }

    public function parse_api_response():string {
        $parts = explode('#', $this->response);
        $main = $parts[0];
        $segments = explode(':', $main);

        $data = [];
        for ($i = 0; $i < count($segments) - 1; $i += 2) {
            $key = trim($segments[$i]);
            $value = isset($segments[$i + 1]) ? trim($segments[$i + 1]) : '';
            if ($key !== '') {
                $data[$key] = $value;
            }
        }

        $named = [];
        foreach ($data as $k => $v) {
            $named[$this->keyMap[$k] ?? "unknown_$k"] = $v;
        }

        if (!empty($named['description_base64'])) {
            $named['description'] = @utf8_decode(base64_decode($named['description_base64']));
        }

        return json_encode($named, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    }

    public function parse_to_array(): array {
        $parts = explode('#', $this->response);
        $main = $parts[0];
        $segments = explode(':', $main);

        $data = [];
        for ($i = 0; $i < count($segments) - 1; $i += 2) {
            $key = trim($segments[$i]);
            $value = isset($segments[$i + 1]) ? trim($segments[$i + 1]) : '';
            if ($key !== '') {
                $data[$key] = $value;
            }
        }

        $named = [];
        foreach ($data as $k => $v) {
            $named[$this->keyMap[$k] ?? "unknown_$k"] = $v;
        }

        if (!empty($named['description_base64'])) {
            $named['description'] = @utf8_decode(base64_decode($named['description_base64']));
        }
        return $named;
    }
}
