<?php

/**
 * Generates an HTML input field with a label.
 *
 * This function creates a styled input field wrapped in a div with the class 'input-container-1'.
 * The input field includes a floating label for better user experience.
 *
 * @param string $name   The name and id attribute of the input field.
 * @param string $label  The label text for the input field.
 * @param string $type   (Optional) The input type (e.g., text, email, date). Default is 'text'.
 */
function input_1($name, $label, $type = 'text', $add = '', $id = '', $value = '', $input_class = '')
{
    $input_id = $id === '' ? $name : $id;
    ?>
    <div class="input-container-1">
        <input type="<?= $type ?>" id="<?= $input_id ?>" name="<?= $name ?>" value="<?= $value ?>" class="<?= $input_class ?>" <?= $add ?> />
        <label for="<?= $name ?>"><?= $label ?></label>
    </div>
<?php } 
 function input_1l($name, $label, $type = 'text', $add = '', $id = '', $value = '', $icon = '', $div_class = '')
{
    $input_id = $id === '' ? $name : $id; ?>
    <div class="input-group <?= $div_class ?>">
        <input type="<?= $type ?>" id="<?= $input_id ?>" name="<?= $name ?>" value="<?= $value ?>" <?= $add ?> />
        <i class="<?= $icon ?>"></i>
        <label for="<?= $name ?>"><?= $label ?></label>
    </div>
<?php } 

function input_2($name, $label, $type = 'text', $add = '', $id = "", $value = "", $icon = '', $div_class = '', $div_id = '')
{
    $input_id = $id === '' ? $name : $id; ?>
    <div class="input-container-2 <?= $div_class ?>" id="<?= $div_id ?>">
        <label for="<?= $name ?>"><?= $label ?></label>
        <input type="<?= $type ?>" id="<?= $input_id ?>" name="<?= $name ?>" value="<?= $value ?>" <?= $add ?> />
    </div>
<?php } 

function input_2_s($name, $label, $type = 'text', $add = '', $id = "", $value = "", $icon = '', $div_class = '', $div_id = '')
{
    $input_id = $id === '' ? $name : $id; ?>
    <div class="input-container-2 <?= $div_class ?>" id="<?= $div_id ?>" style="margin: 0.1rem; padding:0;">
        <label for="<?= $name ?>"><?= $label ?></label>
        <input type="<?= $type ?>" id="<?= $input_id ?>" name="<?= $name ?>" value="<?= $value ?>" <?= $add ?> />
    </div>
<?php } 

function input_3($name, $label, $type = 'text', $add = '')
{ ?>
    <div class="input-container-3">
        <label for="<?= $name ?>"><?= $label ?></label>
        <input type="<?= $type ?>" id="<?= $name ?>" name="<?= $name ?>" <?= $add ?> />
    </div>
<?php } 

function input_4($name, $label, $type = 'text', $add = '', $id = '', $value = '')
{
    $input_id = $id === '' ? $name : $id;
    ?>
    <style>
        .input-container-4 input {
            border: 1px solid var(--primary);
            width: 100%;
            padding: 0.5rem;
        }
    </style>
    <div class="input-container-4">
        <label for="<?= $name ?>"><?= $label ?></label>
        <input type="<?= $type ?>" id="<?= $input_id ?>" name="<?= $name ?>" <?= $add ?> />
    </div>
<?php } 

