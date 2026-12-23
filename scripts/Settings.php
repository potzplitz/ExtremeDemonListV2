<?php

class Settings implements BaseScript {
    public function init() {
        MainController::addJavascript("settings/profilepictureupload.js");
        MainController::addJavascript("settings/mainpageorder.js");
        MainController::addJavascript("settings/token.js");
        MainController::setTitle("Settings");

        if(ROUTE == "/account/settings" && IS_LOGGED_IN && empty(INS)) {
            $this->show_settings();
        } else if(ROUTE == "/account/settings" && IS_LOGGED_IN && !empty(INS['username'])) {
            $this->update_userdata(INS);
        } else if(ROUTE == "/account/pfp" && IS_LOGGED_IN) {
            $this->update_pfp();
        } else if(ROUTE == "/account/settings" && IS_LOGGED_IN && !empty(INS['order_mainpage']) || !empty(INS['toggle_changelog'])) {
            $this->update_mainpage();
        } else if(ROUTE == "/api/account/gdtoken/request" && IS_LOGGED_IN) {
            $this->request_gd_token();
        } else if(ROUTE == "/api/account/gdtoken/validate" && IS_LOGGED_IN) {
            $this->check_token();
        } else if(ROUTE == "/api/account/gdtoken/link" && IS_LOGGED_IN) {
            $this->link_account();
        } else if(ROUTE == "/api/account/gdtoken/unlink" && IS_LOGGED_IN) {
            $this->unlink_account();
        } else {
            header("Location: " . URL_HTBASE);
        }
    }

    private function request_gd_token() {
        $DB = new Database();

        $query = "UPDATE gd_verification_codes set invalid = 1 where user_id = :user_id";
        $binds = [
            "user_id" => SESS_USERID
        ];
        $DB->query2($query, $binds);

        $token = $this->generate_token();

        $query = "INSERT into gd_verification_codes (user_id, code, created_at, expires, invalid) values (:user_id, :code, current_timestamp, current_timestamp + interval '59 minute', 0)";
        $binds = [
            "user_id" => SESS_USERID,
            "code" => $token,
        ];

        $DB->query2($query, $binds);

        echo_json([
            "token" => $token
        ]);

        return;
    }

    private function link_account() {
        $DB = new Database();

        $query = "UPDATE gd_account_link set linked = 1 where user_id = :user_id and linked = 0";
        $binds = [
            "user_id" => SESS_USERID
        ];
        $DB->query2($query, $binds);

        echo_json(["success" => $DB->rows > 0]);
    }

    private function unlink_account() {
        $DB = new Database();

        $query = "DELETE from gd_account_link where user_id = :user_id";
        $binds = [
            "user_id" => SESS_USERID
        ];
        $DB->query2($query, $binds);

        echo_json(["success" => true]);
    }

    private function update_mainpage() {
        $DB = new Database();

        $settings = $this->get_settings();

        $order = INS['order_mainpage'] ?? $settings['mainpage_order'] ?? json_encode(MAINPAGE_SECTIONS);

        $query = "UPDATE settings set mainpage_order = :mainpage_order, show_changelog = :changelog where user_id = :user_id";
        $binds = [
            "mainpage_order" => $order,
            "user_id" => SESS_USERID,
            "changelog" => (INS['toggle_changelog'] == "checked" ? "1" : 0)
        ];

        $DB->query2($query, $binds);

        $this->show_settings();
    }

    private function update_pfp() {
        $maxSize = 5 * 1024 * 1024; 
        $outSize = 512;

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->pfp_json(['error' => 'Method not allowed.'], 405);
        }

        $userId = SESS_USERID ?? null;
        $relPath = $userId ? $this->pfp_path($userId) : null;
        if (!$relPath) {
            $this->pfp_json(['error' => 'Not logged in.'], 401);
        }

