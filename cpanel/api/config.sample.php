<?php
// Salin file ini menjadi config.php, lalu isi sesuai database yang dibuat di cPanel (MySQL Databases).
return [
    'db_host'      => 'localhost',
    'db_port'      => 3306,
    'db_name'      => 'cpaneluser_bhpdesk',   // nama database lengkap, biasanya diawali nama akun cPanel
    'db_user'      => 'cpaneluser_bhpapp',    // nama pengguna database
    'db_pass'      => 'GANTI_DENGAN_KATA_SANDI_DATABASE',
    'table_prefix' => 'bhp_',
];
