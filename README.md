# Mobam 2.0

Framework used: React JS + Lumen
## Project Environments
Requirements:
- PHP 8.2
- MariaDB 10.11

### Local Environments

Project path: /home/mobam/admin-api/public/

Setup for developers (snappy):

| Local Project | API URL | API Project Folder | Website/Admin URL | Website/Admin Project Folder | 
| ------------- | ------- | ------------------ | ----------------- | ---------------------------- |
| mobam         | https://mobam-api.snap.devdomain.biz/       | admin-api | https://mobam.snap.devdomain.biz/ | admin-ui | 
| mobam-team1   | https://mobam-team1-api.snap.devdomain.biz/ | admin-api | https://mobam-team1.snap.devdomain.biz/ | admin-ui | 
| mobam-team2   | https://mobam-team2-api.snap.devdomain.biz/ | admin-api | https://mobam-team2.snap.devdomain.biz/ | admin-ui | 
| mobam-team3   | https://mobam-team3-api.snap.devdomain.biz/ | admin-api | https://mobam-team3.snap.devdomain.biz/ | admin-ui | 

### Development Environments - TO BE UPDTATED
* dev-mobam.devdomain.biz
* dev-mobam-main.devdomain.biz
* dev-mobam-api.devdomain.biz
 
### Staging Environments - TO BE UPDTATED
Domain Name: staging-mobam.devdomain.biz
DocumentRoot "/home/www/staging-mobam.devdomain.biz/admin-ui/build"

Domain Name: staging-mobam-api.devdomain.biz
DocumentRoot "/home/www/staging-mobam.devdomain.biz/admin-api/public"

URL: staging-mobam.devdomain.biz

### Rsync - TO BE UPDTATED

https://staging-mobam.devdomain.biz/rsync-stol


### Live - TO BE UPDTATED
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


### Create a new migration

To make a new migration
```
cd admin-api
php artisan make:migration create_flights_table
```

### Running seeder

Run the seeders. We could also add the below in databaseSeeder and run as single command.
```
php artisan db:seed --class=UsersSeeder 
php artisan db:seed --class=UserRolesSeeder
```