        $pfp = $_FILES['pfp'] ?? null;
        if (!is_array($pfp) || $pfp['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($pfp['tmp_name'])) {
            $this->pfp_json(['error' => 'No valid file uploaded.'], 400);
        }

        if ($pfp['size'] > $maxSize) {
            $this->pfp_json(['error' => 'File is too large (max. 5 MB).'], 413);
        }

        $info = @getimagesize($pfp['tmp_name']);
        if ($info === false || !in_array($info[2], [IMAGETYPE_PNG, IMAGETYPE_JPEG, IMAGETYPE_WEBP], true)) {
            $this->pfp_json(['error' => 'Only PNG, JPG or WebP allowed.'], 415);
        }

        if ($info[0] > 4096 || $info[1] > 4096) {
            $this->pfp_json(['error' => 'Image is too large (max. 4096 px).'], 422);
        }

        $src = match ($info[2]) {
            IMAGETYPE_PNG  => @imagecreatefrompng($pfp['tmp_name']),
            IMAGETYPE_JPEG => @imagecreatefromjpeg($pfp['tmp_name']),
            IMAGETYPE_WEBP => @imagecreatefromwebp($pfp['tmp_name']),
        };
        if (!$src) {
            $this->pfp_json(['error' => 'Could not read the image.'], 422);
        }

        $w    = imagesx($src);
        $h    = imagesy($src);
        $side = min($w, $h);
        $size = min($outSize, $side);

        $dst = imagecreatetruecolor($size, $size);
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        imagefill($dst, 0, 0, imagecolorallocatealpha($dst, 0, 0, 0, 127));
        imagecopyresampled($dst, $src, 0, 0, intdiv($w - $side, 2), intdiv($h - $side, 2), $size, $size, $side, $side);

        $absPath = rtrim($_SERVER['DOCUMENT_ROOT'], '/') . '/' . $relPath;
        $dir = dirname($absPath);
        if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
            $this->pfp_json(['error' => 'Upload directory is not writable.'], 500);
        }

        $tmpPath = $absPath . '.tmp';
        if (!imagewebp($dst, $tmpPath, 85) || !rename($tmpPath, $absPath)) {
            @unlink($tmpPath);
            $this->pfp_json(['error' => 'Could not save the image.'], 500);
        }