function input_no_label($name, $label, $type = 'text', $add = '', $id = "", $value = "", $icon = '', $div_class = '')
{
    $input_id = $id === '' ? $name : $id; ?>
    <div class="input-container <?= $div_class ?>">
        <input type="<?= $type ?>" id="<?= $input_id ?>" name="<?= $name ?>" value="<?= $value ?>" <?= $add ?> />
    </div>
<?php } 
 function input_autocomplete($name, $label, $id, $id_input, $id_div, $placeholder, $type = 'text', $add = '')
{ ?>
    <div class="autocomplete input-container-1">
        <label class="label-1" for="<?= $id ?>" style="transform: translateY(-175%);"><?= $label ?></label>
        <input type="text" id="<?= $id ?>" placeholder="<?= $placeholder ?>" autocomplete="off">
        <input type="hidden" name="<?= $name ?>" id="<?= $id_input ?>">
        <div id="<?= $id_div ?>" class="autocomplete-items hidden"></div>
    </div>
<?php } 
 function input_autocomplete_with_add($name, $label, $id, $id_input, $id_div, $placeholder, $onclick, $type = 'text', $add = '')
{ ?>
    <div class="autocomplete">
        <div class="input-container-1">
            <label class="label-1" for="<?= $id ?>" style="transform: translateY(-175%);"><?= $label ?></label>
            <input type="text" id="<?= $id ?>" placeholder="<?= $placeholder ?>" autocomplete="off" <?= $add ?>>
        </div>
        <input type="hidden" name="<?= $name ?>" id="<?= $id_input ?>" <?= $add ?>>
        <div id="<?= $id_div ?>" class="autocomplete-items hidden"></div>
        <button type="button" onclick="<?= $onclick ?>">ADD NEW</button>
    </div>
<?php } 
 function input_autocomplete_with_add_4($name, $label, $id, $id_input, $id_div, $placeholder, $onclick, $type = 'text', $add = '')
{ ?>
    <div class="autocomplete">
        <div class="input-container-4">
            <label class="label-1" for="<?= $id ?>" style="transform: translateY(-175%);"><?= $label ?></label>
            <input type="text" id="<?= $id ?>" placeholder="<?= $placeholder ?>" autocomplete="off" <?= $add ?>>
        </div>
        <input type="hidden" name="<?= $name ?>" id="<?= $id_input ?>" <?= $add ?>>
        <div id="<?= $id_div ?>" class="autocomplete-items hidden"></div>
        <button type="button" onclick="<?= $onclick ?>">ADD NEW</button>
    </div>
<?php } 
 function submit_button($id, $label, $onclick = '', $type = 'button')
{ ?>
    <button type="<?= $type ?>" class="submit-button" id="<?= $id ?>" onclick="<?= $onclick ?>">
        <?= $label ?>
    </button>
<?php } 
 function cardContainer($link, $svg, $label)
{
    global $parent;

    ?>
    <a href="<?= $link ?>"><!--Card Container-->
        <div class="card-container">
            <div class="icon">
                <img src="<?= $parent ?>images/<?= $svg ?>.svg" alt="card-icon">
            </div>
            <div class="description">
                <?= $label ?>
            </div>
        </div>
    </a>
<?php } 

function textarea_1($name, $label, $type = 'text', $add = '', $id = '')
{
    $textarea_id = $id === '' ? $name : $id; ?>
    <div class="input-container-1">
        <textarea type="<?= $type ?>" id="<?= $textarea_id ?>" name="<?= $name ?>" <?= $add ?>></textarea>
        <label for="<?= $name ?>"><?= $label ?></label>
    </div>
<?php } 
 function textarea_4($name, $label, $add = '', $id = '', $value = '')
{
    $textarea_id = $id === '' ? $name : $id;
    ?>
    <style>
        .input-container-4 textarea {
            border: 1px solid var(--primary);
            width: 100%;
            padding: 0.5rem;
        }
    </style>
    <div class="input-container-4">
        <label for="<?= $name ?>"><?= $label ?></label>
        <textarea type="text" id="<?= $textarea_id ?>" name="<?= $name ?>" <?= $add ?>><?= $value ?></textarea>
    </div>
<?php } 

function select_1($name, $label, $options = [], $add = '', $onclick = [])
{ ?>
    <div class="select-container-1">
        <div class="select-title"><?= $label ?></div>
        <select name="<?= $name ?>" id="<?= $name ?>" <?= $add ?>>
            <?php
            $i = 0;
            foreach ($options as $value => $text) {
                $click = isset($onclick[$i]) ? 'onclick="' . $onclick[$i] . '"' : '';
                ?>
                <option <?= $click ?> value="<?= $value ?>"><?= $text ?></option>
                <?php
                $i++;
            }
            ?>
        </select>
    </div>
<?php } 
 function select_1_sameval($name, $label, $options = [], $add = '')
{ ?>
    <div class="select-container-1">
        <div class="select-title"><?= $label ?></div>
        <select name="<?= $name ?>" id="<?= $name ?>" <?= $add ?>>
            <?php foreach ($options as $value => $text) { ?>
                <option value="<?= $text ?>"><?= $text ?></option>
            <?php } ?>
        </select>
    </div>
<?php } 

