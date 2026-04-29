<?php
require_once __DIR__ . '/includes/fonctions-auth.php';
deconnecter();
header('Location: /fac/login.php');
exit;
