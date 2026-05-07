<?php
// public/pages/logout.php

require_once __DIR__ . '/../../includes/auth.php';
logoutUser();
header('Location: ' . BASE_URL . '/pages/login.php');
exit;