function select_2($name, $label, $options = [], $add = '', $onclick = [])
{ ?>
    <div class="select-container-2">
        <div class="select-title"><?= $label ?></div>
        <select name="<?= $name ?>" id="<?= $name ?>" <?= $add ?>>
            <?php
            $i = 0;
            foreach ($options as $value => $text) {
                $click = isset($onclick[$i]) ? 'onclick="' . $onclick[$i] . '"' : '';
                ?>
                <option <?= $click ?> value="<?= $value ?>"><?= $text ?></option>
                <?php
                $i++;
            }
            ?>
        </select>
    </div>
<?php } 
 function select_2_sameval($name, $label, $options = [], $add = '')
{ ?>
    <div class="select-container-2">
        <div class="select-title"><?= $label ?></div>
        <select name="<?= $name ?>" id="<?= $name ?>" <?= $add ?>>
            <?php foreach ($options as $value => $text) { ?>
                <option value="<?= $text ?>"><?= $text ?></option>
            <?php } ?>
        </select>
    </div>
<?php } 
 function select_4_sameval($name, $label, $options = [], $add = '', $option_id = 0)
{ ?>
    <div class="select-container-4">
        <div class="select-title"><?= $label ?></div>
        <select name="<?= $name ?>" id="<?= $name ?>" <?= $add ?>>
            <?php foreach ($options as $value => $text) { ?>
                <option value="<?= $text ?>" id="<?= $option_id === 1 ? $text : ''; ?>"><?= $text ?></option>
            <?php } ?>
        </select>
    </div>
<?php } 
 function select_with_add_button($name, $label, $select_id = '', $onclick = '', $options = [], $option_id = 0)
{ ?>
    <div class="select-container-4">
        <div class="select-title"><?= $label ?></div>
        <div class="grid cols-p8-p2 select-no-label">
            <select id="<?= $select_id ?>">
                <?php foreach ($options as $value => $text) { ?>
                    <option value="<?= $text ?>" id="<?= $option_id === 1 ? $text : ''; ?>"><?= $text ?></option>
                <?php } ?>
            </select>
            <button onclick="<?= $onclick ?>" class="add-button" type="button"><i class='bx bx-plus'></i></button>
        </div>
    </div>
<?php } 
 function select_with_add_button_s_2($name, $label, $select_id = '', $onclick = '')
{ ?>
    <div class="select-container-2" style="margin: 0.1rem; padding:0;">
        <div class="select-title"><?= $label ?></div>
        <div class="grid cols-p8-p2 select-no-label">
            <select id="<?= $select_id ?>" style="padding: 0.1rem 0.25rem;"></select>
            <button onclick="<?= $onclick ?>" class="add-button" type="button"><i class='bx bx-plus'></i></button>
        </div>
    </div>
<?php } 
 function select_no_label_with_add_button($name, $select_id = '', $onclick = '', $button_id = '')
{ ?>
    <div class="grid cols-p9-p1 select-no-label">
        <select id="<?= $select_id ?>" name="<?= $name ?>"></select>
        <button onclick="<?= $onclick ?>" class="add-button" id="<?= $button_id ?>" type="button"><i
                class='bx bx-plus'></i></button>
    </div>
<?php } 
 function checkbox_1($name, $label, $add = '', $id = '')
{
    $input_id = $id === '' ? $name : $id;
    ?>
    <span>
        <input type="checkbox" id="<?= $input_id ?>" name="<?= $name ?>" style="margin-right: 5px;" <?= $add ?>>
        <label for="<?= $input_id ?>" style="font-size: 15px; cursor: pointer;">
            <?= $label ?>
        </label>
    </span>
<?php } 
 function alert_error($msg)
{ ?>
    <div class="alert" id="alertBox">
        <span class="closebtn" onclick="this.parentElement.style.display='none';">&times;</span>
        <?= $msg ?>
    </div>
<?php } 
 function alet_success($msg, $id)
{ ?>
    <div class="alert" id="<?= $id ?>">
        <span class="closebtn" onclick="this.parentElement.style.display='none';">&times;</span>
        <?= $msg ?>
    </div>
<?php } 

