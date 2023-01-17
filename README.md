# Mobam 2.0

Franework used: React JS + Lumen
## Project Environments

### Local Environments

Project path: /home/mobam/admin-api/public/

Setup for developers (KOMODO):

| Developer     | API WEBSITE URL                   | Path              |  UI URL                   |        Path                 | 
| ------------- | ---------------------------------| ----------------- | ---------------------------------| --------------------------- |
| Delissa        | https://mobam-team1-api.kom.devdomain.biz/ | /home/mobam-team1/admin-api | https://team1-mobam-ui.sapna.komodo | /home/mobam-team1/admin-ui | 
| Clarissa        | https://mobam-team2-api.kom.devdomain.biz/ | /home/mobam-team2/admin-api | https://team2-mobam-ui.sapna.komodo | /home/mobam-team2/admin-ui | 
| Jaysingh        | https://mobam-team3-api.kom.devdomain.biz | /home/mobam-team3/admin-api | https://team3-mobam-ui.sapna.komodo | /home/mobam-team3/admin-ui | 
| Main        | https://mobam-api.kom.devdomain.biz | /home/mobam/admin-api | https://mobam-ui.sapna.komodo | /home/mobam/admin-ui | 


### Development Environments
* dev-mobam.devdomain.biz
* dev-mobam-main.devdomain.biz
* dev-mobam-api.devdomain.biz
 
### Staging Environments
Domain Name: staging-mobam.devdomain.biz
DocumentRoot "/home/www/staging-mobam.devdomain.biz/admin-ui/build"

Domain Name: staging-mobam-api.devdomain.biz
DocumentRoot "/home/www/staging-mobam.devdomain.biz/admin-api/public"

URL: staging-mobam.devdomain.biz

### Rsync

https://staging-mobam.devdomain.biz/rsync-stol


### Live 
Domain Name admin: admin.bugerburg.de
API: api.bugerburg.de
For initial data porting scripts: htdocs.bugerburg.de

#### Setup of mobam team environment

1. cd admin-api

2. git clone https://gitlab.devdomain.biz:3443/mobam/mobam-blue-api.git

3. If you run "git status" you will notice its on master branch. Before you start working we need to do some more settings.

4. Setup of .env file
Make a copy of .env from /home/mobam project. Only the urls will change to use team1, rest you keep same.

5. Copy oauth-private.key and oauth-public.key from main project. To generate new keys you can run "php artisan passport:install"

5. Ensure that admin-api/storage and all folders under it storage/app, storage/framework and storage/logs have 777 permission

#### Migrating from Composer v1 to composer v2


Delete the 'vendor' folder if present. Retain the composer.lock file as it is.

On dev we run the below command

`php8.0 /usr/local/bin/composer2 install`

On Komodo we run the below command

`composer install`

checking composer version komodo 

`composer -V`

### Create a new migration

To make a new migration
```
cd admin-api
php8.0 artisan make:migration create_flights_table
```

### Running seeder

Run the seeders. We could also add the below in databaseSeeder and run as single command.
```
php artisan db:seed --class=UsersSeeder 
php artisan db:seed --class=UserRolesSeeder
```