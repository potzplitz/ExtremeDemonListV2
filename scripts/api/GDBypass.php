<?php

class GDBypass implements BaseScript {
    public function init() {
        // umweg über einen anderen server um robtop block zu umgehen
        header('Content-Type: text/plain; charset=utf-8');

        // Ohne SERVER=dev würde RobApi wieder diesen Endpoint aufrufen, also eine Endlosschleife.
        if (getenv("SERVER") !== "dev") {
            $this->fail(500, 'SERVER ist auf diesem Server nicht auf "dev" gesetzt');
        }

        $token = getenv("GDBYPASS_TOKEN");
        if (!$token) {
            $this->fail(500, 'GDBYPASS_TOKEN ist auf diesem Server nicht gesetzt');
        }
        if (!hash_equals($token, $_SERVER['HTTP_X_BYPASS_TOKEN'] ?? '')) {
            $this->fail(403, 'Falscher oder fehlender Token');
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->fail(405, 'Nur POST');
        }

        // Nur Skripte unter /database/, z. B. getGJLevels21.php oder accounts/loginGJAccount.php
        $script = $_POST['script'] ?? '';
        if (!is_string($script) || !preg_match('~^(?:\w+/)*\w+\.php$~D', $script)) {
            $this->fail(400, 'Ungültiges Skript');
        }

        $data = $_POST['data'] ?? [];
        if (!is_array($data)) {
            $this->fail(400, 'Ungültige Daten');
        }

        $api = new RobApi();
        $api->set_rob_script($script);
        $api->set_request_method(($_POST['method'] ?? '') === 'GET' ? Methods::GET : Methods::POST);

        echo $api->start_request($data);
        exit; // damit nach der Antwort von RobTop nichts mehr angehängt wird
    }

    private function fail(int $status, string $message): never {
        http_response_code($status);
        exit($message);
    }
}
