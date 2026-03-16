 
<?php
require_once __DIR__ . '/db_connect';

if ($conn && !$conn->connect_error) {
    echo "Database connected successfully.";
} else {
    echo "Database connection failed.";
}