        $this->pfp_json(['success' => true, 'path' => $relPath]);
    }

    private function pfp_path($userId) {
        $id = preg_replace('/[^A-Za-z0-9_-]/', '', (string) $userId);
        return $id === '' ? null : 'assets/profilepictures/' . $id . '.webp';
    }

    private function pfp_url($userId) {
        $relPath = $this->pfp_path($userId);
        $absPath = $relPath ? rtrim($_SERVER['DOCUMENT_ROOT'], '/') . '/' . $relPath : null;

        if (!$absPath || !is_file($absPath)) {
            return 'assets/profilepictures/default.png';
        }

        return $relPath . '?v=' . filemtime($absPath);
    }

    private function pfp_json(array $data, int $status = 200) {
        http_response_code($status);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }

    private function show_settings() {

        $DB = new Database();
        
        $user = $this->get_userdata();
        $settings = $this->get_settings();

        $order = json_decode($settings['mainpage_order'], true) ?? MAINPAGE_SECTIONS;

        $link = $this->get_link_state();

        $query = "SELECT linked from gd_account_link where user_id = :user_id";
        $binds = [
            "user_id" => SESS_USERID
        ];
        $DB->query2($query, $binds);

        $linked = ($DB->rows > 0 ? $DB->RSArray[0]['link'] : 0);

        $Template = new Template();
        $Template->load_template("settings/overview.php");
        $Template->load_hash([
            "USERNAME" => $user[0]['username'],
            "EMAIL" => $user[0]['email'],
            "PFP_URL" => URL_HTBASE . "api/profilepicture/" . SESS_USERID,
            "MAINPAGE_SECTIONS" => $this->render_mainpage_sections($order),
            "MAINPAGE_ORDER" => htmlspecialchars(json_encode($order), ENT_QUOTES),
            "CHECKED" => ($settings['show_changelog'] == 1 ? "checked" : ""),
            "GD_TOKEN" => $link['token'],
            "GD_STEP" => $link['step'],
        ]);
        $Template->compile_template();
        $Template->show_template();
    }

    private function get_link_state(): array {
        $DB = new Database();
        $binds = [
            "user_id" => SESS_USERID
        ];

        $query = "SELECT linked from gd_account_link where user_id = :user_id order by linked desc";
        $DB->query2($query, $binds);

        if($DB->rows > 0) {
            return ["step" => (int)$DB->RSArray[0]['linked'] === 1 ? 4 : 3, "token" => ""];
        }

        $query = "SELECT code from gd_verification_codes where user_id = :user_id and invalid = 0 and expires > current_timestamp order by created_at desc";
        $DB->query2($query, $binds);

        if($DB->rows > 0) {
            return ["step" => 2, "token" => $DB->RSArray[0]['code']];
        }

        return ["step" => 1, "token" => ""];
    }

    private function generate_token(): string {
        $prefix = "GDL";
        $timestamp = time();
        $random = bin2hex(random_bytes(4));

        return "{$prefix}-{$timestamp}-{$random}";
    }

    private function check_token() {

        $data = [
            "str" => INS['gd_username'],
            "secret" => "Wmfd2893gb7"
        ];

        $RobApi = new RobApi();
        $RobApi->set_rob_script("getGJUsers20.php");
        $RobApi->set_request_method(Methods::POST);
        $RobApi->set_keymap([
            1  => 'username',
            16 => 'account_id',
        ]);
        $RobApi->start_request($data);

        $account_id = json_decode($RobApi->parse_api_response(), true)['account_id'] ?? -1;

        $data = [
            "targetAccountID" => $account_id,
            "secret" => "Wmfd2893gb7"
        ];

        $RobApi->set_rob_script("getGJUserInfo20.php");
        $RobApi->set_keymap([
            61 => "token"
        ]);
        $RobApi->start_request($data);

        echo_json(["success" => $this->validate_token((json_decode($RobApi->parse_api_response(), true)['token'] ?? ""), $account_id)]);
    }

    private function validate_token(string $token, string $account_id) {
        
        $DB = new Database();

        $query = "SELECT * from gd_verification_codes where user_id = :user_id and expires > current_timestamp and invalid = 0 and code = :code order by created_at desc";
        $binds = [
            "user_id" => SESS_USERID,
            "code" => $token
        ];

        $DB->query2($query, $binds);

        if($DB->rows <= 0) {
            return false;
        }

        $exploded_token = explode("-", $token);

        if($exploded_token[0] != "GDL") {
            return false;
        }

        if($exploded_token[1] != strtotime($DB->RSArray[0]['created_at'])) {
            return false;
        }

        // invalidate used token
        $query = "UPDATE gd_verification_codes set invalid = 1 where code = :code and user_id = :user_id";
        $binds = [
            "code" => $token,
            "user_id" => SESS_USERID
        ];
        $DB->query2($query, $binds);

        // create unactivated account link
        $query = "INSERT into gd_account_link (user_id, gd_account_id, linked_at, linked) values (:user_id, :account_id, current_timestamp, 0)";
        $binds = [
            "user_id" => SESS_USERID,
            "account_id" => $account_id
        ];
        $DB->query2($query, $binds);

        // TODO insert in link tabelle mit linked = 0, diese einträge werden automatisch nach einer stunde nicht verbinden gelöscht. nachdem ein user auf link drückt, wird linked = 1 gesetzt

        return true;
    }

    private function get_settings() {
        $DB = new Database();

        $query = "SELECT * from settings where user_id = :user_id";
        $binds = [
            "user_id" => SESS_USERID
        ];
        $DB->query2($query, $binds);

        return $DB->RSArray[0];
    }

    private function render_mainpage_sections(array $order) {
        $Template = new Template();
        $Template->load_template("settings/mainpage_section.php");

        $rows = "";
        foreach ($order as $i => $key) {
            $Template->load_hash([
                "SECTION_KEY" => htmlspecialchars($key, ENT_QUOTES),
                "POSITION" => $i + 1,
                "SECTION_NAME" => htmlspecialchars(MAINPAGE_SECTIONS[$key], ENT_QUOTES)
            ]);
            $Template->compile_template();
            $rows .= $Template->get_output();
        }

        return $rows;
    }

    private function get_userdata() {
        $DB = new Database();

        $query = "SELECT * from users where user_id = :userid";
        $binds = [
            "userid" => SESS_USERID
        ];

        $DB->query2($query, $binds);
        return $DB->RSArray;
    }

    private function update_userdata($updateData) {
        $DB = new Database();

        $query = "UPDATE users set username = :username, email = :email where user_id = :userid";
        $binds = [
            "username" => $updateData['username'],
            "email" => $updateData['email'],
            "userid" => SESS_USERID
        ];

        $DB->query2($query, $binds);

        $message = "";

        if($DB->rows <= 0) {
            $message = "Nothing has changed!";
        } else {
            $message = "Successfully changed!";
        }

        header("Location: " . URL_HTBASE . "account/settings?message=" . $message);
    }
}