function canAccess(array $allowedRoles): bool
{
    if (!isset($_SESSION['role'])) {
        return false; // No role in session, deny access
    }

    $userRole = strtolower(trim($_SESSION['role'])); // Normalize case and spaces
    $normalizedRoles = array_map('strtolower', $allowedRoles); // Normalize allowed roles

    return in_array($userRole, $normalizedRoles);
}

 function double_left_arrow()
{ ?>
    <svg xmlns="http://www.w3.org/2000/svg" height="16" viewBox="0 0 24 24" width="16">
        <path d="M18.41 16.59 13.83 12l4.58-4.59L16 6l-6 6 6 6zM6 6h2v12H6z" />
    </svg>
<?php } 
 function left_arrow()
{ ?>
    <svg xmlns="http://www.w3.org/2000/svg" height="16" viewBox="0 0 24 24" width="16">
        <path d="M15.41 16.59 10.83 12l4.58-4.59L14 6l-6 6 6 6z" />
    </svg>
<?php } 
 function right_arrow()
{ ?>
    <svg xmlns="http://www.w3.org/2000/svg" height="16" viewBox="0 0 24 24" width="16">
        <path d="M8.59 16.59 13.17 12 8.59 7.41 10 6l6 6-6 6z" />
    </svg>
<?php } 
 function double_right_arrow()
{ ?>
    <svg xmlns="http://www.w3.org/2000/svg" height="16" viewBox="0 0 24 24" width="16">
        <path d="M10 6 8.59 7.41 13.17 12l-4.58 4.59L10 18l6-6zM16 6h2v12h-2z" />
    </svg>
<?php } 
 function loading($id = 'loading-spinner', $label = 'Loading... Please wait')
{ ?>
    <div id="<?= $id ?>" style="text-align:center; margin-top:10px; display: none;">
        <div class="spinner"></div>
        <p><?= $label ?></p>
    </div>
<?php } 

function acc_no($redirectPath = 'signin.php')
{
    if (!isset($_SESSION['business_info']['acc_no']) || empty($_SESSION['business_info']['acc_no'])) {
        // Destroy session
        session_unset();
        session_destroy();

        // Redirect with flexible path
        header("Location: $redirectPath");
        exit();
    }

    // Return acc_no if valid
    return $_SESSION['business_info']['acc_no'];
}

function getUsername($redirectPath = 'signin.php')
{
    if (!isset($_SESSION['username']) || empty($_SESSION['username'])) {
        // Destroy session
        session_unset();
        session_destroy();

        // Redirect with flexible path
        header("Location: $redirectPath");
        exit();
    }

    // Return acc_no if valid
    return $_SESSION['username'];
}

function color_block($color)
{
    echo "<div class='color-block' style='background: #$color ;'></div>";
}

function dashboard_stat($id, $title, $classes ='')
{ ?>
    <div class="stats-content <?= $classes ?>">
        <div class="number" id="<?= $id ?>">
        </div>
        <div class="title txt-ctr">
            <?= $title ?>
        </div>
    </div>
<?php } 

/**
 * Retrieve the current session's branch and user ID.
 * 
 * @return array [branch_id, user_id]
 * @throws Exception if branch_id is missing or invalid
 */
function getSessionBranchAndUser(): array
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    $branchId = isset($_SESSION['acc_no']) ? (int)$_SESSION['acc_no'] : 0;
    if ($branchId <= 0) {
        throw new Exception('Branch not found in session (acc_no).');
    }

    $userId = isset($_SESSION['user_id_crm']) 
        ? (int)$_SESSION['user_id_crm'] 
        : (isset($_SESSION['id']) ? (int)$_SESSION['id'] : 0);

    return [
        'branch_id' => $branchId,
        'user_id' => $userId
    ];
}

