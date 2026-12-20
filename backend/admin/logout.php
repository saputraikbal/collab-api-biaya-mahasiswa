<?php
require dirname(__DIR__) . '/api/_bootstrap.php';

apiRequireMethod('POST');
apiRequireAdmin();
apiRequireCsrf();
unset($_SESSION['admin'], $_SESSION['csrf_token']);
apiRespond(200, ['success' => true]);
