<?php
defined('BASEPATH') or exit('No direct script access allowed');
$autoload['packages'] = array();
$autoload['libraries'] = array('database','session','user_agent','form_validation');
$autoload['drivers'] = array();
$autoload['helper'] = array('url','file','text','inflector','language','security','form','app');
$autoload['config'] = array('brand');
$autoload['language'] = array();
$autoload['model'] = array('Resources_model','Services_model');
