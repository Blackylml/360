<?php
require_once 'config/database.php';

$page = $_GET['page'] ?? 'home';

if ($page === 'home') {
    require 'views/home.php';
} else {
    http_response_code(404);
    echo "Page not found";
}
