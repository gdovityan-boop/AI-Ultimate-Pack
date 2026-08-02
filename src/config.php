<?php
return ['app_url'=>getenv('APP_URL')?:'http://localhost:8000','db'=>['dsn'=>getenv('DB_DSN')?:'mysql:host=127.0.0.1;dbname=barbershop;charset=utf8mb4','user'=>getenv('DB_USER')?:'root','pass'=>getenv('DB_PASS')?:'']];
