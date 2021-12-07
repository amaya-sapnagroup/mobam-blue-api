# Mobam 2.0

Franework used: React JS + Lumen
## Project Environments

### Local Environments

Local projects setups are on Lizard

Project path: /home/mobam/admin-api/public/

Setup for developers (KOMODO):

| Developer     | API WEBSITE URL                   | Path              |  UI URL                   |        Path                 | 
| ------------- | ---------------------------------| ----------------- | ---------------------------------| --------------------------- |
| Delissa        | https://team1-mobam-api-komodo.devdomain.biz:444/ | /home/mobam-team1/admin-api/public/ | https://team1-mobam-ui.sapna.komodo | /home/mobam-team1/admin-ui | 
| Clarissa        | https://team2-mobam-api-komodo.devdomain.biz:444/ | /home/mobam-team2/admin-api/public/ | https://team2-mobam-ui.sapna.komodo | /home/mobam-team2/admin-ui | 
| Jaysingh        | https://team3-mobam-api-komodo.devdomain.biz:444/ | /home/mobam-team3/admin-api/public/ | https://team3-mobam-ui.sapna.komodo | /home/mobam-team3/admin-ui | 
| Amaya        | https://mobam-api-komodo.devdomain.biz:444/ | /home/mobam/admin-api/public/ | https://mobam-ui.sapna.komodo | /home/mobam/admin-ui | 


### Development Environments

* **API Domain Name:** https://dev-mobam8-api.devdomain.biz 



#### Setup of mobam team environment

1. cd admin-api

2. git clone https://gitlab.devdomain.biz:3443/mobam/mobam-blue-api.git

3. If you run "git status" you will notice its on master branch. Before you start working we need to do some more settings.

4. Setup of .env file
Make a copy of .env from /home/mobam project. Only the urls will change to use team1, rest you keep same.

5. Copy oauth-private.key and oauth-public.key from main project. To generate new keys you can run "php artisan passport:install"

5. Ensure that admin-api/storage and all folders under it storage/app, storage/framework and storage/logs have 777 permission

