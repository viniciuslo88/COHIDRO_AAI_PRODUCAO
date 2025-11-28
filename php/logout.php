<?php

setcookie('user_session', '', time() - 3600, '/');
header('Location: ../login_cpf.php');
exit;