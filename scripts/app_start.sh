#!/bin/bash
cd /var/www/akademik-asia
pm2 delete akademik-asia
pm2 start "php -S localhost:1001 -t public/" --name akademik-asia 