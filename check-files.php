<?php

// Проверяет, что все файлы проекта на месте (после распаковки или копирования).
chdir(__DIR__);
$missing = array_filter(
    file('files.txt', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES),
    fn (string $file) => ! is_file($file),
);

if ($missing !== []) {
    echo 'Не хватает файлов: '.count($missing).PHP_EOL.implode(PHP_EOL, $missing).PHP_EOL;
    echo 'Распакуйте архив заново в пустую папку.'.PHP_EOL;
    exit(1);
}
echo 'Все файлы на месте.'.PHP_EOL;
