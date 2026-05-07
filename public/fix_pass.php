<?php
$hash = password_hash('YourChosenPassword', PASSWORD_BCRYPT, ['cost' => 12]);
echo $hash;
?>