/**
 * Safely loads key-value pairs from .env into $_ENV and putenv()
 * without relying on parse_ini_file which breaks on comments or unquoted symbols.
 *
 * @return array
 */
function load_system_env(): array
{
    static $loaded = null;
    if ($loaded !== null) {
        return $loaded;
    }

    $loaded = [];
    $envPath = __DIR__ . '/../.env';
    if (!is_file($envPath)) {
        return $loaded;
    }

    // Try vendor phpdotenv if available
    if (class_exists('Dotenv\Dotenv')) {
        try {
            $dotenv = Dotenv\Dotenv::createImmutable(dirname($envPath));
            $dotenv->safeLoad();
        } catch (\Throwable $ignored) {
        }
    }

    $lines = @file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines) {
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#' || $line[0] === ';') {
                continue;
            }
            if (strpos($line, '=') !== false) {
                [$k, $v] = explode('=', $line, 2);
                $k = trim($k);
                $v = trim($v);
                if ((str_starts_with($v, '"') && str_ends_with($v, '"')) ||
                    (str_starts_with($v, "'") && str_ends_with($v, "'"))) {
                    $v = substr($v, 1, -1);
                }
                $loaded[$k] = $v;
                if (!isset($_ENV[$k]) || $_ENV[$k] === '') {
                    $_ENV[$k] = $v;
                }
                putenv("{$k}={$v}");
            }
        }
    }

    return $loaded;
}

/**
 * Retrieves the company and deployment branding details.
 * Reads COMPANY_NAME, COMPANY_TAGLINE, PARTNER_COMPANIES from .env with fallback.
 *
 * @return array
 */
function get_system_branding(): array
{
    static $branding = null;
    if ($branding !== null) {
        return $branding;
    }

    load_system_env();

    $company = trim((string)($_ENV['COMPANY_NAME'] ?? getenv('COMPANY_NAME') ?: ''));
    if ($company === '' && !empty($_SESSION['business_info']['name'])) {
        $company = trim((string)$_SESSION['business_info']['name']);
    }
    if ($company === '') {
        $company = 'Lintech';
    }

    $tagline = trim((string)($_ENV['COMPANY_TAGLINE'] ?? getenv('COMPANY_TAGLINE') ?: 'Workforce & Shift Attendance'));
    $companyUrl = trim((string)($_ENV['COMPANY_URL'] ?? getenv('COMPANY_URL') ?: ''));
    if ($companyUrl === '') {
        $cLower = strtolower($company);
        if (str_contains($cLower, 'fis')) {
            $companyUrl = 'https://www.fis-ea.com/';
        } elseif (str_contains($cLower, 'lintech')) {
            $companyUrl = 'https://lintech.pro';
        } elseif (str_contains($cLower, 'usintellix')) {
            $companyUrl = 'https://usintellix.com';
        }
    }

    $branding = [
        'system_name'  => 'WorkSync',
        'company_name' => $company,
        'company_url'  => $companyUrl,
        'tagline'      => $tagline,
    ];

    return $branding;
}

/**
 * Returns the company name currently using this WorkSync deployment.
 *
 * @return string
 */
function get_system_company_name(): string
{
    return get_system_branding()['company_name'];
}

/**
 * Returns the website URL of the company currently using this WorkSync deployment.
 *
 * @return string
 */
function get_system_company_url(): string
{
    return get_system_branding()['company_url'] ?? '';
}

/**
 * Resolves allowed roles for the Edit Attendance feature from .env.
 *
 * Supported .env keys:
 *   - EDIT_ATTENDANCE_ROLES            (for Edit My Attendance: pages/edit_attendance.php)
 *   - EDIT_EMPLOYEE_ATTENDANCE_ROLES   (for Edit Employee's Attendance: pages/edit_employee_attendance.php)
 *
 * Fallback behavior:
 *   - If EDIT_EMPLOYEE_ATTENDANCE_ROLES is missing/empty, falls back to EDIT_ATTENDANCE_ROLES.
 *   - If neither variable is set (or empty), returns ['*'] so all logged-in roles remain allowed
 *     and the system continues working seamlessly without requiring the .env keys.
 *   - Special values: '*' or 'all' (allow any logged-in role), 'none' or 'off' (deny all).
 *
 * @param string $scope 'self' or 'all'
 * @return array<int, string>
 */
