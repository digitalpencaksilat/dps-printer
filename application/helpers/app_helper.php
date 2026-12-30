<?php
defined('BASEPATH') OR exit('No direct script access allowed');
if(!function_exists('lang')){
    function lang($key){
        $ci=&get_instance();
        if(isset($ci->lang)){
            $line=$ci->lang->line($key);
            return $line ? $line : $key;
        }
        return $key;
    }
}
if(!function_exists('safe_unlink')){
    function safe_unlink($path){
        if(is_file($path) && !is_link($path)){ @unlink($path); }
    }
}
if(!function_exists('app_version')){
    function app_version(){
        $f=FCPATH.'VERSION';
        if(is_file($f)){ $v=trim(file_get_contents($f)); return $v ? $v : 'v1.0.0'; }
        return 'v1.0.0';
    }
}
