<?php
header('Content-Type: application/json');

// Ustawienia
$jsonFile = 'songs.json';
$hardcodedLogin = 'admin';
$hardcodedPassword = 'password123';

// Weryfikacja JWT
function generateJWT($username) {
    $header = base64_encode(json_encode(['alg' => 'HS256', 'typ' => 'JWT']));
    $payload = base64_encode(json_encode(['username' => $username, 'exp' => time() + 3600]));
    $signature = hash_hmac('sha256', "$header.$payload", 'tajny_klucz_jwt', true);
    $signature = base64_encode($signature);
    return "$header.$payload.$signature";
}

function validateJWT($jwt) {
    list($header, $payload, $signature) = explode('.', $jwt);
    $expectedSignature = hash_hmac('sha256', "$header.$payload", 'tajny_klucz_jwt', true);
    $expectedSignature = base64_encode($expectedSignature);
    return ($signature === $expectedSignature);
}

// Sprawdzenie, czy request jest autoryzowany
function isAuthenticated() {
    $headers = getallheaders();
    if (!isset($headers['Authorization'])) {
        return false;
    }
    $authHeader = $headers['Authorization'];
    if (strpos($authHeader, 'Bearer ') === 0) {
        $token = substr($authHeader, 7);
        return validateJWT($token);
    }
    return false;
}

// Odczyt danych z pliku JSON
function getJsonData($file) {
    if (!file_exists($file)) {
        return [];
    }
    $content = file_get_contents($file);
    return json_decode($content, true);
}

// Zapis danych do pliku JSON
function saveJsonData($file, $data) {
    $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    return file_put_contents($file, $json) !== false;
}

// Logika routingu
$requestUri = trim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/');
$parts = explode('/', $requestUri);
$data = getJsonData($jsonFile);

// Endpoint 1: /api/login (zawsze bez autoryzacji)
if ($requestUri === 'api/login' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    $username = $input['username'] ?? '';
    $password = $input['password'] ?? '';
    if ($username === $hardcodedLogin && $password === $hardcodedPassword) {
        $token = generateJWT($username);
        echo json_encode(['status' => 'success', 'message' => 'Zalogowano pomyślnie.', 'token' => $token]);
    } else {
        http_response_code(401);
        echo json_encode(['status' => 'error', 'message' => 'Błędny login lub hasło.']);
    }
    exit;
}

// Sprawdzenie autoryzacji tylko dla metod POST, PUT i DELETE
if ($_SERVER['REQUEST_METHOD'] !== 'GET' && !isAuthenticated()) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Token JWT jest nieprawidłowy lub wygasł.']);
    exit;
}

// Routing dla pozostałych endpointów w /api/
if (isset($parts[1]) && $parts[0] === 'api') {
    switch ($parts[1]) {
        // Endpoint 2: /api/data (dla GET) - dostępny bez autoryzacji
        case 'data':
            if ($_SERVER['REQUEST_METHOD'] === 'GET') {
                $id = $_GET['id'] ?? null;
                if ($id !== null) {
                    $foundItem = null;
                    foreach ($data as $item) {
                        if ($item['id'] == $id) {
                            $foundItem = $item;
                            break;
                        }
                    }
                    if ($foundItem) {
                        echo json_encode($foundItem, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
                    } else {
                        http_response_code(404);
                        echo json_encode(['status' => 'error', 'message' => 'Wpis o podanym ID nie istnieje.']);
                    }
                } else {
                    echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
                }
            } else {
                http_response_code(405);
                echo json_encode(['status' => 'error', 'message' => 'Metoda nie jest dozwolona. Użyj GET.']);
            }
            break;

        // Endpoint 3: /api/add (wymaga autoryzacji)
        case 'add':
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                $input = json_decode(file_get_contents('php://input'), true);
                if (isset($input['title']) && isset($input['lyrics'])) {
                    $newId = 1;
                    if (!empty($data)) {
                        $lastItem = end($data);
                        $newId = $lastItem['id'] + 1;
                    }
                    $newEntry = [
                        'id' => $newId,
                        'title' => $input['title'],
                        'lyrics' => $input['lyrics'],
                    ];
                    $data[] = $newEntry;
                    if (saveJsonData($jsonFile, $data)) {
                        echo json_encode(['status' => 'success', 'message' => 'Wpis dodany pomyślnie.', 'data' => $newEntry]);
                    } else {
                        http_response_code(500);
                        echo json_encode(['status' => 'error', 'message' => 'Nie udało się zapisać pliku.']);
                    }
                } else {
                    http_response_code(400);
                    echo json_encode(['status' => 'error', 'message' => 'Brak wymaganych danych (title, lyrics).']);
                }
            } else {
                http_response_code(405);
                echo json_encode(['status' => 'error', 'message' => 'Metoda nie jest dozwolona. Użyj POST.']);
            }
            break;

        // Endpoint 4: /api/edit/{id} (wymaga autoryzacji)
        case 'edit':
            if (isset($parts[2]) && $_SERVER['REQUEST_METHOD'] === 'PUT') {
                $idToEdit = (int)$parts[2];
                $input = json_decode(file_get_contents('php://input'), true);
                $found = false;
                foreach ($data as $key => $entry) {
                    if ($entry['id'] === $idToEdit) {
                        $data[$key]['title'] = $input['title'] ?? $entry['title'];
                        $data[$key]['lyrics'] = $input['lyrics'] ?? $entry['lyrics'];
                        $found = true;
                        break;
                    }
                }
                if ($found) {
                    if (saveJsonData($jsonFile, $data)) {
                        echo json_encode(['status' => 'success', 'message' => 'Wpis zaktualizowany pomyślnie.']);
                    } else {
                        http_response_code(500);
                        echo json_encode(['status' => 'error', 'message' => 'Nie udało się zapisać pliku.']);
                    }
                } else {
                    http_response_code(404);
                    echo json_encode(['status' => 'error', 'message' => 'Wpis o podanym ID nie istnieje.']);
                }
            } else {
                http_response_code(405);
                echo json_encode(['status' => 'error', 'message' => 'Metoda nie jest dozwolona lub brak ID. Użyj PUT.']);
            }
            break;
            
        default:
            http_response_code(404);
            echo json_encode(['status' => 'error', 'message' => 'Endpoint nie istnieje.']);
            break;
    }
} else {
    http_response_code(404);
    echo json_encode(['status' => 'error', 'message' => 'Endpoint nie istnieje.']);
}
?>