<?php
require_once __DIR__.'/shared/Assets.php';
require_once __DIR__.'/shared/Search.php';
while(true){try{$a=processAsset();$s=processSearch();if(!$a&&!$s)sleep(2);}catch(Throwable $e){error_log($e->getMessage());sleep(5);}}