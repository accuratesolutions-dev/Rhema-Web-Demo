<?php
require __DIR__ . '/../includes/bootstrap.php';
if (hash_equals(csrf_token(), (string) ($_GET['t'] ?? ''))) {
    $_SESSION = [];
    session_regenerate_id(true);
    session_destroy();
}
redirect('login.php');
