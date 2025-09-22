<?php
// Ta linijka wyłącza wyświetlanie błędów PHP na produkcji
error_reporting(0);
// Ta linijka pozwala na odbieranie żądań z innej domeny, np. z frontendu
header('Access-Control-Allow-Origin: *');
// Ta linijka pozwala na używanie metod POST, GET, PUT itp.
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
// Ta linijka pozwala na używanie nagłówków, np. Authorization
header('Access-Control-Allow-Headers: Authorization, Content-Type');
// To jest ważne w przypadku niektórych żądań (np. OPTIONS), aby serwer wiedział, że wszystko jest OK
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Pobieranie ścieżki URL
$requestUri = trim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/');

// Jeśli ścieżka zaczyna się od 'api/', przekieruj żądanie do pliku api/index.php
if (strpos($requestUri, 'api/') === 0) {
    require_once __DIR__ . '/api/index.php';
    exit();
}

// W przeciwnym razie, załaduj pliki statyczne (np. index.html)
if (is_file(__DIR__ . '/' . $requestUri)) {
    return false; // Pozwól wbudowanemu serwerowi PHP obsłużyć plik
} else {
    // Jeśli plik nie istnieje, załaduj główny plik index.html
    readfile(__DIR__ . '/index.html');
    exit();
}

?>