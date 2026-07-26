<?php
// logout.php

require_once __DIR__ . '/sesion.php';

$_SESSION = [];
session_destroy();

header('Location: /sistema_hotel/index.php?msg=salida');
exit;
