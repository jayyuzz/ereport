<?php

foreach (['/tmp/views', '/tmp/storage/framework/views', '/tmp/storage/framework/sessions', '/tmp/storage/framework/cache'] as $dir) {
    if (!is_dir($dir)) {
        @mkdir($dir, 0777, true);
    }
}

require __DIR__ . '/../public/index.php';