function get_edit_attendance_allowed_roles(string $scope = 'self'): array
{
    load_system_env();

    $readEnv = static function (string $key): string {
        $val = $_ENV[$key] ?? getenv($key);
        if ($val === false || $val === null) {
            return '';
        }
        return trim((string)$val);
    };

    $raw = '';
    if (strtolower(trim($scope)) === 'all') {
        $raw = $readEnv('EDIT_EMPLOYEE_ATTENDANCE_ROLES');
        if ($raw === '') {
            $raw = $readEnv('EDIT_ATTENDANCE_ROLES');
        }
    } else {
        $raw = $readEnv('EDIT_ATTENDANCE_ROLES');
    }

    // Backward-compatible default when .env variable is absent or blank
    if ($raw === '') {
        return ['*'];
    }

    $lower = strtolower($raw);
    if ($lower === '*' || $lower === 'all') {
        return ['*'];
    }
    if ($lower === 'none' || $lower === 'off') {
        return [];
    }

    $parts = preg_split('/\s*,\s*/', $lower, -1, PREG_SPLIT_NO_EMPTY);
    if (!is_array($parts) || count($parts) === 0) {
        return ['*'];
    }

    return array_values(array_unique(array_map('trim', $parts)));
}

/**
 * Checks whether the given (or current session) role can access Edit Attendance.
 *
 * @param string      $scope    'self' (own attendance) or 'all' (employee attendance)
 * @param string|null $userRole Optional role override; defaults to $_SESSION['role']
 * @return bool
 */
function can_access_edit_attendance(string $scope = 'self', ?string $userRole = null): bool
{
    $allowed = get_edit_attendance_allowed_roles($scope);
    if (in_array('*', $allowed, true)) {
        return true;
    }
    if (empty($allowed)) {
        return false;
    }

    $role = strtolower(trim((string)($userRole ?? ($_SESSION['role'] ?? ''))));
    if ($role === '') {
        return false;
    }

    return in_array($role, $allowed, true);
}

/**
 * Resolves allowed roles for the DTR Generator module from .env.
 *
 * Supported .env keys:
 *   - DTR_GENERATOR_ROLES (primary)
 *   - DTR_ROLES           (optional fallback alias)
 *
 * Fallback behavior:
 *   - If neither variable is set (or left blank), defaults to ['superadmin', 'admin']
 *     so the system continues working seamlessly even without the .env entry.
 *   - Special values: '*' or 'all' (allow any logged-in role), 'none' or 'off' (deny all).
 *
 * @return array<int, string>
 */
function get_dtr_generator_allowed_roles(): array
{
    load_system_env();

    $readEnv = static function (string $key): string {
        $val = $_ENV[$key] ?? getenv($key);
        if ($val === false || $val === null) {
            return '';
        }
        return trim((string)$val);
    };

    $raw = $readEnv('DTR_GENERATOR_ROLES');
    if ($raw === '') {
        $raw = $readEnv('DTR_ROLES');
    }

    // Safe default when .env variable is absent or blank
    if ($raw === '') {
        return ['superadmin', 'admin'];
    }

    $lower = strtolower($raw);
    if ($lower === '*' || $lower === 'all') {
        return ['*'];
    }
    if ($lower === 'none' || $lower === 'off') {
        return [];
    }

    $parts = preg_split('/\s*,\s*/', $lower, -1, PREG_SPLIT_NO_EMPTY);
    if (!is_array($parts) || count($parts) === 0) {
        return ['superadmin', 'admin'];
    }

    return array_values(array_unique(array_map('trim', $parts)));
}

/**
 * Checks whether the given (or current session) role can access DTR Generator.
 *
 * @param string|null $userRole Optional role override; defaults to $_SESSION['role']
 * @return bool
 */
