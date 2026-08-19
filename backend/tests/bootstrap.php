<?php

declare(strict_types=1);

putenv('APP_ENV=test');
putenv('DATABASE_URL=sqlite:///:memory:');
putenv('JWT_SECRET=test-secret-test-secret-test-secret');
putenv('UPLOAD_DIR=' . sys_get_temp_dir() . '/product-import-uploads');

require __DIR__ . '/../vendor/autoload.php';
