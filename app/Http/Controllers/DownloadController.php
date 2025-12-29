<?php

namespace App\Http\Controllers;

class DownloadController extends Controller
{
    public function download()
    {

        $general_web1 = env('CONFIG_WEB_FOLDER_PATH').'Downloads/';

        $config_file_url = env('CONFIG_URL').'Downloads';

        $dir_struct = $this->get_dir_struct($general_web1);
        // $dirData['name'][] = '';

        if (count($dir_struct['name']) > 0) {
            unset($selected_path);
            $excludeFolderArr = ['.TemporaryItems'];

            for ($i = 0; $i < count($dir_struct['name']); $i++) {
                // show only directories
                if (($dir_struct['type'][$i] == 'dir') && ! in_array($dir_struct['name'][$i], $excludeFolderArr)) {
                    // get all the files within this directory
                    unset($file_struct);
                    $file_struct = $this->get_dir_struct($general_web1.$dir_struct['name'][$i].'/');
                    // if files exist show the directory and files
                    if (is_array($file_struct['name'])) {

                        $config_general_url1 = $config_file_url.'/';
                        for ($j = 0; $j < count($file_struct['name']); $j++) {
                            if ($file_struct['name'][$j] != '.DAV') {
                                $dirData[$dir_struct['name'][$i]]['fileName'][] = $file_struct['name'][$j];

                                // $dirData[$dir_struct['name'][$i]][] = $file_struct['name'][$j];
                                $icon_file = $this->file_type_icon($file_struct['name'][$j]);
                                $file_link = $config_general_url1.$dir_struct['name'][$i].'/'.$file_struct['name'][$j];

                                $file_link = str_replace('Ã¤', 'ä', $file_link);
                                $file_link = str_replace('Ã¶', 'ö', $file_link);
                                $file_link = str_replace('Ã¼', 'ü', $file_link);
                                $file_link = str_replace('Ãœ', 'Ü', $file_link);

                                $file_struct['name'][$j] = str_replace('Ã¤', 'ä', $file_struct['name'][$j]);
                                $file_struct['name'][$j] = str_replace('Ã¶', 'ö', $file_struct['name'][$j]);
                                $file_struct['name'][$j] = str_replace('Ã¼', 'ü', $file_struct['name'][$j]);
                                $file_struct['name'][$j] = str_replace('Ãœ', 'Ü', $file_struct['name'][$j]);
                                // $dirData[$dir_struct['name'][$i]]['icon'][] = $file_link;
                                $dirData[$dir_struct['name'][$i]]['icon'][] = $icon_file;

                            }
                        }
                    }
                }
            }
        }

        return $dirData;
    }

    public function get_dir_struct($path, $complete = false)
    {

        if ($dir = @opendir($path)) {
            while (($file = readdir($dir)) !== false) {
                if ($file != '.' and $file != '..') {
                    $dir_struct['name'][] = $file;
                    $dir_struct['type'][] = filetype($path.$file);
                }
            }
            closedir($dir);

            return $dir_struct;
        } else {
            return false;
        }

    }

    public function file_type_icon($filename)
    {

        $ext = strrchr($filename, '.');
        $icon = '../images/';
        switch ($ext) {
            case '.pdf':
                $icon .= 'pdf.gif';
                break;
            case '.doc':
            case '.docx':
                $icon .= 'word_icon.gif';
                break;
            case '.jpg':
            case '.jpeg':
                $icon .= 'icon_jpg.gif';
                break;

            case '.txt':
                $icon .= 'txt_icon.gif';
                break;
            case '.xls':
            case '.xlsx':
                $icon .= 'excel_icon.gif';
                break;
            case '.ppt':
            case '.pps':
                $icon .= 'ppt_icon.gif';
                break;
            case '.zip':
                $icon .= 'zip_icon.gif';
                break;
            case '.swf':
                $icon .= 'fla_icon.gif';
                break;

            default:
                $icon .= 'unknown_icon.gif';
                break;
        }

        return $icon;
    }
}
