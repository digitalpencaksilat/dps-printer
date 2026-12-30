<?php
defined('BASEPATH') OR exit('No direct script access allowed');
class MY_Security extends CI_Security
{
    public function csrf_set_cookie(){
        if($this->_csrf_hash===NULL && !config_item('csrf_protection')){
            foreach(array('csrf_expire','csrf_token_name','csrf_cookie_name') as $key){
                if(NULL!==($value=config_item($key))){
                    $this->{'_'.$key}=$value;
                }
            }
            $this->_csrf_cookie_name=config_item('cookie_prefix').$this->_csrf_cookie_name;
            $this->_csrf_set_hash();
        }
        return parent::csrf_set_cookie();
    }
}
