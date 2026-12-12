<?php

declare(strict_types=1);

namespace Jaipur\Database;

use mysqli;

function connectToDatabase(): mysqli {
    require __DIR__ . '/config.php';

    $host = 'localhost';
    $db = 'jaipur';

    // If on users.iee.ihu.gr, connect to the MySQL database there
    if (gethostname() == 'users.iee.ihu.gr') {
        return new mysqli($host, $USERNAME, $PASSWORD, $db, null, '/home/student/iee/2022/konsvrou/mysql/run/mysql.sock');
    }

    // If local, connect to the XAMPP MySQL database
    else {
        return new mysqli($host, 'root', '', $db);
    }
}
