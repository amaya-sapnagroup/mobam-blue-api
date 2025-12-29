<?php

namespace App\Http\Controllers;

use App\Models\MonthClosed;
use App\Models\MonthClosedIntegration;
use Aws\Glacier\GlacierClient;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class GlacierController extends Controller
{
    public function __construct()
    {
        // if you wish to use a mix of translations and want to overide the setting in route.php
        // app('translator')->setLocale('de');
        // After you set  app('translator')->getLocale() should give you de;
        // if ($this->log_sqls) DB::enableQueryLog();
    }

    public function push_to_glacier_mobam_normal()
    {
        $this->push_to_glacier([
            'integration' => 0,
            'position' => 1,
            'folder1' => 'jugendamtrechnungen',
            'filename' => 'Mobam-Mobile-Betreuung-Bamberg-[YYYY]-[MM].zip',
        ]);
    }

    public function push_to_glacier_mobam_freelancer()
    {
        $this->push_to_glacier([
            'integration' => 0,
            'position' => 2,
            'folder1' => 'freie_mitarbeiter_rechnungen',
            'filename' => 'Mobam-Freie-Mobile-Betreuung-Bamberg-[YYYY]-[MM].zip',
        ]);
    }

    public function push_to_glacier_integration_normal()
    {
        $this->push_to_glacier([
            'integration' => 1,
            'position' => 1,
            'folder1' => 'integration-jugendamtrechnungen',
            'filename' => 'Integration-Mobile-Betreuung-Bamberg-[YYYY]-[MM].zip',
        ]);
    }

    public function push_to_glacier_integration_freelancer()
    {
        $this->push_to_glacier([
            'integration' => 1,
            'position' => 2,
            'folder1' => 'integration-freie_mitarbeiter_rechnungen',
            'filename' => 'Integration-Freie-Mobile-Betreuung-Bamberg-[YYYY]-[MM].zip',
        ]);
    }

    public function push_to_glacier($args = null)
    {
        if (! $args) {
            exit();
        }
        if ($args['integration'] == 1) {
            $month_closed = MonthClosedIntegration::get_month_closed_before_glacier_push(['integration' => $args['integration'], 'position' => $args['position']]);
        } else {
            $month_closed = MonthClosed::get_month_closed_before_glacier_push(['integration' => $args['integration'], 'position' => $args['position']]);
        }

        /*echo "11<pre>";
        print_r($month_closed);
        exit;*/
        if ((isset($month_closed)) && (is_object($month_closed)) && count($month_closed)) {
            for ($i = 0; $i < count($month_closed); $i++) {
                $month_split = explode('-', $month_closed[$i]->month_id);

                $archive_zip_name = str_replace(['[YYYY]', '[MM]'], [$month_split[1], $month_split[0]], $args['filename']);
                $filename = $args['folder1'].'/'.$archive_zip_name;

                echo '<br/>filename: '.$filename;

                $filename_path = Storage::disk('invoice_zip_path')->path('').$filename;

                echo '<br/>filename_path: '.$filename_path;
                // exit;
                if (Storage::disk('invoice_zip_path')->has($filename)) {

                    $options = [
                        'version' => 'latest',
                        'region' => env('AWS_GLACIER_REGION'),
                        'credentials' => [
                            'key' => env('AWS_GLACIER_KEY'),
                            'secret' => env('AWS_GLACIER_SECRET'),
                        ],
                    ];

                    $client = GlacierClient::factory($options);

                    try {

                        if ($args['integration'] == 1) {
                            $vault_name = ($args['position'] == 2) ? env('AWS_GLACIER_VAULT_NAME_INT_FREELANCER') : env('AWS_GLACIER_VAULT_NAME_INT_NORMAL');
                        } else {
                            $vault_name = ($args['position'] == 2) ? env('AWS_GLACIER_VAULT_NAME_FREELANCER') : env('AWS_GLACIER_VAULT_NAME_NORMAL');
                        }

                        $result = $client->uploadArchive([
                            'vaultName' => $vault_name,
                            'archiveDescription' => $archive_zip_name,
                            'body' => fopen($filename_path, 'r'),
                        ]);
                        $archiveId = $result->get('archiveId');

                        echo '<br/>archiveId: '.$archiveId;

                        // lets update the archive id
                        if ($args['position'] == 2) {
                            if ($args['integration'] == 1) {
                                MonthClosedIntegration::update_month_closed_after_glacier_push($month_closed[$i]->id, ['position' => $args['position'], 'archiveId_freelencer' => $archiveId, 'archive_name_freelencer' => $archive_zip_name]);
                            } else {
                                MonthClosed::update_month_closed_after_glacier_push($month_closed[$i]->id, ['position' => $args['position'], 'archiveId_freelencer' => $archiveId, 'archive_name_freelencer' => $archive_zip_name]);
                            }

                            echo '<br/>Updated: '.$month_closed[$i]->id;
                        } else {
                            if ($args['integration'] == 1) {
                                MonthClosedIntegration::update_month_closed_after_glacier_push($month_closed[$i]->id, ['position' => $args['position'], 'archiveId' => $archiveId, 'archive_name' => $archive_zip_name]);
                            } else {
                                MonthClosed::update_month_closed_after_glacier_push($month_closed[$i]->id, ['position' => $args['position'], 'archiveId' => $archiveId, 'archive_name' => $archive_zip_name]);
                            }

                            echo '<br/>Updated: '.$month_closed[$i]->id;
                        }

                    } catch (\Exception $e) {
                        echo 'Error!';
                        echo '<br/>'.$e->getMessage();
                    }

                }
            }
        }
    }
}