function can_access_dtr_generator(?string $userRole = null): bool
{
    $allowed = get_dtr_generator_allowed_roles();
    if (in_array('*', $allowed, true)) {
        return true;
    }
    if (empty($allowed)) {
        return false;
    }

    $role = strtolower(trim((string)($userRole ?? ($_SESSION['role'] ?? ''))));
    if ($role === '') {
        return false;
    }

    return in_array($role, $allowed, true);
}

/**
 * Validates and saves an uploaded user avatar image into uploads/users/avatars/.
 * Returns the relative web path (e.g. "uploads/users/avatars/20261203_142000_a1b2c3d4.jpg"),
 * or empty string if no file was uploaded.
 *
 * @param array $file Entry from $_FILES
 * @return string
 * @throws Exception on validation or filesystem error
 */
function handle_user_avatar_upload(array $file): string
{
    $err = (int)($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($err === UPLOAD_ERR_NO_FILE) {
        return '';
    }
    if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE) {
        throw new Exception('Image is too large. Maximum allowed size is 5 MB.');
    }
    if ($err !== UPLOAD_ERR_OK) {
        throw new Exception('Image upload failed (error code ' . $err . '). Please try again.');
    }

    $tmpName = (string)($file['tmp_name'] ?? '');
    if ($tmpName === '' || !is_uploaded_file($tmpName)) {
        throw new Exception('Invalid uploaded image file.');
    }

    $maxBytes = 5 * 1024 * 1024; // 5 MB
    $size = (int)($file['size'] ?? 0);
    if ($size <= 0 || $size > $maxBytes) {
        throw new Exception('Image must be between 1 byte and 5 MB.');
    }

    $mime = '';
    if (function_exists('finfo_open')) {
        $finfo = @finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo) {
            $detected = @finfo_file($finfo, $tmpName);
            if (is_string($detected)) {
                $mime = strtolower(trim($detected));
            }
            @finfo_close($finfo);
        }
    }
    if ($mime === '' && function_exists('getimagesize')) {
        $info = @getimagesize($tmpName);
        if (is_array($info) && !empty($info['mime'])) {
            $mime = strtolower(trim((string)$info['mime']));
        }
    }

    $allowedMap = [
        'image/jpeg' => 'jpg',
        'image/jpg'  => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
        'image/gif'  => 'gif',
    ];
    if (!isset($allowedMap[$mime])) {
        throw new Exception('Unsupported image format. Please upload a JPG, PNG, WEBP, or GIF image.');
    }

    $ext = $allowedMap[$mime];
    $uploadDir = __DIR__ . '/../uploads/users/avatars';
    if (!is_dir($uploadDir) && !@mkdir($uploadDir, 0775, true)) {
        throw new Exception('Could not create avatar upload directory on server.');
    }

    $filename = date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    $destAbs  = $uploadDir . '/' . $filename;

    if (!@move_uploaded_file($tmpName, $destAbs)) {
        throw new Exception('Failed to save uploaded image to server.');
    }

    return 'uploads/users/avatars/' . $filename;
}

/**
 * Safely deletes an old uploaded avatar inside uploads/users/avatars/.
 */
function delete_user_avatar_file(?string $relativePath): void
{
    $rel = ltrim(str_replace('\\', '/', trim((string)$relativePath)), '/');
    if ($rel === '' || !str_starts_with($rel, 'uploads/users/avatars/')) {
        return;
    }
    $base = basename($rel);
    if ($base === '' || $base === '.' || $base === '..') {
        return;
    }
    $abs = __DIR__ . '/../uploads/users/avatars/' . $base;
    if (is_file($abs)) {
        @unlink($abs);
    }
}

/**
 * Normalizes a stored user image path into a usable URL relative to $parentPrefix.
 */
function resolve_user_avatar_url(?string $imagePath, string $parentPrefix = '../'): string
{
    $img = trim((string)$imagePath);
    if ($img === '') {
        return $parentPrefix . 'images/user.png';
    }
    if (preg_match('#^(https?://|data:|/)#i', $img)) {
        return $img;
    }
    return $parentPrefix . ltrim($img, '/');
}
